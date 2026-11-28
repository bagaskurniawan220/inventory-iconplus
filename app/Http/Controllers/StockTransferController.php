<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\ItemSerial;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferController extends Controller
{
    /**
     * Menampilkan daftar transaksi pindah barang.
     */
    public function index()
    {
        $transfers = StockTransfer::with([
            'item',
            'fromLocation',
            'toLocation',
            'user',
            'details.itemSerial',
        ])
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(10);

        return view('stock-transfers.index', compact('transfers'));
    }

    /**
     * Menampilkan formulir pindah barang.
     */
    public function create()
    {
        $items = Item::orderBy('name')->get();

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        $serials = ItemSerial::where('status', 'available')
            ->orderBy('serial_number')
            ->get(['id', 'item_id', 'location_id', 'serial_number']);

        $stocks = ItemStock::all()->mapWithKeys(
            fn ($stock) => [$stock->item_id . '-' . $stock->location_id => $stock->quantity]
        );

        return view('stock-transfers.create', compact(
            'items',
            'locations',
            'serials',
            'stocks'
        ));
    }

    /**
     * Menyimpan transaksi pindah barang.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'from_location_id' => ['required', 'exists:locations,id'],
            'to_location_id' => ['required', 'exists:locations,id', 'different:from_location_id'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ], [
            'item_id.required' => 'Barang harus dipilih.',
            'item_id.exists' => 'Barang tidak valid.',
            'from_location_id.required' => 'Lokasi asal harus dipilih.',
            'from_location_id.exists' => 'Lokasi asal tidak valid.',
            'to_location_id.required' => 'Lokasi tujuan harus dipilih.',
            'to_location_id.exists' => 'Lokasi tujuan tidak valid.',
            'to_location_id.different' => 'Lokasi tujuan harus berbeda dengan lokasi asal.',
            'transaction_date.required' => 'Tanggal transaksi harus diisi.',
            'transaction_date.date' => 'Tanggal transaksi tidak valid.',
        ]);

        $item = Item::findOrFail($data['item_id']);
        $from = Location::findOrFail($data['from_location_id']);
        $to = Location::findOrFail($data['to_location_id']);

        if (! $from->is_active || ! $to->is_active) {
            return back()
                ->withErrors(['to_location_id' => 'Lokasi asal dan tujuan harus aktif.'])
                ->withInput();
        }

        $serialIds = [];

        if ($item->uses_serial_number) {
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

        DB::transaction(function () use ($data, $item, $from, $to, $serialIds) {

            // Kunci stok lokasi asal, lalu cek apakah cukup.
            $source = ItemStock::where('item_id', $data['item_id'])
                ->where('location_id', $data['from_location_id'])
                ->lockForUpdate()
                ->first();

            if (! $source || $source->quantity < $data['quantity']) {
                $available = $source->quantity ?? 0;

                throw ValidationException::withMessages([
                    'quantity' => "Stok di lokasi asal tidak mencukupi. Stok tersedia: {$available}.",
                ]);
            }

            $serials = collect();

            if ($serialIds) {
                $serials = ItemSerial::whereIn('id', $serialIds)
                    ->where('item_id', $data['item_id'])
                    ->where('location_id', $data['from_location_id'])
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->get();

                if ($serials->count() !== count($serialIds)) {
                    throw ValidationException::withMessages([
                        'serial_ids' => 'Ada serial number yang tidak tersedia di lokasi asal.',
                    ]);
                }
            }

            $transfer = StockTransfer::create([
                'item_id' => $data['item_id'],
                'from_location_id' => $data['from_location_id'],
                'to_location_id' => $data['to_location_id'],
                'user_id' => Auth::id(),
                'quantity' => $data['quantity'],
                'transaction_date' => $data['transaction_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Kurangi stok lokasi asal.
            $source->quantity -= $data['quantity'];
            $source->save();

            // Tambah stok lokasi tujuan.
            $destination = ItemStock::firstOrCreate(
                [
                    'item_id' => $data['item_id'],
                    'location_id' => $data['to_location_id'],
                ],
                ['quantity' => 0]
            );

            $destination = ItemStock::whereKey($destination->id)
                ->lockForUpdate()
                ->firstOrFail();

            $destination->quantity += $data['quantity'];
            $destination->save();

            // Pindahkan lokasi tiap serial dan catat detailnya.
            foreach ($serials as $serial) {
                $serial->update(['location_id' => $data['to_location_id']]);

                $transfer->details()->create([
                    'item_serial_id' => $serial->id,
                ]);
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'pindah barang',
                'description' => "Pindah {$item->name} sebanyak {$data['quantity']} unit dari {$from->name} ke {$to->name}.",
            ]);
        });

        return redirect()
            ->route('stock-transfers.index')
            ->with('success', 'Transaksi pindah barang berhasil disimpan.');
    }
}
