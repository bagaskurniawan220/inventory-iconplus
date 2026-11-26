
@extends('layouts.app')

@section('title', 'Stok Masuk')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">Riwayat Stok Masuk</h5>
                <p class="text-muted small mb-0">
                    Daftar transaksi barang yang masuk ke gudang.
                </p>
            </div>

            <a href="{{ route('stock-ins.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Stok Masuk
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Lokasi</th>
                        <th>Supplier</th>
                        <th>Jumlah</th>
                        <th>No. Referensi</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($stockIns as $stockIn)
                        <tr>
                            <td>
                                {{ $stockIns->firstItem() + $loop->index }}
                            </td>

                            <td class="text-nowrap">
                                {{ $stockIn->transaction_date
                                    ? $stockIn->transaction_date->format('d-m-Y')
                                    : '-' }}
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    {{ $stockIn->item->name ?? '-' }}
                                </div>
                                <small class="text-muted">
                                    SKU: {{ $stockIn->item->sku ?? '-' }}
                                </small>
                            </td>

                            <td>
                                {{ $stockIn->location->name ?? '-' }}
                            </td>

                            <td>
                                {{ $stockIn->supplier->name ?? '-' }}
                            </td>

                            <td>
                                <span class="badge bg-success">
                                    +{{ number_format($stockIn->quantity) }}
                                </span>
                            </td>

                            <td>
                                {{ $stockIn->reference_no ?: '-' }}
                            </td>

                            <td>
                                {{ $stockIn->user->name ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada transaksi stok masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $stockIns->links() }}

    </div>
</div>
@endsection
