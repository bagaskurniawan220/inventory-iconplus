<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\ItemSerial;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOutController extends Controller
{
    /**
     * Menampilkan daftar transaksi stok keluar.
     */
    public function index()
    {
        $stockOuts = StockOut::with([
            'item',
            'location',
            'user',
            'details.itemSerial',
        ])
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(10);

        return view('stock-outs.index', compact('stockOuts'));
    }

    /**
     * Menampilkan formulir tambah stok keluar.
     */
    public function create()
    {
        $items = Item::orderBy('name')->get();

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        // Serial number yang masih tersedia, dipilih per barang dan lokasi.
        $serials = ItemSerial::where('status', 'available')
            ->orderBy('serial_number')
            ->get(['id', 'item_id', 'location_id', 'serial_number']);

        // Stok per barang dan lokasi, kuncinya "itemId-locationId".
        $stocks = ItemStock::all()->mapWithKeys(
            fn ($stock) => [$stock->item_id . '-' . $stock->location_id => $stock->quantity]
        );

        return view('stock-outs.create', compact(
            'items',
            'locations',
            'serials',
            'stocks'
        ));
    }

    /**
     * Menyimpan transaksi stok keluar.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ], [
            'item_id.required' => 'Barang harus dipilih.',
            'item_id.exists' => 'Barang tidak valid.',
            'location_id.required' => 'Lokasi harus dipilih.',
            'location_id.exists' => 'Lokasi tidak valid.',
            'reference_no.max' => 'Nomor referensi maksimal 50 karakter.',
            'transaction_date.required' => 'Tanggal transaksi harus diisi.',
            'transaction_date.date' => 'Tanggal transaksi tidak valid.',
        ]);

        $item = Item::findOrFail($data['item_id']);
        $location = Location::findOrFail($data['location_id']);

        if (! $location->is_active) {
            return back()
                ->withErrors(['location_id' => 'Lokasi tersebut sedang tidak aktif.'])
                ->withInput();
        }

        $serialIds = [];

        if ($item->uses_serial_number) {
            // Barang ber-serial: jumlah dihitung dari serial yang dipilih.
            $serialData = $request->validate([
                'serial_ids' => ['required', 'array', 'min:1'],
                'serial_ids.*' => ['integer', 'distinct', 'exists:item_serials,id'],
            ], [
                'serial_ids.required' => 'Pilih minimal satu serial number.',
                'serial_ids.min' => 'Pilih minimal satu serial number.',
            ]);

            $serialIds = $serialData['serial_ids'];
            $data['quantity'] = count($serialIds);
        } else {
            $quantityData = $request->validate([
                'quantity' => ['required', 'integer', 'min:1'],
            ], [
                'quantity.required' => 'Jumlah barang harus diisi.',
                'quantity.integer' => 'Jumlah barang harus berupa angka bulat.',
                'quantity.min' => 'Jumlah barang minimal 1.',
            ]);

            $data['quantity'] = $quantityData['quantity'];
        }

        // Jika ada ValidationException di dalam transaction,
        // semua perubahan dibatalkan dan pengguna kembali ke form.
        DB::transaction(function () use ($data, $item, $serialIds) {

            // Kunci baris stok sebelum dicek dan diubah.
            $stock = ItemStock::where('item_id', $data['item_id'])
                ->where('location_id', $data['location_id'])
                ->lockForUpdate()
                ->first();

            if (! $stock || $stock->quantity < $data['quantity']) {
                $available = $stock->quantity ?? 0;

                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Stok tersedia: {$available}.",
                ]);
            }

            $serials = collect();

            if ($serialIds) {
                $serials = ItemSerial::whereIn('id', $serialIds)
                    ->where('item_id', $data['item_id'])
                    ->where('location_id', $data['location_id'])
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->get();

                if ($serials->count() !== count($serialIds)) {
                    throw ValidationException::withMessages([
                        'serial_ids' => 'Ada serial number yang tidak tersedia di lokasi ini.',
                    ]);
                }
            }

            $stockOut = StockOut::create([
                'item_id' => $data['item_id'],
                'location_id' => $data['location_id'],
                'user_id' => Auth::id(),
                'quantity' => $data['quantity'],
                'reference_no' => $data['reference_no'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Kurangi stok.
            $stock->quantity -= $data['quantity'];
            $stock->save();

            // Ubah status serial dan hubungkan ke detail transaksi.
            foreach ($serials as $serial) {
                $serial->update(['status' => 'out']);

                $stockOut->details()->create([
                    'item_serial_id' => $serial->id,
                ]);
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'stok keluar',
                'description' => "Stok keluar {$item->name} sebanyak {$data['quantity']} unit.",
            ]);
        });

        return redirect()
            ->route('stock-outs.index')
            ->with('success', 'Transaksi stok keluar berhasil disimpan.');
    }
}
