<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} - Inventory IconPlus</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-size: 12px; background: #fff; }
        table th, table td { padding: 4px 6px !important; vertical-align: top; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body class="p-3">

    <div class="d-print-none mb-3 d-flex gap-2 align-items-center">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.close()">Tutup</button>
        <span class="text-muted small">Di jendela cetak, pilih tujuan "Simpan sebagai PDF" untuk membuat file PDF.</span>
    </div>

    <div class="mb-3">
        <div class="fw-bold fs-5">Inventory IconPlus</div>
        <div class="fw-semibold">{{ $report['title'] }}</div>
        @foreach ($report['subtitle'] as $line)
            <div>{{ $line }}</div>
        @endforeach
    </div>

    <table class="table table-bordered table-sm">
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
                    <td colspan="{{ count($report['headers']) }}" class="text-center text-muted">
                        Tidak ada data untuk filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($report['note']))
        <div class="small text-muted mb-2">{{ $report['note'] }}</div>
    @endif

    <div class="small text-muted mt-3">
        Jumlah data: {{ number_format(count($report['rows'])) }}
        | Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d-m-Y H:i') }}
    </div>

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>