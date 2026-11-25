@extends('layouts.app')

@section('title', 'Barang')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                           placeholder="Cari nama, SKU, atau barcode...">
                    <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
                </form>

                <a href="{{ route('items.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Tambah Barang
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>SKU</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Supplier</th>
<th>Lokasi Penyimpanan</th>
<th>Stok</th>
                            <th>Stok Min</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $i)
                            @php $stok = (int) ($i->stocks_sum_quantity ?? 0); @endphp
                            <tr>
                                <td>{{ $items->firstItem() + $loop->index }}</td>
                                <td><code>{{ $i->sku }}</code></td>
                                <td class="fw-semibold">{{ $i->name }}</td>
                                <td>{{ $i->category->name }}</td>
                                <td>{{ $i->supplier->name ?? '-' }}</td>

<td>
    @forelse ($i->stocks as $stock)
        <div class="mb-1">
            <span class="badge bg-info text-dark">
                {{ $stock->location->code ?? '-' }}
            </span>
            <small>
                {{ $stock->location->name ?? 'Lokasi tidak ditemukan' }}
                ({{ $stock->quantity }})
            </small>
        </div>
    @empty
        <span class="text-muted">Belum ada stok</span>
    @endforelse
</td>

<td>
                                    {{-- merah kalau stok sudah di bawah atau sama dengan batas minimum --}}
                                    <span class="badge {{ $stok <= $i->min_stock ? 'bg-danger' : 'bg-success' }}">{{ $stok }}</span>
                                    {{ $i->unit->name }}
                                </td>
                                <td>{{ $i->min_stock }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('items.edit', $i) }}" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i> Ubah
                                    </a>
                                    <form method="POST" action="{{ route('items.destroy', $i) }}" class="d-inline"
                                          onsubmit="return confirm('Yakin mau hapus barang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Belum ada data barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        </div>
    </div>
@endsection
