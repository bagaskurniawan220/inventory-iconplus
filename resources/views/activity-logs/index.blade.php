@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="mb-3">
            <h5 class="mb-1">Log Aktivitas</h5>
            <p class="text-muted small mb-0">
                Riwayat aktivitas pengguna pada sistem.
            </p>
        </div>

        <form method="GET" action="{{ route('activity-logs.index') }}" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ $search }}" class="form-control"
                       placeholder="Cari deskripsi atau nama pengguna">
            </div>
            <div class="col-md-4">
                <select name="action" class="form-select">
                    <option value="">Semua aktivitas</option>
                    @foreach ($actions as $item)
                        <option value="{{ $item }}" @selected($action === $item)>
                            {{ ucfirst($item) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Cari
                </button>
                <a href="{{ route('activity-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $logs->firstItem() + $loop->index }}</td>
                            <td class="text-nowrap">{{ $log->created_at?->format('d-m-Y H:i') }}</td>
                            <td>{{ $log->user->name ?? '-' }}</td>
                            <td><span class="badge bg-primary">{{ ucfirst($log->action) }}</span></td>
                            <td>{{ $log->description ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada log aktivitas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $logs->links() }}

    </div>
</div>
@endsection
