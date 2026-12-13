<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Surat Masuk</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1a1a1a; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { margin: 0 0 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #eee; }
        .footer { margin-top: 14px; color: #555; font-size: 10px; }
    </style>
</head>
<body>
    <h1>Rekap Surat Masuk</h1>
    <p class="meta">
        Periode:
        @if (isset($filters['date_from']) || isset($filters['date_to']))
            {{ isset($filters['date_from']) ? \Illuminate\Support\Carbon::parse($filters['date_from'])->format('d/m/Y') : '...' }}
            s.d.
            {{ isset($filters['date_to']) ? \Illuminate\Support\Carbon::parse($filters['date_to'])->format('d/m/Y') : '...' }}
        @else
            Semua
        @endif
        &nbsp;|&nbsp; Kategori: {{ $filters['category'] ?? 'Semua' }}
        &nbsp;|&nbsp; Status: {{ $filters['status'] ?? 'Semua' }}
        &nbsp;|&nbsp; Total: {{ $letters->count() }} surat
    </p>

    <table>
        <thead>
            <tr>
                <th style="width: 6%">No.</th>
                <th>No. Surat</th>
                <th style="width: 16%">Tanggal</th>
                <th>Kategori</th>
                <th style="width: 18%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($letters as $letter)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $letter->letter_number }}</td>
                    <td>{{ $letter->received_date->format('d/m/Y') }}</td>
                    <td>{{ $letter->category }}</td>
                    <td>{{ $letter->status }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Tidak ada surat masuk yang sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dicetak oleh {{ $printedBy }} pada {{ $printedAt->format('d/m/Y H:i') }}</p>
</body>
</html>