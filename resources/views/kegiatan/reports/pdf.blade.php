<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ strtoupper($report) }} — {{ $title }}</title>
    @include('kegiatan.reports.styles')
    <style>
        @page { margin: 30px 30px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { font-size: 17px; color: #18392f; margin-bottom: 6px; }
        .report-content { font-size: 10px; }
        .report-content h2 { font-size: 13px; page-break-after: avoid; }
        .report-content h3 { font-size: 11px; page-break-after: avoid; }
        .report-content th, .report-content td { padding: 6px; word-wrap: break-word; }
        .report-content table { table-layout: fixed; }
        thead { display: table-header-group; }
        tfoot { display: table-row-group; }
        tr { page-break-inside: avoid; }
        footer { position: fixed; bottom: -25px; font-size: 9px; color: #51655e; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
    <p>PD Pemuda Persis Kabupaten Bandung</p>
    <h1>{{ strtoupper($report) }} — {{ $title }}</h1>
    <footer>{{ strtoupper($report) }} · PD Pemuda Persis Kabupaten Bandung · Halaman <span class="page-number"></span></footer>
    @include('kegiatan.reports.content')
</body>
</html>
