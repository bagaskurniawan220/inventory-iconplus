@extends('layouts.app')

@section('title', 'Stok Keluar')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">Riwayat Stok Keluar</h5>
                <p class="text-muted small mb-0">
                    Daftar transaksi barang yang keluar dari gudang.
                </p>
            </div>

            <a href="{{ route('stock-outs.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Stok Keluar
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
                        <th>Jumlah</th>
                        <th>No. Referensi</th>
                        <th>Keperluan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($stockOuts as $stockOut)
                        <tr>
                            <td>{{ $stockOuts->firstItem() + $loop->index }}</td>

                            <td class="text-nowrap">
                                {{ $stockOut->transaction_date
                                    ? $stockOut->transaction_date->format('d-m-Y')
                                    : '-' }}
                            </td>

                            <td>
                                <div class="fw-semibold">{{ $stockOut->item->name ?? '-' }}</div>
                                <small class="text-muted">SKU: {{ $stockOut->item->sku ?? '-' }}</small>

                                @if ($stockOut->details->isNotEmpty())
                                    <div class="mt-1">
                                        @foreach ($stockOut->details as $detail)
                                            <span class="badge bg-secondary">
                                                {{ $detail->itemSerial->serial_number ?? '-' }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            <td>{{ $stockOut->location->name ?? '-' }}</td>

                            <td>
                                <span class="badge bg-danger">
                                    -{{ number_format($stockOut->quantity) }}
                                </span>
                            </td>

                            <td>{{ $stockOut->reference_no ?: '-' }}</td>
                            <td>{{ $stockOut->notes ?: '-' }}</td>
                            <td>{{ $stockOut->user->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada transaksi stok keluar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $stockOuts->links() }}

    </div>
</div>
@endsection
