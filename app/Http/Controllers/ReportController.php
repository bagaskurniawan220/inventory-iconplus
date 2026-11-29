<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\StockIn;
use App\Models\StockOpname;
use App\Models\StockOut;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Jenis laporan yang tersedia.
     */
    private const TYPES = [
        'stock' => 'Laporan Stok Saat Ini',
        'stock_in' => 'Laporan Stok Masuk',
        'stock_out' => 'Laporan Stok Keluar',
        'transfer' => 'Laporan Pindah Barang',
        'opname' => 'Laporan Stok Opname',
    ];

    /**
     * Menampilkan filter dan pratinjau laporan.
     */
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $report = $this->build($filters);
        $types = self::TYPES;
        $locations = Location::orderBy('name')->get();

        return view('reports.index', compact('filters', 'report', 'types', 'locations'));
    }

    /**
     * Menampilkan halaman cetak (untuk dicetak atau disimpan sebagai PDF).
     */
    public function printPage(Request $request)
    {
        $filters = $this->filters($request);
        $report = $this->build($filters);

        return view('reports.print', compact('filters', 'report'));
    }

    /**
     * Mengunduh laporan dalam format CSV yang bisa dibuka di Excel.
     */
    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $report = $this->build($filters);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'export laporan',
            'description' => "Export {$report['title']} ke CSV.",
        ]);

        $filename = 'laporan-' . str_replace('_', '-', $filters['type']) . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');

            // BOM supaya Excel membaca file sebagai UTF-8.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [$report['title']], ';');

            foreach ($report['subtitle'] as $line) {
                fputcsv($out, [$line], ';');
            }

            fwrite($out, "\n");
            fputcsv($out, $report['headers'], ';');

            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map([$this, 'csvCell'], $row), ';');
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Memvalidasi filter dari query string.
     */
    private function filters(Request $request): array
    {
        $rules = [
            'type' => ['nullable', 'in:' . implode(',', array_keys(self::TYPES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ];

        if ($request->filled('from')) {
            $rules['to'][] = 'after_or_equal:from';
        }

        $data = $request->validate($rules, [
            'type.in' => 'Jenis laporan tidak valid.',
            'from.date' => 'Tanggal awal tidak valid.',
            'to.date' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'location_id.exists' => 'Lokasi tidak valid.',
        ]);

        return [
            'type' => $data['type'] ?? 'stock',
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'location_id' => $data['location_id'] ?? null,
        ];
    }

    /**
     * Menyusun judul, kepala tabel, dan baris laporan.
     */
    private function build(array $f): array
    {
        $report = match ($f['type']) {
            'stock_in' => $this->stockInReport($f),
            'stock_out' => $this->stockOutReport($f),
            'transfer' => $this->transferReport($f),
            'opname' => $this->opnameReport($f),
            default => $this->stockReport($f),
        };

        $locationName = $f['location_id']
            ? (Location::find($f['location_id'])->name ?? '-')
            : 'Semua lokasi';

        $report['title'] = self::TYPES[$f['type']];
        $report['subtitle'] = [
            $f['type'] === 'stock'
                ? 'Posisi stok saat ini'
                : 'Periode: ' . $this->periodLabel($f),
            'Lokasi: ' . $locationName,
        ];

        return $report;
    }

    /**
     * Laporan stok saat ini per barang dan lokasi.
     */
    private function stockReport(array $f): array
    {
        $stocks = DB::table('item_stocks')
            ->join('items', 'items.id', '=', 'item_stocks.item_id')
            ->join('locations', 'locations.id', '=', 'item_stocks.location_id')
            ->select(
                'items.sku',
                'items.name as item_name',
                'items.min_stock',
                'locations.name as location_name',
                'item_stocks.quantity'
            )
            ->when($f['location_id'], fn ($q) => $q->where('item_stocks.location_id', $f['location_id']))
            ->orderBy('items.name')
            ->orderBy('locations.name')
            ->get();

        $rows = $stocks->values()->map(function ($s, $i) {
            $low = $s->min_stock > 0 && $s->quantity <= $s->min_stock;

            return [
                $i + 1,
                $s->sku,
                $s->item_name,
                $s->location_name,
                (int) $s->quantity,
                (int) $s->min_stock,
                $low ? 'Menipis' : 'Aman',
            ];
        })->all();

        return [
            'headers' => ['No', 'SKU', 'Nama Barang', 'Lokasi', 'Stok', 'Batas Minimum', 'Status'],
            'rows' => $rows,
            'note' => 'Status "Menipis" dihitung per lokasi: stok lebih kecil atau sama dengan batas minimum barang.',
        ];
    }

    /**
     * Laporan stok masuk.
     */
    private function stockInReport(array $f): array
    {
        $query = StockIn::with(['item', 'location', 'supplier', 'user', 'details.itemSerial'])
            ->when($f['location_id'], fn ($q) => $q->where('location_id', $f['location_id']));

        $records = $this->applyDates($query, 'transaction_date', $f)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $rows = $records->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->transaction_date?->format('d-m-Y') ?? '-',
            $this->itemLabel($r->item),
            $r->location->name ?? '-',
            $r->supplier->name ?? '-',
            (int) $r->quantity,
            $r->reference_no ?: '-',
            $this->serials($r),
            $r->user->name ?? '-',
        ])->all();

        return [
            'headers' => ['No', 'Tanggal', 'Barang', 'Lokasi', 'Supplier', 'Jumlah', 'No. Referensi', 'Serial Number', 'Petugas'],
            'rows' => $rows,
            'note' => null,
        ];
    }

    /**
     * Laporan stok keluar.
     */
    private function stockOutReport(array $f): array
    {
        $query = StockOut::with(['item', 'location', 'user', 'details.itemSerial'])
            ->when($f['location_id'], fn ($q) => $q->where('location_id', $f['location_id']));

        $records = $this->applyDates($query, 'transaction_date', $f)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $rows = $records->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->transaction_date?->format('d-m-Y') ?? '-',
            $this->itemLabel($r->item),
            $r->location->name ?? '-',
            (int) $r->quantity,
            $r->reference_no ?: '-',
            $this->serials($r),
            $r->notes ?: '-',
            $r->user->name ?? '-',
        ])->all();

        return [
            'headers' => ['No', 'Tanggal', 'Barang', 'Lokasi', 'Jumlah', 'No. Referensi', 'Serial Number', 'Keperluan', 'Petugas'],
            'rows' => $rows,
            'note' => null,
        ];
    }

    /**
     * Laporan pindah barang. Filter lokasi memeriksa lokasi asal maupun tujuan.
     */
    private function transferReport(array $f): array
    {
        $query = StockTransfer::with(['item', 'fromLocation', 'toLocation', 'user', 'details.itemSerial'])
            ->when($f['location_id'], function ($q) use ($f) {
                $q->where(function ($inner) use ($f) {
                    $inner->where('from_location_id', $f['location_id'])
                        ->orWhere('to_location_id', $f['location_id']);
                });
            });

        $records = $this->applyDates($query, 'transaction_date', $f)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $rows = $records->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->transaction_date?->format('d-m-Y') ?? '-',
            $this->itemLabel($r->item),
            $r->fromLocation->name ?? '-',
            $r->toLocation->name ?? '-',
            (int) $r->quantity,
            $this->serials($r),
            $r->notes ?: '-',
            $r->user->name ?? '-',
        ])->all();

        return [
            'headers' => ['No', 'Tanggal', 'Barang', 'Dari', 'Ke', 'Jumlah', 'Serial Number', 'Catatan', 'Petugas'],
            'rows' => $rows,
            'note' => 'Filter lokasi menampilkan perpindahan yang lokasi asal atau tujuannya sesuai pilihan.',
        ];
    }

    /**
     * Laporan stok opname.
     */
    private function opnameReport(array $f): array
    {
        $statusLabels = [
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];

        $query = StockOpname::with(['item', 'location', 'user', 'approver'])
            ->when($f['location_id'], fn ($q) => $q->where('location_id', $f['location_id']));

        $records = $this->applyDates($query, 'created_at', $f)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $rows = $records->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->created_at?->format('d-m-Y H:i') ?? '-',
            $this->itemLabel($r->item),
            $r->location->name ?? '-',
            (int) $r->system_quantity,
            (int) $r->physical_quantity,
            ($r->difference > 0 ? '+' : '') . $r->difference,
            $statusLabels[$r->status] ?? $r->status,
            $r->reason ?: '-',
            $r->user->name ?? '-',
            $r->approver->name ?? '-',
        ])->all();

        return [
            'headers' => ['No', 'Waktu', 'Barang', 'Lokasi', 'Sistem', 'Fisik', 'Selisih', 'Status', 'Alasan', 'Petugas', 'Diproses Oleh'],
            'rows' => $rows,
            'note' => null,
        ];
    }

    /**
     * Menerapkan filter periode pada kolom tanggal.
     */
    private function applyDates($query, string $column, array $f)
    {
        return $query
            ->when($f['from'], fn ($q) => $q->whereDate($column, '>=', $f['from']))
            ->when($f['to'], fn ($q) => $q->whereDate($column, '<=', $f['to']));
    }

    /**
     * Label periode untuk judul laporan.
     */
    private function periodLabel(array $f): string
    {
        $from = $f['from'] ? Carbon::parse($f['from'])->format('d-m-Y') : null;
        $to = $f['to'] ? Carbon::parse($f['to'])->format('d-m-Y') : null;

        if ($from && $to) {
            return "{$from} s/d {$to}";
        }

        if ($from) {
            return "Mulai {$from}";
        }

        if ($to) {
            return "Sampai {$to}";
        }

        return 'Semua periode';
    }

    /**
     * Teks barang: "SKU - Nama".
     */
    private function itemLabel($item): string
    {
        return ($item->sku ?? '-') . ' - ' . ($item->name ?? '-');
    }

    /**
     * Daftar serial number dari detail transaksi.
     */
    private function serials($record): string
    {
        $list = $record->details
            ->map(fn ($detail) => $detail->itemSerial->serial_number ?? null)
            ->filter()
            ->implode(', ');

        return $list !== '' ? $list : '-';
    }

    /**
     * Mencegah teks yang diawali rumus (=, +, -, @) dijalankan sebagai rumus di Excel.
     */
    public function csvCell($value)
    {
        if (is_string($value) && $value !== '' && preg_match('/^[=+\-@]/', $value) && ! is_numeric($value)) {
            return "'" . $value;
        }

        return $value;
    }
}