@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">

        <div class="mb-3">
            <h5 class="mb-1">Laporan</h5>
            <p class="text-muted small mb-0">
                Pilih jenis laporan, periode, dan lokasi, lalu cetak atau unduh.
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">

            <div class="col-md-3">
                <label for="type" class="form-label">Jenis Laporan</label>
                <select name="type" id="type" class="form-select">
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected($filters['type'] === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label for="from" class="form-label">Dari Tanggal</label>
                <input type="date" name="from" id="from" value="{{ $filters['from'] }}" class="form-control">
            </div>

            <div class="col-md-2">
                <label for="to" class="form-label">Sampai Tanggal</label>
                <input type="date" name="to" id="to" value="{{ $filters['to'] }}" class="form-control">
            </div>

            <div class="col-md-3">
                <label for="location_id" class="form-label">Lokasi</label>
                <select name="location_id" id="location_id" class="form-select">
                    <option value="">Semua lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) $filters['location_id'] === (string) $location->id)>
                            {{ $location->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Tampilkan
                </button>
            </div>
        </form>

        <div class="form-text mt-2" id="date-note"></div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-start mb-3">
            <div>
                <h5 class="mb-1">{{ $report['title'] }}</h5>
                @foreach ($report['subtitle'] as $line)
                    <div class="text-muted small">{{ $line }}</div>
                @endforeach
                <div class="text-muted small">Jumlah data: {{ number_format(count($report['rows'])) }}</div>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('reports.print', array_filter($filters)) }}" target="_blank"
                   class="btn btn-outline-secondary">
                    <i class="bi bi-printer"></i> Cetak / Simpan PDF
                </a>
                <a href="{{ route('reports.export', array_filter($filters)) }}" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel (CSV)
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        @foreach ($report['headers'] as $header)
                            <th>{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['headers']) }}" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Tidak ada data untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (!empty($report['note']))
            <div class="small text-muted mt-2">{{ $report['note'] }}</div>
        @endif

    </div>
</div>

<script>
(function () {
    const typeSelect = document.getElementById('type');
    const fromInput = document.getElementById('from');
    const toInput = document.getElementById('to');
    const note = document.getElementById('date-note');

    function toggleDates() {
        const isStock = typeSelect.value === 'stock';

        fromInput.disabled = isStock;
        toInput.disabled = isStock;
        note.textContent = isStock
            ? 'Laporan stok saat ini menampilkan posisi terbaru, jadi filter tanggal tidak dipakai.'
            : '';
    }

    typeSelect.addEventListener('change', toggleDates);
    toggleDates();
})();
</script>
@endsection