@php
    $orgName = $orgProfile?->org_name ?? 'PD Pemuda Persis Kabupaten Bandung';
    $orgAddress = $orgProfile?->address ?? 'Jl. Raya Banjaran, Blk Pesantren Persis 3 Pameungpeuk, Kabupaten Bandung – 40376';
    $orgEmail = $orgProfile?->email ?? 'pdpemudapersis.kabbandung@gmail.com';
    $paperStyle = $docxBodyHtml !== null && ! empty($pageLayout)
        ? sprintf(
            'padding: %s%% %s%% %s%% %s%%; aspect-ratio: %d / %d;',
            $pageLayout['padTopPct'],
            $pageLayout['padRightPct'],
            $pageLayout['padBottomPct'],
            $pageLayout['padLeftPct'],
            $pageLayout['pageW'],
            $pageLayout['pageH']
        )
        : 'padding: 24px 28px;';
    $pageRatio = ! empty($pageLayout) && ! empty($pageLayout['pageW'])
        ? round($pageLayout['pageH'] / $pageLayout['pageW'], 4)
        : 1.4142;
@endphp

<div class="relative overflow-hidden rounded-xl border border-stone-line bg-white shadow-sm"
     style="max-width: 620px; width: 100%; margin: 0 auto;">
    {{-- Bar status di luar margin kertas agar tidak menggeser margin atas dokumen --}}
    <div class="relative z-10 flex items-center justify-between gap-2 font-sans text-xs"
         style="padding: 10px 16px; border-bottom: 1px dashed #d6d3d1; background: #fafaf9;">
        <span style="display: inline-flex; align-items: center; border-radius: 9999px; background: #fef3c7; color: #92400e; padding: 2px 10px; font-weight: 600;">
            DRAF · Pratinjau Sementara
        </span>
        <span style="display: inline-flex; align-items: center; gap: 8px; color: #6b7280;">
            <span>{{ $templateName ? 'Template: '.$templateName : 'Format Standar Organisasi' }}</span>
            @if (! empty($previewPdfBase64))
                <span style="border-radius: 9999px; background: #dcfce7; color: #166534; padding: 1px 8px; font-weight: 600; font-size: 11px;">
                    DOCX Asli
                </span>
            @else
                <span data-page-count-badge style="border-radius: 9999px; background: #f3f4f6; color: #374151; padding: 1px 8px; font-weight: 600; font-size: 11px;">
                    1 Halaman
                </span>
            @endif
        </span>
    </div>

    @if (! empty($previewPdfBase64))
        <div class="relative overflow-hidden"
             data-preview-engine="libreoffice"
             style="width: 100%; aspect-ratio: {{ $pageLayout['pageW'] ?? 11906 }} / {{ $pageLayout['pageH'] ?? 16838 }}; background: #ffffff;">
            <iframe data-pdf-preview-frame
                    title="Pratinjau Dokumen Surat"
                    style="width: calc(100% + 36px); height: calc(100% + 24px); margin: -12px -22px -12px -14px; border: 0; display: block; background: #ffffff; opacity: 0; transition: opacity 180ms ease;"></iframe>
            <textarea data-pdf-preview-base64 hidden>{{ $previewPdfBase64 }}</textarea>

            {{-- Watermark DRAF (BR-09, AC-25, AC-26) --}}
            <div aria-hidden="true"
                 style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; user-select: none; overflow: hidden;">
                <span style="transform: rotate(-30deg); font-family: sans-serif; font-size: 4.5rem; font-weight: 800; letter-spacing: 0.25em; color: rgba(220, 38, 38, 0.14); text-transform: uppercase;">
                    DRAF
                </span>
            </div>
        </div>
    @else
    <div class="relative"
         data-preview-paper
         data-page-ratio="{{ $pageRatio }}"
         style="{{ $paperStyle }} font-family: 'Times New Roman', Times, serif; font-size: 12px; color: #111827; overflow-wrap: anywhere; word-break: break-word;">
        {{-- Watermark DRAF (BR-09, AC-25, AC-26) --}}
        <div aria-hidden="true"
             style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; user-select: none; overflow: hidden;">
            <span style="transform: rotate(-30deg); font-family: sans-serif; font-size: 4.5rem; font-weight: 800; letter-spacing: 0.25em; color: rgba(220, 38, 38, 0.12); text-transform: uppercase;">
                DRAF
            </span>
        </div>

        <div class="relative z-10">
            @if ($docxBodyHtml !== null)
                <div style="line-height: 1.35;">
                    {!! $docxBodyHtml !!}
                </div>
            @else
            {{-- Kop Surat Standar PD Pemuda Persis Kab. Bandung --}}
            <div style="text-align: center; border-bottom: 3px double #166534; padding-bottom: 10px; margin-bottom: 14px;">
                <p style="margin: 0; font-size: 12px; font-weight: 700; letter-spacing: 0.04em; color: #166534; text-transform: uppercase;">
                    Pimpinan Daerah
                </p>
                <p style="margin: 2px 0 0; font-size: 16px; font-weight: 800; letter-spacing: 0.03em; color: #14532d; text-transform: uppercase;">
                    {{ $orgName }}
                </p>
                <p style="margin: 3px 0 0; font-size: 11px; color: #166534;">
                    Sekretariat : {{ $orgAddress }}
                    @if ($orgEmail)
                        &nbsp;Email : {{ $orgEmail }}
                    @endif
                </p>
            </div>

            {{-- Nomor & Titimangsa --}}
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 13px;">
                <tr>
                    <td style="width: 60%; vertical-align: top;">
                        <table style="border-collapse: collapse;">
                            <tr>
                                <td style="padding: 1px 8px 1px 0; vertical-align: top;">Nomor</td>
                                <td style="padding: 1px 6px 1px 0; vertical-align: top;">:</td>
                                <td style="padding: 1px 0; font-family: monospace; font-weight: 600;">{{ $variables['nomor_surat'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 1px 8px 1px 0; vertical-align: top;">Lampiran</td>
                                <td style="padding: 1px 6px 1px 0; vertical-align: top;">:</td>
                                <td style="padding: 1px 0;">{{ $variables['lampiran'] }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 1px 8px 1px 0; vertical-align: top;">Perihal</td>
                                <td style="padding: 1px 6px 1px 0; vertical-align: top;">:</td>
                                <td style="padding: 1px 0; font-weight: 600;">{{ $variables['perihal'] !== '' ? $variables['perihal'] : '—' }}</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 40%; vertical-align: top; text-align: right; line-height: 1.4;">
                        <p style="margin: 0; text-decoration: underline;">Pameungpeuk, {{ $variables['tanggal_hijriyah'] }}</p>
                        <p style="margin: 2px 0 0;">{{ $variables['tanggal_masehi'] }}</p>
                    </td>
                </tr>
            </table>

            {{-- Tujuan --}}
            <div style="margin-bottom: 16px; line-height: 1.45;">
                <p style="margin: 0;">Kepada Yang Kami Hormati</p>
                <p style="margin: 2px 0; font-weight: 700;">{!! $variables['kepada'] !== '' ? nl2br(e($variables['kepada']), false) : '—' !!}</p>
                <p style="margin: 0;">Di</p>
                <p style="margin: 0;">Tempat</p>
            </div>

            {{-- Isi Surat --}}
            <div style="min-height: 120px; line-height: 1.6; text-align: justify; margin-bottom: 24px;">
                @if (trim($bodyText) !== '')
                    {!! nl2br(e($bodyText), false) !!}
                @else
                    <p style="margin: 0; font-style: italic; color: #9ca3af;">
                        (Isi surat akan tampil di sini saat diketik; atau unggah file .docx pada Master Template untuk menampilkan format lengkap template.)
                    </p>
                @endif
            </div>

            {{-- Penutup: Ketua di kiri, Sekretaris di kanan (tanpa gambar TTD & cap sesuai BR-09) --}}
            <table style="width: 100%; border-collapse: collapse; margin-top: 12px; text-align: center; font-size: 13px;">
                <tr>
                    <td style="width: 50%; vertical-align: top; padding: 0 8px;">
                        <p style="margin: 0;">Ketua,</p>
                        <div style="height: 52px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-style: italic; color: #9ca3af;">
                            (tanpa TTD di mode draf)
                        </div>
                        <p style="margin: 0; font-weight: 700; text-decoration: underline;">{{ $variables['nama_ketua'] }}</p>
                        <p style="margin: 2px 0 0; font-size: 12px;">NPA. {{ $variables['npa_ketua'] }}</p>
                    </td>
                    <td style="width: 50%; vertical-align: top; padding: 0 8px;">
                        <p style="margin: 0;">Sekretaris,</p>
                        <div style="height: 52px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-style: italic; color: #9ca3af;">
                            (tanpa TTD di mode draf)
                        </div>
                        <p style="margin: 0; font-weight: 700; text-decoration: underline;">{{ $variables['nama_sekretaris'] }}</p>
                        <p style="margin: 2px 0 0; font-size: 12px;">NPA. {{ $variables['npa_sekretaris'] }}</p>
                    </td>
                </tr>
            </table>
        @endif
        </div>
    </div>
    @endif
</div>
