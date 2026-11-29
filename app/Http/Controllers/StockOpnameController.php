<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockOpnameController extends Controller
{
    /**
     * Menampilkan daftar stok opname.
     */
    public function index(Request $request)
    {
        $status = (string) $request->query('status', '');

        $opnames = StockOpname::with(['item', 'location', 'user', 'approver'])
            ->when(
                in_array($status, ['pending', 'approved', 'rejected'], true),
                fn ($query) => $query->where('status', $status)
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock-opnames.index', compact('opnames', 'status'));
    }

    /**
     * Menampilkan formulir stok opname.
     */
    public function create()
    {
        // Barang ber-serial tidak ikut, karena stoknya dihitung dari serial number.
        $items = Item::where(function ($query) {
            $query->where('uses_serial_number', false)
                ->orWhereNull('uses_serial_number');
        })
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        // Stok sistem per barang dan lokasi, kuncinya "itemId-locationId".
        $stocks = ItemStock::all()->mapWithKeys(
            fn ($stock) => [$stock->item_id . '-' . $stock->location_id => $stock->quantity]
        );

        return view('stock-opnames.create', compact('items', 'locations', 'stocks'));
    }

    /**
     * Menyimpan hasil hitung fisik (status menunggu persetujuan).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'physical_quantity' => ['required', 'integer', 'min:0'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [
            'item_id.required' => 'Barang harus dipilih.',
            'item_id.exists' => 'Barang tidak valid.',
            'location_id.required' => 'Lokasi harus dipilih.',
            'location_id.exists' => 'Lokasi tidak valid.',
            'physical_quantity.required' => 'Jumlah fisik harus diisi.',
            'physical_quantity.integer' => 'Jumlah fisik harus berupa angka bulat.',
            'physical_quantity.min' => 'Jumlah fisik tidak boleh kurang dari 0.',
            'reason.max' => 'Alasan maksimal 1000 karakter.',
        ]);

        $item = Item::findOrFail($data['item_id']);
        $location = Location::findOrFail($data['location_id']);

        if ($item->uses_serial_number) {
            return back()
                ->withErrors(['item_id' => 'Barang dengan serial number belum bisa diopname lewat menu ini.'])
                ->withInput();
        }

        if (! $location->is_active) {
            return back()
                ->withErrors(['location_id' => 'Lokasi tersebut sedang tidak aktif.'])
                ->withInput();
        }

        $hasPending = StockOpname::where('item_id', $data['item_id'])
            ->where('location_id', $data['location_id'])
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return back()
                ->withErrors(['item_id' => 'Masih ada opname yang menunggu persetujuan untuk barang dan lokasi ini.'])
                ->withInput();
        }

        $systemQuantity = (int) (ItemStock::where('item_id', $data['item_id'])
            ->where('location_id', $data['location_id'])
            ->value('quantity') ?? 0);

        $physicalQuantity = (int) $data['physical_quantity'];
        $difference = $physicalQuantity - $systemQuantity;

        if ($difference !== 0 && blank($data['reason'] ?? null)) {
            return back()
                ->withErrors(['reason' => 'Alasan wajib diisi jika ada selisih stok.'])
                ->withInput();
        }

        DB::transaction(function () use ($data, $item, $location, $systemQuantity, $physicalQuantity, $difference) {

            StockOpname::create([
                'item_id' => $data['item_id'],
                'location_id' => $data['location_id'],
                'user_id' => Auth::id(),
                'system_quantity' => $systemQuantity,
                'physical_quantity' => $physicalQuantity,
                'difference' => $difference,
                'reason' => $data['reason'] ?? null,
                'status' => 'pending',
            ]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'stok opname',
                'description' => "Opname {$item->name} di {$location->name}: sistem {$systemQuantity}, fisik {$physicalQuantity}, selisih {$difference} (menunggu persetujuan).",
            ]);
        });

        return redirect()
            ->route('stock-opnames.index')
            ->with('success', 'Hasil stok opname berhasil disimpan dan menunggu persetujuan admin.');
    }

    /**
     * Menyetujui opname dan menyesuaikan stok (khusus admin).
     */
    public function approve(StockOpname $stockOpname)
    {
        $message = DB::transaction(function () use ($stockOpname) {

            $opname = StockOpname::with(['item', 'location'])
                ->whereKey($stockOpname->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($opname->status !== 'pending') {
                return 'Opname ini sudah diproses sebelumnya.';
            }

            $stock = ItemStock::firstOrCreate(
                [
                    'item_id' => $opname->item_id,
                    'location_id' => $opname->location_id,
                ],
                ['quantity' => 0]
            );

            $stock = ItemStock::whereKey($stock->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newQuantity = $stock->quantity + $opname->difference;

            if ($newQuantity < 0) {
                return "Penyesuaian gagal: stok saat ini {$stock->quantity}, dengan selisih {$opname->difference} stok menjadi negatif.";
            }

            $stock->quantity = $newQuantity;
            $stock->save();

            $opname->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'opname disetujui',
                'description' => "Opname {$opname->item->name} di {$opname->location->name} disetujui. Stok menjadi {$newQuantity}.",
            ]);

            return null;
        });

        if ($message) {
            return back()->with('error', $message);
        }

        return back()->with('success', 'Opname disetujui dan stok sudah disesuaikan.');
    }

    /**
     * Menolak opname tanpa mengubah stok (khusus admin).
     */
    public function reject(StockOpname $stockOpname)
    {
        $message = DB::transaction(function () use ($stockOpname) {

            $opname = StockOpname::with(['item', 'location'])
                ->whereKey($stockOpname->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($opname->status !== 'pending') {
                return 'Opname ini sudah diproses sebelumnya.';
            }

            $opname->update([
                'status' => 'rejected',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'opname ditolak',
                'description' => "Opname {$opname->item->name} di {$opname->location->name} ditolak. Stok tidak berubah.",
            ]);

            return null;
        });

        if ($message) {
            return back()->with('error', $message);
        }

        return back()->with('success', 'Opname ditolak. Stok tidak berubah.');
    }
}