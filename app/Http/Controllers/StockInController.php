<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\ItemSerial;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockIn;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockInController extends Controller
{
    /**
     * Menampilkan daftar transaksi stok masuk.
     */
    public function index()
    {
        $stockIns = StockIn::with([
            'item',
            'location',
            'supplier',
            'user',
            'details.itemSerial',
        ])
            ->latest('transaction_date')
            ->paginate(10);

        return view('stock-ins.index', compact('stockIns'));
    }

    /**
     * Menampilkan formulir tambah stok masuk.
     */
    public function create()
    {
        $items = Item::orderBy('name')->get();

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        $suppliers = Supplier::orderBy('name')->get();

        return view('stock-ins.create', compact(
            'items',
            'locations',
            'suppliers'
        ));
    }

    /**
     * Menyimpan transaksi stok masuk.
     */
    public function store(Request $request)
    {
        // Validasi data utama.
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ], [
            'item_id.required' => 'Barang harus dipilih.',
            'item_id.exists' => 'Barang tidak valid.',
            'location_id.required' => 'Lokasi harus dipilih.',
            'location_id.exists' => 'Lokasi tidak valid.',
            'supplier_id.exists' => 'Supplier tidak valid.',
            'quantity.required' => 'Jumlah barang harus diisi.',
            'quantity.integer' => 'Jumlah barang harus berupa angka bulat.',
            'quantity.min' => 'Jumlah barang minimal 1.',
            'reference_no.max' => 'Nomor referensi maksimal 50 karakter.',
            'transaction_date.required' => 'Tanggal transaksi harus diisi.',
            'transaction_date.date' => 'Tanggal transaksi tidak valid.',
        ]);

        $item = Item::findOrFail($data['item_id']);
        $location = Location::findOrFail($data['location_id']);

        // Pastikan lokasi masih aktif.
        if (! $location->is_active) {
            return back()
                ->withErrors([
                    'location_id' => 'Lokasi tersebut sedang tidak aktif.',
                ])
                ->withInput();
        }

        // Siapkan daftar nomor seri.
        $serialNumbers = [];

        // Jika barang menggunakan nomor seri, validasi nomor seri.
        if ($item->uses_serial_number) {
            $serialData = $request->validate([
                'serial_numbers' => [
                    'required',
                    'array',
                    'size:' . $data['quantity'],
                ],
                'serial_numbers.*' => [
                    'required',
                    'string',
                    'max:100',
                    'distinct',
                    'unique:item_serials,serial_number',
                ],
            ], [
                'serial_numbers.required' => 'Serial number wajib diisi.',
                'serial_numbers.size' => 'Jumlah serial number harus sama dengan jumlah barang.',
                'serial_numbers.*.distinct' => 'Ada serial number yang dimasukkan lebih dari sekali.',
                'serial_numbers.*.unique' => 'Serial number tersebut sudah terdaftar.',
            ]);

            $serialNumbers = $serialData['serial_numbers'];
        }

        // Simpan transaksi dan perubahan stok dalam satu database transaction.
        DB::transaction(function () use ($data, $item, $serialNumbers) {

            // Simpan riwayat stok masuk.
            $stockIn = StockIn::create([
                'item_id' => $data['item_id'],
                'location_id' => $data['location_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'user_id' => Auth::id(),
                'quantity' => $data['quantity'],
                'reference_no' => $data['reference_no'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            // Cari stok barang pada lokasi tersebut.
            $stock = ItemStock::firstOrCreate(
                [
                    'item_id' => $data['item_id'],
                    'location_id' => $data['location_id'],
                ],
                [
                    'quantity' => 0,
                ]
            );

            // Kunci baris stok sebelum mengubah jumlahnya.
            $stock = ItemStock::whereKey($stock->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Tambahkan jumlah stok.
            $stock->quantity += $data['quantity'];
            $stock->save();

            // Buat data nomor seri jika barang menggunakannya.
            foreach ($serialNumbers as $serialNumber) {
                $serial = ItemSerial::create([
                    'item_id' => $data['item_id'],
                    'location_id' => $data['location_id'],
                    'serial_number' => $serialNumber,
                    'qr_token' => Str::random(64),
                    'status' => 'available',
                ]);

                // Hubungkan nomor seri dengan detail transaksi.
                $stockIn->details()->create([
                    'item_serial_id' => $serial->id,
                ]);
            }

            // Catat aktivitas pengguna.
            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'stok masuk',
                'description' => "Stok masuk {$item->name} sebanyak {$data['quantity']} unit.",
            ]);
        });

        return redirect()
            ->route('stock-ins.index')
            ->with('success', 'Transaksi stok masuk berhasil disimpan.');
    }
}
