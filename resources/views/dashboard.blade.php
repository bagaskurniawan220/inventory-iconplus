@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

{{-- Kartu ringkasan --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Jenis Barang</div>
                <div class="fs-3 fw-bold">{{ number_format($totalItems) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Stok</div>
                <div class="fs-3 fw-bold">{{ number_format($totalStock) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Lokasi</div>
                <div class="fs-3 fw-bold">{{ number_format($totalLocations) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Supplier</div>
                <div class="fs-3 fw-bold">{{ number_format($totalSuppliers) }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Peringatan stok menipis --}}
@if ($lowStockItems->isNotEmpty())
    <div class="card border-0 shadow-sm border-start border-warning border-4 mb-3">
        <div class="card-body">
            <h6 class="mb-3">
                <i class="bi bi-exclamation-triangle text-warning"></i>
                Stok Menipis
                <span class="badge bg-warning text-dark">{{ $lowStockItems->count() }}</span>
            </h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Barang</th>
                            <th class="text-end">Stok Saat Ini</th>
                            <th class="text-end">Batas Minimum</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStockItems->take(8) as $low)
                            <tr>
                                <td>
                                    {{ $low->name }}
                                    <div class="small text-muted">SKU: {{ $low->sku }}</div>
                                </td>
                                <td class="text-end">
                                    <span class="badge {{ $low->current_stock == 0 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                        {{ number_format($low->current_stock) }}
                                    </span>
                                </td>
                                <td class="text-end">{{ number_format($low->min_stock) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($lowStockItems->count() > 8)
                <div class="small text-muted mt-2">
                    dan {{ $lowStockItems->count() - 8 }} barang lainnya.
                </div>
            @endif
        </div>
    </div>
@endif

{{-- Aktivitas bulan ini --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Stok Masuk Bulan Ini</div>
                <div class="fs-4 fw-bold text-success">+{{ number_format($stockInMonth) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Stok Keluar Bulan Ini</div>
                <div class="fs-4 fw-bold text-danger">-{{ number_format($stockOutMonth) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Pindah Barang Bulan Ini</div>
                <div class="fs-4 fw-bold text-info">{{ number_format($transferMonth) }} transaksi</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">

    {{-- Stok per lokasi --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="mb-3">Stok per Lokasi</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Lokasi</th>
                                <th class="text-end">Total Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stockByLocation as $row)
                                <tr>
                                    <td>{{ $row->location->name ?? '-' }}</td>
                                    <td class="text-end">{{ number_format($row->total) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-3">
                                        Belum ada stok.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Status serial number --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h6 class="mb-3">Status Serial Number</h6>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Tersedia</span>
                        <span class="badge bg-success">{{ $serialByStatus['available'] ?? 0 }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Keluar</span>
                        <span class="badge bg-secondary">{{ $serialByStatus['out'] ?? 0 }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>Rusak</span>
                        <span class="badge bg-danger">{{ $serialByStatus['damaged'] ?? 0 }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- Transaksi terakhir --}}
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Stok Masuk Terakhir</h6>
                    <a href="{{ route('stock-ins.index') }}" class="small">Lihat semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($recentIns as $row)
                                <tr>
                                    <td class="text-nowrap">{{ $row->transaction_date?->format('d-m-Y') }}</td>
                                    <td>
                                        {{ $row->item->name ?? '-' }}
                                        <div class="small text-muted">{{ $row->location->name ?? '-' }}</div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-success">+{{ number_format($row->quantity) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted py-3">Belum ada data.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Stok Keluar Terakhir</h6>
                    <a href="{{ route('stock-outs.index') }}" class="small">Lihat semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            @forelse ($recentOuts as $row)
                                <tr>
                                    <td class="text-nowrap">{{ $row->transaction_date?->format('d-m-Y') }}</td>
                                    <td>
                                        {{ $row->item->name ?? '-' }}
                                        <div class="small text-muted">{{ $row->location->name ?? '-' }}</div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-danger">-{{ number_format($row->quantity) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted py-3">Belum ada data.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
