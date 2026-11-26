<?php

namespace App\Http\Controllers;
use App\Models\Location;
use App\Models\ActivityLog;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller
{
    // Menampilkan daftar lokasi
    public function index(Request $request)
    {
        $locations = Location::with('parent')
            ->withCount('children')
            ->when($request->q, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return view('locations.index', compact('locations'));
    }

    // Menampilkan form tambah lokasi
    public function create()
    {
        $parents = Location::orderBy('code')->get();

        return view('locations.create', compact('parents'));
    }

    // Menyimpan lokasi baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'exists:locations,id',
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                'unique:locations,code',
            ],
            'name' => 'required|string|max:100',
            'type' => [
                'required',
                Rule::in(['warehouse', 'area', 'rack', 'shelf', 'bin']),
            ],
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        $this->validateParent(
            $validated['type'],
            $validated['parent_id'] ?? null
        );

        $location = Location::create($validated);

        ActivityLog::create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => 'create_location',
            'description' => 'Menambahkan lokasi: ' . $location->name,
        ]);

        return redirect()
            ->route('locations.index')
            ->with('success', 'Lokasi berhasil ditambahkan.');
    }

    // Menampilkan form edit lokasi
    public function edit(Location $location)
    {
        $parents = Location::where('id', '!=', $location->id)
            ->orderBy('code')
            ->get();

        return view('locations.edit', compact('location', 'parents'));
    }

    // Memperbarui lokasi
    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'exists:locations,id',
                Rule::notIn([$location->id]),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('locations', 'code')->ignore($location->id),
            ],
            'name' => 'required|string|max:100',
            'type' => [
                'required',
                Rule::in(['warehouse', 'area', 'rack', 'shelf', 'bin']),
            ],
            'description' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        // Cari semua lokasi turunan untuk mencegah siklus
        $descendantIds = [];
        $parentIds = [$location->id];

        do {
            $childrenIds = Location::whereIn('parent_id', $parentIds)
                ->pluck('id')
                ->all();

            $newIds = array_values(
                array_diff($childrenIds, $descendantIds)
            );

            $descendantIds = array_merge($descendantIds, $newIds);
            $parentIds = $newIds;
        } while (!empty($parentIds));

        if (
            !empty($validated['parent_id']) &&
            in_array((int) $validated['parent_id'], $descendantIds)
        ) {
            throw ValidationException::withMessages([
                'parent_id' => 'Lokasi tidak boleh menjadi anak dari lokasi turunannya sendiri.',
            ]);
        }

        // Periksa kecocokan induk dan tipe lokasi
        $this->validateParent(
            $validated['type'],
            $validated['parent_id'] ?? null
        );

        // Jangan mengubah tipe lokasi yang masih mempunyai anak
        if (
            $location->type !== $validated['type'] &&
            $location->children()->exists()
        ) {
            throw ValidationException::withMessages([
                'type' => 'Tipe lokasi tidak dapat diubah karena masih memiliki lokasi anak.',
            ]);
        }

        $location->update($validated);

        ActivityLog::create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => 'update_location',
            'description' => 'Mengubah lokasi: ' . $location->name,
        ]);

        return redirect()
            ->route('locations.index')
            ->with('success', 'Lokasi berhasil diperbarui.');
    }

    // Menghapus lokasi
    public function destroy(Location $location)
    {
        if ($location->children()->exists()) {
            return back()->with(
                'error',
                'Lokasi tidak dapat dihapus karena masih memiliki lokasi anak.'
            );
        }

        if ($location->itemStocks()->exists()) {
            return back()->with(
                'error',
                'Lokasi tidak dapat dihapus karena masih memiliki stok barang.'
            );
        }

        if ($location->itemSerials()->exists()) {
            return back()->with(
                'error',
                'Lokasi tidak dapat dihapus karena masih memiliki barang berserial.'
            );
        }

        if (StockIn::where('location_id', $location->id)->exists()) {
            return back()->with(
                'error',
                'Lokasi tidak dapat dihapus karena sudah digunakan pada transaksi stok masuk.'
            );
        }

        if (StockOut::where('location_id', $location->id)->exists()) {
            return back()->with(
                'error',
                'Lokasi tidak dapat dihapus karena sudah digunakan pada transaksi stok keluar.'
            );
        }

        if (
            StockTransfer::where('from_location_id', $location->id)
                ->orWhere('to_location_id', $location->id)
                ->exists()
        ) {
            return back()->with(
                'error',
                'Lokasi tidak dapat dihapus karena sudah digunakan pada transaksi transfer.'
            );
        }
        // Periksa riwayat stok opname
if ($location->stockOpnames()->exists()) {
    return back()->with(
        'error',
        'Lokasi tidak dapat dihapus karena sudah digunakan pada transaksi stok opname.'
    );
}

        $name = $location->name;

        $location->delete();

        ActivityLog::create([
            'user_id' => request()->user()->getAuthIdentifier(),
            'action' => 'delete_location',
            'description' => 'Menghapus lokasi: ' . $name,
        ]);

        return redirect()
            ->route('locations.index')
            ->with('success', 'Lokasi berhasil dihapus.');
    }

    // Memeriksa hubungan induk berdasarkan tipe lokasi
    private function validateParent(string $type, ?int $parentId): void
    {
        $parentTypes = [
            'area' => 'warehouse',
            'rack' => 'area',
            'shelf' => 'rack',
            'bin' => 'shelf',
        ];

        // Gudang harus menjadi lokasi paling atas
        if ($type === 'warehouse') {
            if ($parentId !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Gudang tidak boleh memiliki lokasi induk.',
                ]);
            }

            return;
        }

        // Selain gudang wajib memiliki induk
        if ($parentId === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'Lokasi ini wajib memiliki lokasi induk.',
            ]);
        }

        $parent = Location::find($parentId);

        if (!$parent || $parent->type !== $parentTypes[$type]) {
            throw ValidationException::withMessages([
                'parent_id' => 'Tipe lokasi induk tidak sesuai dengan hierarki lokasi.',
            ]);
        }
    }
}
