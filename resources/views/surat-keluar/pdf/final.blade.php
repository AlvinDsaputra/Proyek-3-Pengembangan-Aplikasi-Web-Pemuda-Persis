<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letter->letter_number ?: 'Surat Keluar' }}</title>
    @php
        $marTop    = $pageLayout['marTopPt']    ?? 36;
        $marRight  = $pageLayout['marRightPt']  ?? 56;
        $marBottom = $pageLayout['marBottomPt'] ?? 56;
        $marLeft   = $pageLayout['marLeftPt']   ?? 48;

        $orgName    = $orgProfile?->org_name ?? 'PD Pemuda Persis Kabupaten Bandung';
        $orgAddress = $orgProfile?->address ?? 'Jl. Raya Banjaran, Blk Pesantren Persis 3 Pameungpeuk, Kabupaten Bandung – 40376';
        $orgEmail   = $orgProfile?->email ?? 'pdpemudapersis.kabbandung@gmail.com';
    @endphp
    <style>
        @page {
            margin: {{ $marTop }}pt {{ $marRight }}pt {{ $marBottom }}pt {{ $marLeft }}pt;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.4;
            color: #111827;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }
        p {
            margin: 0;
        }
        table {
            border-collapse: collapse;
        }
    </style>
</head>
<body>
    @if ($docxBodyHtml !== null)
        {!! $docxBodyHtml !!}
    @else
        {{-- Kop Surat Resmi PD Pemuda Persis Kab. Bandung --}}
        <div style="text-align: center; border-bottom: 3pt double #166534; padding-bottom: 8pt; margin-bottom: 14pt;">
            <p style="font-size: 13pt; font-weight: 700; letter-spacing: 0.04em; color: #166534; text-transform: uppercase;">
                PIMPINAN DAERAH
            </p>
            <p style="margin-top: 2pt; font-size: 16pt; font-weight: 700; letter-spacing: 0.03em; color: #14532d; text-transform: uppercase;">
                {{ $orgName }}
            </p>
            <p style="margin-top: 3pt; font-size: 10pt; color: #166534;">
                Sekretariat : {{ $orgAddress }}
                @if ($orgEmail)
                    &nbsp;Email : {{ $orgEmail }}
                @endif
            </p>
        </div>

        {{-- Nomor, Lampiran, Perihal & Titimangsa Pameungpeuk (Hijriah di atas Masehi) --}}
        <table style="width: 100%; margin-bottom: 14pt; font-size: 12pt;">
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <table>
                        <tr>
                            <td style="padding: 1pt 8pt 1pt 0; vertical-align: top;">Nomor</td>
                            <td style="padding: 1pt 6pt 1pt 0; vertical-align: top;">:</td>
                            <td style="padding: 1pt 0; font-weight: 700;">{{ $variables['nomor_surat'] }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 1pt 8pt 1pt 0; vertical-align: top;">Lampiran</td>
                            <td style="padding: 1pt 6pt 1pt 0; vertical-align: top;">:</td>
                            <td style="padding: 1pt 0;">{{ $variables['lampiran'] }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 1pt 8pt 1pt 0; vertical-align: top;">Perihal</td>
                            <td style="padding: 1pt 6pt 1pt 0; vertical-align: top;">:</td>
                            <td style="padding: 1pt 0; font-weight: 700;">{{ $variables['perihal'] !== '' ? $variables['perihal'] : '—' }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 40%; vertical-align: top; text-align: right; line-height: 1.4;">
                    <p style="text-decoration: underline;">Pameungpeuk, {{ $variables['tanggal_hijriyah'] }}</p>
                    <p style="margin-top: 2pt;">{{ $variables['tanggal_masehi'] }}</p>
                </td>
            </tr>
        </table>

        {{-- Tujuan --}}
        <div style="margin-bottom: 14pt; line-height: 1.45;">
            <p>Kepada Yang Kami Hormati</p>
            <p style="margin: 2pt 0; font-weight: 700;">{!! $variables['kepada'] !== '' ? nl2br(e($variables['kepada']), false) : '—' !!}</p>
            <p>Di</p>
            <p>Tempat</p>
        </div>

        {{-- Isi Surat --}}
        <div style="min-height: 120pt; line-height: 1.55; text-align: justify; margin-bottom: 24pt;">
            {!! nl2br(e($bodyText), false) !!}
        </div>

        {{-- Blok Tanda Tangan: Ketua PD (kiri), Cap Organisasi (tengah), Sekretaris (kanan) --}}
        <div style="position: relative; width: 100%; margin-top: 12pt; page-break-inside: avoid;">
            @if (! empty($mediaAssets['cap_organisasi']))
                <img src="{{ $mediaAssets['cap_organisasi'] }}"
                     alt="Cap Organisasi"
                     style="position: absolute; left: 42%; top: 8pt; height: 74pt; width: auto; opacity: 0.85; z-index: 2;" />
            @endif

            <table style="width: 100%; text-align: center; font-size: 12pt; position: relative; z-index: 1;">
                <tr>
                    <td style="width: 50%; vertical-align: top; padding: 0 8pt;">
                        <p>Ketua,</p>
                        <div style="height: 54pt; padding: 4pt 0;">
                            @if (! empty($mediaAssets['ttd_ketua']))
                                <img src="{{ $mediaAssets['ttd_ketua'] }}"
                                     alt="TTD Ketua"
                                     style="height: 48pt; width: auto; max-width: 140pt;" />
                            @endif
                        </div>
                        <p style="font-weight: 700; text-decoration: underline;">{{ $variables['nama_ketua'] }}</p>
                        <p style="margin-top: 2pt; font-size: 11pt;">NPA. {{ $variables['npa_ketua'] }}</p>
                    </td>
                    <td style="width: 50%; vertical-align: top; padding: 0 8pt;">
                        <p>Sekretaris,</p>
                        <div style="height: 54pt; padding: 4pt 0;">
                            @if (! empty($mediaAssets['ttd_sekretaris']))
                                <img src="{{ $mediaAssets['ttd_sekretaris'] }}"
                                     alt="TTD Sekretaris"
                                     style="height: 48pt; width: auto; max-width: 140pt;" />
                            @endif
                        </div>
                        <p style="font-weight: 700; text-decoration: underline;">{{ $variables['nama_sekretaris'] }}</p>
                        <p style="margin-top: 2pt; font-size: 11pt;">NPA. {{ $variables['npa_sekretaris'] }}</p>
                    </td>
                </tr>
            </table>
        </div>
    @endif
</body>
</html>
