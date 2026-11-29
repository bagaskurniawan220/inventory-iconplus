@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

@php $isAdmin = auth()->user()->isAdmin(); @endphp

<p class="page-sub">
    @if ($isAdmin)
        Ringkasan stok dan aktivitas seluruh pengguna.
    @else
        Halo, {{ auth()->user()->name }}. Catat transaksi stok hari ini.
    @endif
</p>

{{-- ============ KHUSUS PETUGAS: tombol cepat ============ --}}
@unless ($isAdmin)
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <a href="{{ route('stock-ins.create') }}" class="quick-action">
                <span class="stat-icon tone-ok"><i class="bi bi-box-arrow-in-down"></i></span>
                <span>
                    <strong>Catat stok masuk</strong>
                    <small>Barang datang dari supplier</small>
                </span>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('stock-outs.create') }}" class="quick-action">
                <span class="stat-icon tone-bad"><i class="bi bi-box-arrow-up"></i></span>
                <span>
                    <strong>Catat stok keluar</strong>
                    <small>Barang diambil atau dikirim</small>
                </span>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('stock-transfers.create') }}" class="quick-action">
                <span class="stat-icon tone-info"><i class="bi bi-arrow-left-right"></i></span>
                <span>
                    <strong>Pindah barang</strong>
                    <small>Pindahkan antar lokasi</small>
                </span>
            </a>
        </div>
    </div>
@endunless

