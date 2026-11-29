@extends('layouts.app')

@section('title', 'Stok Opname')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">Riwayat Stok Opname</h5>
                <p class="text-muted small mb-0">
                    Pencocokan stok sistem dengan hasil hitung fisik di gudang.
                </p>
            </div>

            <a href="{{ route('stock-opnames.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Stok Opname
            </a>
        </div>

        {{-- Filter status --}}
        <div class="btn-group mb-3" role="group">
            <a href="{{ route('stock-opnames.index') }}"
               class="btn btn-sm {{ $status === '' ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
            <a href="{{ route('stock-opnames.index', ['status' => 'pending']) }}"
               class="btn btn-sm {{ $status === 'pending' ? 'btn-primary' : 'btn-outline-primary' }}">Menunggu</a>
            <a href="{{ route('stock-opnames.index', ['status' => 'approved']) }}"
               class="btn btn-sm {{ $status === 'approved' ? 'btn-primary' : 'btn-outline-primary' }}">Disetujui</a>
            <a href="{{ route('stock-opnames.index', ['status' => 'rejected']) }}"
               class="btn btn-sm {{ $status === 'rejected' ? 'btn-primary' : 'btn-outline-primary' }}">Ditolak</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Lokasi</th>
                        <th class="text-end">Sistem</th>
                        <th class="text-end">Fisik</th>
                        <th class="text-end">Selisih</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Petugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($opnames as $opname)
                        <tr>
                            <td>{{ $opnames->firstItem() + $loop->index }}</td>

                            <td class="text-nowrap">{{ $opname->created_at?->format('d-m-Y H:i') }}</td>

                            <td>
                                <div class="fw-semibold">{{ $opname->item->name ?? '-' }}</div>
                                <small class="text-muted">SKU: {{ $opname->item->sku ?? '-' }}</small>
                            </td>

                            <td>{{ $opname->location->name ?? '-' }}</td>

                            <td class="text-end">{{ number_format($opname->system_quantity) }}</td>
                            <td class="text-end">{{ number_format($opname->physical_quantity) }}</td>

                            <td class="text-end">
                                @if ($opname->difference > 0)
                                    <span class="badge bg-success">+{{ number_format($opname->difference) }}</span>
                                @elseif ($opname->difference < 0)
                                    <span class="badge bg-danger">{{ number_format($opname->difference) }}</span>
                                @else
                                    <span class="badge bg-secondary">0</span>
                                @endif
                            </td>

                            <td>{{ $opname->reason ?: '-' }}</td>

                            <td>
                                @if ($opname->status === 'pending')
                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                @elseif ($opname->status === 'approved')
                                    <span class="badge bg-success">Disetujui</span>
                                @else
                                    <span class="badge bg-danger">Ditolak</span>
                                @endif
                            </td>

                            <td>{{ $opname->user->name ?? '-' }}</td>

                            <td class="text-nowrap">
                                @if ($opname->status === 'pending')
                                    @if (auth()->user()->isAdmin())
                                        <form method="POST"
                                              action="{{ route('stock-opnames.approve', $opname) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Setujui opname ini? Stok akan disesuaikan.');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-lg"></i> Setujui
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('stock-opnames.reject', $opname) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Tolak opname ini? Stok tidak akan berubah.');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-x-lg"></i> Tolak
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">Menunggu admin</span>
                                    @endif
                                @else
                                    <div class="small text-muted">
                                        {{ $opname->approver->name ?? '-' }}
                                        <div>{{ $opname->approved_at?->format('d-m-Y H:i') }}</div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada data stok opname.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $opnames->links() }}

    </div>
</div>
@endsection