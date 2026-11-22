<?php

namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::withCount('items')
            ->when($request->q, function ($query, $q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'max:100'],
            'phone' => ['nullable', 'max:20'],
            'email' => ['nullable', 'email', 'max:100', 'unique:suppliers,email'],
            'address' => ['nullable', 'max:500'],
            'description' => ['nullable', 'max:500'],
        ]);

        $supplier = Supplier::create($data);

        $this->catat('tambah supplier', "Menambah supplier {$supplier->name}");

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'name' => ['required', 'max:100'],
            'phone' => ['nullable', 'max:20'],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('suppliers', 'email')->ignore($supplier->id),
            ],
            'address' => ['nullable', 'max:500'],
            'description' => ['nullable', 'max:500'],
        ]);

        $supplier->update($data);

        $this->catat('ubah supplier', "Mengubah supplier {$supplier->name}");

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier berhasil diubah.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->items()->exists()) {
            return back()->with(
                'error',
                'Supplier tidak bisa dihapus karena masih digunakan oleh barang.'
            );
        }

        $nama = $supplier->name;
        $supplier->delete();

        $this->catat('hapus supplier', "Menghapus supplier {$nama}");

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier berhasil dihapus.');
    }

    private function catat(string $aksi, string $keterangan): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $aksi,
            'description' => $keterangan,
        ]);
    }
}
