<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemSerial;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\StockTransfer;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ItemController extends Controller
{
    // Daftar barang + pencarian (nama, SKU, barcode)
    public function index(Request $request)
    {
        $items = Item::with(['category','unit','supplier','stocks.location',])
            ->withSum('stocks', 'quantity') // total stok dihitung sekali, bukan per baris
            ->when($request->q, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%")
                        ->orWhere('barcode', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('items.index', compact('items'));
    }

    // Form tambah
    public function create()
    {
        return view('items.create', $this->dataPilihan());
    }

    // Simpan barang baru
    public function store(Request $request)
    {
         $request->merge([
        'uses_serial_number' => $request->boolean('uses_serial_number'),
    ]);
        $data = $request->validate($this->aturan(), $this->pesan());

        $item = Item::create($data);

        $this->catat('tambah barang', "Menambah barang {$item->sku} - {$item->name}");

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    // Form ubah
    public function edit(Item $item)
    {
        return view('items.edit', array_merge(['item' => $item], $this->dataPilihan()));
    }

    // Simpan perubahan
    public function update(Request $request, Item $item)
    {
        $request->merge([
        'uses_serial_number' => $request->boolean('uses_serial_number'),
    ]);
        $data = $request->validate($this->aturan($item->id), $this->pesan());

        $item->update($data);

        $this->catat('ubah barang', "Mengubah barang {$item->sku} - {$item->name}");

        return redirect()->route('items.index')
            ->with('success', 'Barang berhasil diubah.');
    }


// Hapus barang
public function destroy(Item $item)
{
    // Periksa apakah barang masih memiliki stok
    if ($item->stocks()->exists()) {
        return back()->with(
            'error',
            'Barang tidak bisa dihapus karena masih memiliki catatan stok.'
        );
    }

    // Periksa apakah barang memiliki serial number
    if (ItemSerial::where('item_id', $item->id)->exists()) {
        return back()->with(
            'error',
            'Barang tidak bisa dihapus karena memiliki data serial number.'
        );
    }

    // Periksa riwayat stok masuk
    if (StockIn::where('item_id', $item->id)->exists()) {
        return back()->with(
            'error',
            'Barang tidak bisa dihapus karena memiliki riwayat stok masuk.'
        );
    }

    // Periksa riwayat stok keluar
    if (StockOut::where('item_id', $item->id)->exists()) {
        return back()->with(
            'error',
            'Barang tidak bisa dihapus karena memiliki riwayat stok keluar.'
        );
    }

    // Periksa riwayat transfer
    if (StockTransfer::where('item_id', $item->id)->exists()) {
        return back()->with(
            'error',
            'Barang tidak bisa dihapus karena memiliki riwayat transfer.'
        );
    }

    // Periksa riwayat stok opname
    if (StockOpname::where('item_id', $item->id)->exists()) {
        return back()->with(
            'error',
            'Barang tidak bisa dihapus karena memiliki riwayat stok opname.'
        );
    }

    // Jika semua pemeriksaan lolos, barang boleh dihapus
    $nama = "{$item->sku} - {$item->name}";

    $item->delete();

    $this->catat(
        'hapus barang',
        "Menghapus barang {$nama}"
    );

    return redirect()
        ->route('items.index')
        ->with('success', 'Barang berhasil dihapus.');
}


    // Data untuk dropdown di form
    private function dataPilihan(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'units'      => Unit::orderBy('name')->get(),
            'suppliers'  => Supplier::orderBy('name')->get(),
        ];
    }

    // Aturan validasi (ignoreId dipakai saat edit supaya SKU/barcode sendiri tidak dianggap kembar)
    private function aturan(?int $ignoreId = null): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'unit_id'     => ['required', 'exists:units,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'sku'         => ['required', 'max:50', 'unique:items,sku,' . $ignoreId],
            'name'        => ['required', 'max:150'],
            'barcode' => ['nullable', 'max:50', 'unique:items,barcode,' . $ignoreId],
            'uses_serial_number' => ['required', 'boolean'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'max:1000'],
        ];
    }

    // Pesan error dalam bahasa Indonesia
    private function pesan(): array
    {
        return [
            'category_id.required' => 'Kategori harus dipilih.',
            'category_id.exists'   => 'Kategori tidak valid.',
            'unit_id.required'     => 'Satuan harus dipilih.',
            'unit_id.exists'       => 'Satuan tidak valid.',
            'supplier_id.exists'   => 'Supplier tidak valid.',
            'sku.required'         => 'SKU harus diisi.',
            'sku.max'              => 'SKU maksimal 50 karakter.',
            'sku.unique'           => 'SKU ini sudah dipakai barang lain.',
            'name.required'        => 'Nama barang harus diisi.',
            'name.max'             => 'Nama barang maksimal 150 karakter.',
            'barcode.max'          => 'Barcode maksimal 50 karakter.',
            'barcode.unique'       => 'Barcode ini sudah dipakai barang lain.',
            'min_stock.required'   => 'Stok minimum harus diisi.',
            'min_stock.integer'    => 'Stok minimum harus berupa angka bulat.',
            'min_stock.min'        => 'Stok minimum tidak boleh negatif.',
            'description.max'      => 'Deskripsi maksimal 1000 karakter.',
        ];
    }

    // Mencatat aktivitas ke tabel activity_logs
    private function catat(string $aksi, string $keterangan): void
    {
        ActivityLog::create([
            'user_id'     => Auth::id(),
            'action'      => $aksi,
            'description' => $keterangan,
        ]);
    }
}
