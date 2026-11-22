<?php

namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    // Menampilkan daftar satuan + pencarian
    public function index(Request $request)
    {
        $units = Unit::withCount('items')
            ->when($request->q, function ($query, $q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', "%{$q}%")
                        ->orWhere('symbol', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('units.index', compact('units'));
    }

    // Menampilkan form tambah
    public function create()
    {
        return view('units.create');
    }

    // Menyimpan satuan baru
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'max:50', 'unique:units,name'],
            'symbol' => ['required', 'max:10', 'unique:units,symbol'],
        ], $this->pesan());

        $unit = Unit::create($data);

        $this->catat(
            'tambah satuan',
            "Menambah satuan {$unit->name} ({$unit->symbol})"
        );

        return redirect()->route('units.index')
            ->with('success', 'Satuan berhasil ditambahkan.');
    }

    // Menampilkan form edit
    public function edit(Unit $unit)
    {
        return view('units.edit', compact('unit'));
    }

    // Menyimpan perubahan satuan
    public function update(Request $request, Unit $unit)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'max:50',
                Rule::unique('units', 'name')->ignore($unit->id),
            ],
            'symbol' => [
                'required',
                'max:10',
                Rule::unique('units', 'symbol')->ignore($unit->id),
            ],
        ], $this->pesan());

        $unit->update($data);

        $this->catat(
            'ubah satuan',
            "Mengubah satuan {$unit->name} ({$unit->symbol})"
        );

        return redirect()->route('units.index')
            ->with('success', 'Satuan berhasil diubah.');
    }

    // Menghapus satuan
    public function destroy(Unit $unit)
    {
        // Satuan yang masih digunakan barang tidak boleh dihapus
        if ($unit->items()->exists()) {
            return back()->with(
                'error',
                'Satuan tidak bisa dihapus karena masih digunakan oleh barang.'
            );
        }

        $nama = $unit->name;
        $simbol = $unit->symbol;

        $unit->delete();

        $this->catat(
            'hapus satuan',
            "Menghapus satuan {$nama} ({$simbol})"
        );

        return redirect()->route('units.index')
            ->with('success', 'Satuan berhasil dihapus.');
    }

    // Pesan validasi bahasa Indonesia
    private function pesan(): array
    {
        return [
            'name.required' => 'Nama satuan harus diisi.',
            'name.max' => 'Nama satuan maksimal 50 karakter.',
            'name.unique' => 'Nama satuan sudah digunakan.',

            'symbol.required' => 'Simbol satuan harus diisi.',
            'symbol.max' => 'Simbol satuan maksimal 10 karakter.',
            'symbol.unique' => 'Simbol satuan sudah digunakan.',
        ];
    }

    // Mencatat aktivitas pengguna
    private function catat(string $aksi, string $keterangan): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $aksi,
            'description' => $keterangan,
        ]);
    }
}
