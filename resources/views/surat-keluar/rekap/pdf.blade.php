<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi Surat Keluar - PD Pemuda Persis Kab. Bandung</title>
    <style>
        @page { margin: 28px 28px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1c2420; margin: 0; }
        .org { font-size: 10px; font-weight: bold; color: #0d3b2e; text-transform: uppercase; letter-spacing: 0.4px; margin: 0; }
        h1 { font-size: 15px; color: #0d3b2e; margin: 4px 0 6px; }
        .meta { font-size: 8.5px; color: #4c5a54; margin-bottom: 12px; }
        .filters { background: #f5f5f2; border: 1px solid #dcdfd9; padding: 7px 10px; margin-bottom: 12px; font-size: 8.5px; }
        .filters strong { color: #0d3b2e; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #0d3b2e; color: #ffffff; text-align: left; padding: 6px; font-size: 8.5px; border: 1px solid #0d3b2e; }
        td { padding: 5px 6px; border: 1px solid #d5dbd7; vertical-align: top; word-wrap: break-word; }
        tbody tr:nth-child(even) { background: #fafaf8; }
        .empty { text-align: center; padding: 18px; color: #5b6761; }
        footer { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 8px; color: #5b6761; border-top: 1px solid #dcdfd9; padding-top: 4px; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
    <p class="org">Pimpinan Daerah Pemuda Persatuan Islam Kabupaten Bandung</p>
    <h1>Rekapitulasi Surat Keluar (RPT-01)</h1>
    <p class="meta">
        Dicetak pada {{ $generatedAt->format('d/m/Y H:i') }} WIB | Total surat: {{ $totalLetters }}
    </p>

    @if (! empty($filterLabels))
        <div class="filters">
            <strong>Filter Aktif:</strong>
            @foreach ($filterLabels as $label => $value)
                {{ $label }}: {{ $value }}@unless($loop->last) | @endunless
            @endforeach
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 17%;">Nomor Surat</th>
                <th style="width: 9%;">Kode Tujuan</th>
                <th style="width: 12%;">Jenis Surat</th>
                <th style="width: 22%;">Perihal</th>
                <th style="width: 15%;">Pihak Tujuan</th>
                <th style="width: 8%;">Tgl Surat</th>
                <th style="width: 7%;">Disetujui</th>
                <th style="width: 6%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($letters as $index => $letter)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $letter->letter_number ?: '-' }}</td>
                    <td>{{ $letter->letterDestinationCode?->code ?? '-' }}</td>
                    <td>{{ $letter->letterType ? $letter->letterType->code . ' - ' . $letter->letterType->name : '-' }}</td>
                    <td>{{ $letter->subject }}</td>
                    <td>{{ $letter->recipient_name }}</td>
                    <td>{{ $letter->letter_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $letter->approved_at?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ \Modules\SuratKeluar\Services\OutgoingLetterRecapService::STATUS_LABELS[$letter->status] ?? $letter->status_label }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Tidak ada surat keluar yang sesuai dengan filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <footer>
        RPT-01 Rekapitulasi Surat Keluar | PD Pemuda Persis Kabupaten Bandung | Halaman <span class="page-number"></span>
    </footer>
</body>
</html>
