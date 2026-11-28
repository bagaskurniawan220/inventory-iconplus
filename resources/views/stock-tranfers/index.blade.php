@extends('layouts.app')

@section('title', 'Pindah Barang')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">Riwayat Pindah Barang</h5>
                <p class="text-muted small mb-0">
                    Daftar perpindahan barang antar lokasi.
                </p>
            </div>

            <a href="{{ route('stock-transfers.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Pindah Barang
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Dari</th>
                        <th>Ke</th>
                        <th>Jumlah</th>
                        <th>Catatan</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($transfers as $transfer)
                        <tr>
                            <td>{{ $transfers->firstItem() + $loop->index }}</td>

                            <td class="text-nowrap">
                                {{ $transfer->transaction_date
                                    ? $transfer->transaction_date->format('d-m-Y')
                                    : '-' }}
                            </td>

                            <td>
                                <div class="fw-semibold">{{ $transfer->item->name ?? '-' }}</div>
                                <small class="text-muted">SKU: {{ $transfer->item->sku ?? '-' }}</small>

                                @if ($transfer->details->isNotEmpty())
                                    <div class="mt-1">
                                        @foreach ($transfer->details as $detail)
                                            <span class="badge bg-secondary">
                                                {{ $detail->itemSerial->serial_number ?? '-' }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            <td>{{ $transfer->fromLocation->name ?? '-' }}</td>
                            <td>{{ $transfer->toLocation->name ?? '-' }}</td>

                            <td>
                                <span class="badge bg-info text-dark">
                                    {{ number_format($transfer->quantity) }}
                                </span>
                            </td>

                            <td>{{ $transfer->notes ?: '-' }}</td>
                            <td>{{ $transfer->user->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada transaksi pindah barang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $transfers->links() }}

    </div>
</div>
@endsection