{{-- ============ KARTU RINGKASAN ============ --}}
<div class="row g-3 mb-3">
    <div class="{{ $isAdmin ? 'col-6 col-xl-3' : 'col-md-4' }}">
        <div class="card stat-card h-100">
            <div class="card-body">
                <span class="stat-icon tone-brand"><i class="bi bi-box-seam"></i></span>
                <div>
                    <div class="stat-label">Jenis barang</div>
                    <div class="stat-value">{{ number_format($totalItems) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="{{ $isAdmin ? 'col-6 col-xl-3' : 'col-md-4' }}">
        <div class="card stat-card h-100">
            <div class="card-body">
                <span class="stat-icon tone-ok"><i class="bi bi-stack"></i></span>
                <div>
                    <div class="stat-label">Total stok</div>
                    <div class="stat-value">{{ number_format($totalStock) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="{{ $isAdmin ? 'col-6 col-xl-3' : 'col-md-4' }}">
        <div class="card stat-card h-100">
            <div class="card-body">
                <span class="stat-icon tone-info"><i class="bi bi-geo-alt"></i></span>
                <div>
                    <div class="stat-label">Lokasi</div>
                    <div class="stat-value">{{ number_format($totalLocations) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Supplier hanya tampil untuk admin --}}
    @if ($isAdmin)
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <span class="stat-icon tone-warn"><i class="bi bi-truck"></i></span>
                    <div>
                        <div class="stat-label">Supplier</div>
                        <div class="stat-value">{{ number_format($totalSuppliers) }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- ============ STOK MENIPIS ============ --}}
@if ($lowStockItems->isNotEmpty())
    <div class="card card-warn mb-3">
        <div class="card-body">
            <div class="panel-head">
                <h6 class="panel-title">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                    Stok menipis
                    <span class="pill pill-warn ms-1">{{ $lowStockItems->count() }}</span>
                </h6>
                @if ($isAdmin)
                    <a href="{{ route('items.index') }}">Kelola barang</a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-clean align-middle">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="text-end">Stok saat ini</th>
                            <th class="text-end">Batas minimum</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStockItems->take(8) as $low)
                            <tr>
                                <td>
                                    {{ $low->name }}
                                    <span class="sub">SKU: {{ $low->sku }}</span>
                                </td>
                                <td class="text-end">
                                    <span class="pill {{ $low->current_stock == 0 ? 'pill-bad' : 'pill-warn' }}">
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
                <div class="small text-secondary mt-2">
                    dan {{ $lowStockItems->count() - 8 }} barang lainnya.
                </div>
            @endif
        </div>
    </div>
@endif

{{-- ============ AKTIVITAS BULAN INI ============ --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <span class="stat-icon tone-ok"><i class="bi bi-box-arrow-in-down"></i></span>
                <div>
                    <div class="stat-label">Stok masuk bulan ini</div>
                    <div class="stat-value text-success">+{{ number_format($stockInMonth) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <span class="stat-icon tone-bad"><i class="bi bi-box-arrow-up"></i></span>
                <div>
                    <div class="stat-label">Stok keluar bulan ini</div>
                    <div class="stat-value text-danger">-{{ number_format($stockOutMonth) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body">
                <span class="stat-icon tone-info"><i class="bi bi-arrow-left-right"></i></span>
                <div>
                    <div class="stat-label">Pindah barang bulan ini</div>
                    <div class="stat-value">{{ number_format($transferMonth) }} <span class="fs-6 fw-normal text-secondary">transaksi</span></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ============ STOK PER LOKASI + SERIAL NUMBER ============ --}}
<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <div class="panel-head">
                    <h6 class="panel-title">Stok per lokasi</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean align-middle">
                        <thead>
                            <tr>
                                <th>Lokasi</th>
                                <th class="text-end">Total stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stockByLocation as $row)
                                <tr>
                                    <td>{{ $row->location->name ?? '-' }}</td>
                                    <td class="text-end fw-medium">{{ number_format($row->total) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="empty">Belum ada stok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <div class="panel-head">
                    <h6 class="panel-title">Status serial number</h6>
                </div>
                <ul class="status-list">
                    <li>
                        <span><span class="dot dot-ok"></span>Tersedia</span>
                        <span class="pill pill-ok">{{ $serialByStatus['available'] ?? 0 }}</span>
                    </li>
                    <li>
                        <span><span class="dot dot-muted"></span>Keluar</span>
                        <span class="pill pill-muted">{{ $serialByStatus['out'] ?? 0 }}</span>
                    </li>
                    <li>
                        <span><span class="dot dot-bad"></span>Rusak</span>
                        <span class="pill pill-bad">{{ $serialByStatus['damaged'] ?? 0 }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- ============ TRANSAKSI TERAKHIR ============ --}}
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="panel-head">
                    <h6 class="panel-title">Stok masuk terakhir</h6>
                    <a href="{{ route('stock-ins.index') }}">Lihat semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean align-middle">
                        <tbody>
                            @forelse ($recentIns as $row)
                                <tr>
                                    <td class="text-nowrap text-secondary">{{ $row->transaction_date?->format('d-m-Y') }}</td>
                                    <td>
                                        {{ $row->item->name ?? '-' }}
                                        <span class="sub">{{ $row->location->name ?? '-' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <span class="pill pill-ok">+{{ number_format($row->quantity) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="empty">Belum ada data.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="panel-head">
                    <h6 class="panel-title">Stok keluar terakhir</h6>
                    <a href="{{ route('stock-outs.index') }}">Lihat semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-clean align-middle">
                        <tbody>
                            @forelse ($recentOuts as $row)
                                <tr>
                                    <td class="text-nowrap text-secondary">{{ $row->transaction_date?->format('d-m-Y') }}</td>
                                    <td>
                                        {{ $row->item->name ?? '-' }}
                                        <span class="sub">{{ $row->location->name ?? '-' }}</span>
                                    </td>
                                    <td class="text-end">
                                        <span class="pill pill-bad">-{{ number_format($row->quantity) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="empty">Belum ada data.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ============ KHUSUS ADMIN: pengguna + aktivitas terbaru ============ --}}
@if ($isAdmin)
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="panel-head">
                        <h6 class="panel-title">Pengguna</h6>
                    </div>
                    <ul class="status-list">
                        <li>
                            <span><span class="dot dot-bad"></span>Admin</span>
                            <span class="pill pill-muted">{{ $totalAdmins }}</span>
                        </li>
                        <li>
                            <span><span class="dot dot-ok"></span>Petugas</span>
                            <span class="pill pill-muted">{{ $totalPetugas }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <div class="panel-head">
                        <h6 class="panel-title">Aktivitas terbaru</h6>
                        <a href="{{ route('activity-logs.index') }}">Lihat semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-clean align-middle">
                            <tbody>
                                @forelse ($recentLogs as $log)
                                    <tr>
                                        <td>{{ $log->description }}</td>
                                        <td class="text-end text-nowrap text-secondary">
                                            {{ $log->created_at?->diffForHumans() }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="empty">Belum ada aktivitas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

@endsection
