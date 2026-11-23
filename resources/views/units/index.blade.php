
@extends('layouts.app')
@section('title', 'Satuan')
@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Data Satuan Barang</h4>
            <p class="text-muted mb-0">
                Kelola satuan yang digunakan dalam data barang.
            </p>
        </div>

        <a href="{{ route('units.create') }}" class="btn btn-primary">
            + Tambah Satuan
        </a>
    </div>

    {{-- Pesan berhasil --}}
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Pesan gagal --}}
    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Pencarian --}}
    <div class="card mb-3">
        <div class="card-body">
            <form action="{{ route('units.index') }}" method="GET">
                <div class="row g-2">
                    <div class="col-md-10">
                        <input
                            type="text"
                            name="q"
                            class="form-control"
                            placeholder="Cari nama atau simbol satuan..."
                            value="{{ request('q') }}"
                        >
                    </div>

                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-secondary">
                            Cari
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel satuan --}}
    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="60">No</th>
                        <th>Nama Satuan</th>
                        <th>Simbol</th>
                        <th>Jumlah Barang</th>
                        <th width="170">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($units as $unit)
                        <tr>
                            <td>
                                {{ $units->firstItem() + $loop->index }}
                            </td>

                            <td>{{ $unit->name }}</td>

                            <td>{{ $unit->symbol }}</td>

                            <td>{{ $unit->items_count }}</td>

                            <td>
                                <a
                                    href="{{ route('units.edit', $unit) }}"
                                    class="btn btn-sm btn-warning"
                                >
                                    Edit
                                </a>

                                <form
                                    action="{{ route('units.destroy', $unit) }}"
                                    method="POST"
                                    class="d-inline"
                                    onsubmit="return confirm('Yakin ingin menghapus satuan ini?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-danger"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                Data satuan belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $units->links() }}
        </div>
    </div>

</div>
@endsection
