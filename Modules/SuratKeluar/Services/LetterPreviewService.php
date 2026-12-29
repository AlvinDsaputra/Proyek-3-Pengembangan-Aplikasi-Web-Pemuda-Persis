<?php

namespace Modules\SuratKeluar\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\OrganizationProfile;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterVariable;
use Modules\SuratKeluar\Models\OutgoingLetter;

class LetterPreviewService
{
    private const W_NS   = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const R_NS   = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const A_NS   = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const WP_NS  = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';
    private const WPG_NS = 'http://schemas.microsoft.com/office/word/2010/wordprocessingGroup';
    private const WPS_NS = 'http://schemas.microsoft.com/office/word/2010/wordprocessingShape';
    private const PIC_NS = 'http://schemas.openxmlformats.org/drawingml/2006/picture';
    private const MC_NS  = 'http://schemas.openxmlformats.org/markup-compatibility/2006';

    /** Lebar area konten Word standar (~18cm = ~10206 twips). */
    private const PAGE_WIDTH_DXA = 10206.0;

    /** Lebar area konten aktif dari sectPr dokumen yang sedang dirender (dalam dxa/twips). */
    private float $pageContentWidthDxa = self::PAGE_WIDTH_DXA;

    /** Ukuran kertas & margin proporsional dari sectPr dokumen terakhir yang dirender. */
    private ?array $pageLayout = null;

    /** Mode render khusus PDF (satuan pt tanpa aspect-ratio + shaping Arab untuk DomPDF). */
    private bool $pdfMode = false;

    /**
     * Aset gambar base64 untuk mode PDF final (ttd_ketua, ttd_sekretaris, cap_organisasi).
     *
     * @var array<string, ?string>
     */
    private array $pdfMediaAssets = [];

    public function __construct(
        private readonly ?LibreOfficeConverter $libreOffice = null,
    ) {}

    /**
     * Render pratinjau untuk surat tersimpan di halaman Detail Surat (mode DRAF, tanpa TTD & cap).
     * Otomatis memakai DOCX Asli via LibreOffice bila tersedia (fallback ke HTML bila tidak tersedia).
     */
    public function renderForLetter(OutgoingLetter $letter): string
    {
        $letter->loadMissing(['letterType', 'letterTemplate', 'letterDestinationCode', 'createdBy']);

        return $this->renderFromPayload([
            'letter_type_id'             => $letter->letter_type_id,
            'letter_template_id'         => $letter->letter_template_id,
            'letter_destination_code_id' => $letter->letter_destination_code_id,
            'letter_date'                => $letter->letter_date?->toDateString(),
            'subject'                    => $letter->subject,
            'recipient_name'             => $letter->recipient_name,
            'attachment'                 => $letter->attachment,
            'body'                       => $letter->body,
            'variables_data'             => $letter->variables_data ?? [],
        ], $letter->createdBy, $letter, true);
    }

    /**
     * Render HTML pratinjau real-time dari isian form tanpa menyimpan atau mengambil nomor urut.
     * Mode live saat mengetik selalu memakai jalur cepat (~50ms); Detail Surat ($preferLibreOffice = true)
     * memakai LibreOffice (.docx asli -> PDF) dengan fallback otomatis ke HTML.
     */
    public function renderFromPayload(
        array $payload,
        ?User $author,
        ?OutgoingLetter $existingLetter = null,
        bool $preferLibreOffice = false
    ): string {
        $template = ! empty($payload['letter_template_id'])
            ? LetterTemplate::find((int) $payload['letter_template_id'])
            : null;

        $variables = $this->resolveVariables($payload, $author, $existingLetter);

        $this->pageLayout = null;
        $docxBodyHtml = null;
        $previewPdfBase64 = null;

        if ($template && $template->file_path && Storage::disk('local')->exists($template->file_path)) {
            $sourcePath = Storage::disk('local')->path($template->file_path);

            if ($preferLibreOffice) {
                $previewPdfBase64 = $this->renderDocxPreviewViaLibreOffice($sourcePath, $variables);
            }

            if ($previewPdfBase64 === null) {
                $docxBodyHtml = $this->renderDocxToHtml($sourcePath, $variables);
            }
        }

        return view('surat-keluar.draf._preview-sheet', [
            'previewPdfBase64' => $previewPdfBase64,
            'docxBodyHtml'     => $docxBodyHtml,
            'pageLayout'       => $this->pageLayout,
            'variables'        => $variables,
            'bodyText'         => (string) ($payload['body'] ?? ''),
            'templateName'     => $template?->name,
            'orgProfile'       => OrganizationProfile::current(),
            'isSaved'          => $existingLetter !== null,
        ])->render();
    }

    /**
     * Hasilkan pratinjau PDF sementara (mode DRAF, tanpa TTD & Cap) langsung dari .docx via LibreOffice
     * untuk halaman Detail Surat. Mengembalikan null bila tidak tersedia agar fallback ke HTML.
     *
     * @param  array<string, string>  $variables
     */
    private function renderDocxPreviewViaLibreOffice(string $sourcePath, array $variables): ?string
    {
        $converter = $this->libreOffice ?? app(LibreOfficeConverter::class);
        if (! $converter->isAvailable()) {
            return null;
        }

        $cacheDir = storage_path('framework/cache/surat-preview');
        $cacheHash = sha1('v4|'.$sourcePath.'|'.(@filemtime($sourcePath) ?: 0).'|'.json_encode($variables));
        $cacheFile = $cacheDir.DIRECTORY_SEPARATOR.$cacheHash.'.pdf';

        if (! app()->runningUnitTests() && is_file($cacheFile)) {
            $cached = @file_get_contents($cacheFile);
            if (is_string($cached) && str_starts_with($cached, '%PDF-')) {
                return base64_encode($cached);
            }
        }

        $tempDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'surat-preview-'.Str::random(12);
        $tempDocx = $tempDir.DIRECTORY_SEPARATOR.'preview.docx';

        try {
            @mkdir($tempDir, 0777, true);
            app(LetterDocxService::class)->buildFilledDocxFile($sourcePath, $variables, $tempDocx, []);

            $pdfPath = $converter->convertDocxToPdf($tempDocx, $tempDir);
            if ($pdfPath === null || ! is_file($pdfPath)) {
                return null;
            }

            $binary = @file_get_contents($pdfPath);
            if (! is_string($binary) || ! str_starts_with($binary, '%PDF-')) {
                return null;
            }

            if (! app()->runningUnitTests()) {
                @mkdir($cacheDir, 0777, true);
                @file_put_contents($cacheFile, $binary);
            }

            return base64_encode($binary);
        } catch (\Throwable) {
            return null;
        } finally {
            if (is_dir($tempDir)) {
                foreach (@scandir($tempDir) ?: [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    @unlink($tempDir.DIRECTORY_SEPARATOR.$item);
                }
                @rmdir($tempDir);
            }
        }
    }

    /**
     * Render isi .docx khusus untuk konversi PDF final (DomPDF) dengan satuan pt,
     * shaping huruf Arab RTL, serta penyisipan gambar TTD & cap organisasi.
     *
     * @param  array<string, string>   $variables
     * @param  array<string, ?string>  $mediaAssets
     * @return array{html: ?string, pageLayout: ?array<string, mixed>}
     */
    public function renderDocxForPdf(string $filePath, array $variables, array $mediaAssets = []): array
    {
        $this->pdfMode = true;
        $this->pdfMediaAssets = $mediaAssets;
        $this->pageLayout = null;

        try {
            $html = $this->renderDocxToHtml($filePath, $variables);

            return [
                'html'       => $html,
                'pageLayout' => $this->pageLayout,
            ];
        } finally {
            $this->pdfMode = false;
            $this->pdfMediaAssets = [];
        }
    }

    public static function resolveActiveKetua(): ?User
    {
        $activeUsers = fn () => User::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'));

        $activePeriod = OrganizationalPeriod::active();
        if ($activePeriod !== null) {
            $periodKetua = $activeUsers()
                ->whereHas('roles', fn ($q) => $q
                    ->where('slug', 'ketua')
                    ->where('user_roles.period_id', $activePeriod->id))
                ->orderByDesc('id')
                ->first();

            if ($periodKetua !== null) {
                return $periodKetua;
            }
        }

        return $activeUsers()
            ->whereHas('roles', fn ($q) => $q->where('slug', 'ketua'))
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Susun nilai seluruh tag variabel untuk pratinjau DRAF.
     * Tag TTD & cap sengaja dikosongkan sesuai BR-09.
     *
     * @return array<string, string>
     */
    public function resolveVariables(array $payload, ?User $author, ?OutgoingLetter $existingLetter = null): array
    {
        $date = $this->parseDate($payload['letter_date'] ?? null);

        $ketua = self::resolveActiveKetua();
        $sekretaris = $existingLetter?->createdBy ?? $author;

        $rawInput = is_array($payload['variables_data'] ?? null) ? $payload['variables_data'] : [];
        $defs = $rawInput !== []
            ? LetterVariable::whereIn('key', array_keys($rawInput))->get()->keyBy('key')
            : collect();

        $resolved = [];
        foreach ($rawInput as $key => $value) {
            if (! is_string($key)) {
                continue;
            }
            $strVal = is_scalar($value) ? (string) $value : '';
            $def = $defs[$key] ?? null;
            $resolved[$key] = $def ? $def->displayValue($strVal) : $strVal;
        }

        $attachment = trim((string) ($payload['attachment'] ?? ''));

        return array_merge($resolved, [
            'nomor_surat'      => $existingLetter?->letter_number ?: '(terbit saat disimpan)',
            'tanggal_masehi'   => LetterDate::masehiText($date),
            'tanggal_hijriyah' => LetterDate::hijriText($date),
            'nama_ketua'       => $ketua !== null ? $ketua->name : (filled($resolved['nama_ketua'] ?? null) ? $resolved['nama_ketua'] : '-'),
            'npa_ketua'        => $ketua !== null ? ($ketua->npa ?: '-') : (filled($resolved['npa_ketua'] ?? null) ? $resolved['npa_ketua'] : '-'),
            'nama_sekretaris'  => $sekretaris?->name ?? ($resolved['nama_sekretaris'] ?? '-'),
            'npa_sekretaris'   => $sekretaris?->npa ?? ($resolved['npa_sekretaris'] ?? '-'),
            'perihal'          => (string) ($payload['subject'] ?? ''),
            'kepada'           => (string) ($payload['recipient_name'] ?? ''),
            'lampiran'         => $attachment !== '' ? $attachment : '-',
            'ttd_ketua'        => '',
            'ttd_sekretaris'   => '',
            'cap_organisasi'   => '',
        ]);
    }

    private function parseDate(mixed $raw): CarbonImmutable
    {
        if (is_string($raw) && $raw !== '') {
            try {
                return CarbonImmutable::parse($raw);
            } catch (\Throwable) {
                // fallback ke tanggal hari ini bila input belum lengkap
            }
        }

        return CarbonImmutable::today();
    }

    private function renderDocxToHtml(string $filePath, array $variables): ?string
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return null;
        }

        $headerParts = [];
        $footerParts = [];
        $documentXml = $zip->getFromName('word/document.xml');

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! is_string($name)) {
                continue;
            }
            if (preg_match('#^word/(header\d*\.xml)$#', $name, $m)) {
                $content = $zip->getFromIndex($i);
                if (is_string($content) && $content !== '') {
                    $headerParts[] = [
                        'xml'    => $content,
                        'images' => $this->extractMediaImages($zip, 'word/_rels/'.$m[1].'.rels'),
                    ];
                }
            } elseif (preg_match('#^word/(footer\d*\.xml)$#', $name, $m)) {
                $content = $zip->getFromIndex($i);
                if (is_string($content) && $content !== '') {
                    $footerParts[] = [
                        'xml'    => $content,
                        'images' => $this->extractMediaImages($zip, 'word/_rels/'.$m[1].'.rels'),
                    ];
                }
            }
        }

        if (! is_string($documentXml) || $documentXml === '') {
            $zip->close();

            return null;
        }

        $layout = $this->extractPageLayout($documentXml, $headerParts !== []);
        $this->pageLayout = $layout;
        $this->pageContentWidthDxa = $layout['contentWidthDxa'];
        $docImages = $this->extractMediaImages($zip, 'word/_rels/document.xml.rels');
        $paragraphStyles = $this->extractParagraphStyles($zip);
        $zip->close();

        $chunks = [];
        foreach ($headerParts as $part) {
            $chunks = array_merge($chunks, $this->renderXmlRoot($part['xml'], 'hdr', $variables, $part['images'], $paragraphStyles));
        }
        $chunks = array_merge($chunks, $this->renderXmlRoot($documentXml, 'body', $variables, $docImages, $paragraphStyles));
        foreach ($footerParts as $part) {
            $chunks = array_merge($chunks, $this->renderXmlRoot($part['xml'], 'ftr', $variables, $part['images'], $paragraphStyles));
        }

        return implode("\n", $chunks);
    }

    /**
     * Ekstrak ukuran kertas (pgSz) dan margin halaman (pgMar) dari sectPr dokumen .docx
     * agar pratinjau mengikuti ukuran kertas & margin asli template.
     *
     * @return array{pageW: int, pageH: int, contentWidthDxa: float, padTopPct: float, padRightPct: float, padBottomPct: float, padLeftPct: float}
     */
    private function extractPageLayout(string $documentXml, bool $hasHeader = false): array
    {
        $pageW = 11906; // A4 default (210mm)
        $pageH = 16838; // A4 default (297mm)
        $marTop = 1134; // ~2cm
        $marHeader = 522;
        $marRight = 1134;
        $marBottom = 1134;
        $marLeft = 1134;

        $dom = new \DOMDocument();
        if (@$dom->loadXML($documentXml)) {
            $sectPr = $dom->getElementsByTagNameNS(self::W_NS, 'sectPr')->item(0);
            if ($sectPr instanceof \DOMElement) {
                $pgSz = $sectPr->getElementsByTagNameNS(self::W_NS, 'pgSz')->item(0);
                if ($pgSz instanceof \DOMElement) {
                    $w = (int) ($pgSz->getAttributeNS(self::W_NS, 'w') ?: $pgSz->getAttribute('w:w'));
                    $h = (int) ($pgSz->getAttributeNS(self::W_NS, 'h') ?: $pgSz->getAttribute('w:h'));
                    if ($w >= 4000 && $h >= 4000) {
                        $pageW = $w;
                        $pageH = $h;
                    }
                }

                $pgMar = $sectPr->getElementsByTagNameNS(self::W_NS, 'pgMar')->item(0);
                if ($pgMar instanceof \DOMElement) {
                    $top = $pgMar->getAttributeNS(self::W_NS, 'top') ?: $pgMar->getAttribute('w:top');
                    $hdr = $pgMar->getAttributeNS(self::W_NS, 'header') ?: $pgMar->getAttribute('w:header');
                    $right = $pgMar->getAttributeNS(self::W_NS, 'right') ?: $pgMar->getAttribute('w:right');
                    $bottom = $pgMar->getAttributeNS(self::W_NS, 'bottom') ?: $pgMar->getAttribute('w:bottom');
                    $left = $pgMar->getAttributeNS(self::W_NS, 'left') ?: $pgMar->getAttribute('w:left');
                    if ($top !== '') {
                        $marTop = max(0, (int) $top);
                    }
                    if ($hdr !== '') {
                        $marHeader = max(0, (int) $hdr);
                    }
                    if ($right !== '') {
                        $marRight = max(0, (int) $right);
                    }
                    if ($bottom !== '') {
                        $marBottom = max(0, (int) $bottom);
                    }
                    if ($left !== '') {
                        $marLeft = max(0, (int) $left);
                    }
                }
            }
        }

        $usable = $pageW - $marLeft - $marRight;
        $contentWidthDxa = $usable >= 3000 ? (float) $usable : self::PAGE_WIDTH_DXA;
        // Bila dokumen memakai Word Header, header sudah dirender di atas body pada pratinjau HTML
        // sehingga padding atas kertas cukup memakai margin header (bukan marTop yang sudah mencakup tinggi Kop)
        $effectiveTop = $hasHeader ? min($marTop, $marHeader) : $marTop;

        return [
            'pageW'           => $pageW,
            'pageH'           => $pageH,
            'pageWPt'         => round($pageW / 20, 1),
            'pageHPt'         => round($pageH / 20, 1),
            'marTopPt'        => round($marTop / 20, 1),
            'marRightPt'      => round($marRight / 20, 1),
            'marBottomPt'     => round($marBottom / 20, 1),
            'marLeftPt'       => round($marLeft / 20, 1),
            'contentWidthDxa' => $contentWidthDxa,
            'padTopPct'       => round(min(25, ($effectiveTop / $pageW) * 100), 2),
            'padRightPct'     => round(min(25, ($marRight / $pageW) * 100), 2),
            'padBottomPct'    => round(min(25, ($marBottom / $pageW) * 100), 2),
            'padLeftPct'      => round(min(25, ($marLeft / $pageW) * 100), 2),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $paragraphStyles
     * @return array<int, string>
     */
    private function renderXmlRoot(string $xml, string $rootTag, array $variables, array $images, array $paragraphStyles = []): array
    {
        $dom = new \DOMDocument();
        if (! @$dom->loadXML($xml)) {
            return [];
        }

        $root = $dom->getElementsByTagNameNS(self::W_NS, $rootTag)->item(0);
        if (! $root) {
            return [];
        }

        $chunks = [];
        foreach ($root->childNodes as $node) {
            if (! $node instanceof \DOMElement || $node->namespaceURI !== self::W_NS) {
                continue;
            }

            if ($node->localName === 'p') {
                $chunks[] = $this->renderParagraph($node, $variables, $images, false, $paragraphStyles);
            } elseif ($node->localName === 'tbl') {
                $chunks[] = $this->renderTable($node, $variables, $images, $paragraphStyles);
            }
        }

        if ($this->pdfMode && $rootTag === 'body') {
            return $this->keepClosingWithSignatureForPdf($chunks);
        }

        return $chunks;
    }

    /**
     * Bungkus paragraf penutup (maksimal 2 paragraf non-kosong sebelum TTD, misal kalimat penutup
     * dan doa Arab) bersama blok tanda tangan dalam satu grup page-break-inside: avoid agar
     * halaman ke-2 tidak pernah berisi tanda tangan sendirian tanpa kalimat penutup.
     *
     * @param  array<int, string>  $chunks
     * @return array<int, string>
     */
    private function keepClosingWithSignatureForPdf(array $chunks): array
    {
        $sigIdx = null;
        for ($i = count($chunks) - 1; $i >= 0; $i--) {
            $plain = strip_tags($chunks[$i]);
            if (stripos($plain, 'Ketua') !== false && stripos($plain, 'Sekretaris') !== false) {
                $sigIdx = $i;
                break;
            }
        }

        if ($sigIdx === null || $sigIdx === 0) {
            return $chunks;
        }

        $startIdx = $sigIdx;
        $nonEmptyIncluded = 0;

        for ($j = $sigIdx - 1; $j >= 0 && $nonEmptyIncluded < 2; $j--) {
            $chunk = $chunks[$j];
            if (str_contains($chunk, '<table') || str_contains($chunk, '<img')) {
                break;
            }

            $plain = trim(html_entity_decode(strip_tags($chunk), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $plain = trim(str_replace("\u{00A0}", '', $plain));

            $startIdx = $j;
            if ($plain !== '') {
                $nonEmptyIncluded++;
            }
        }

        if ($startIdx === $sigIdx) {
            return $chunks;
        }

        $grouped = '<div style="page-break-inside: avoid;">'
            .implode("\n", array_slice($chunks, $startIdx, $sigIdx - $startIdx + 1))
            .'</div>';

        return array_merge(
            array_slice($chunks, 0, $startIdx),
            [$grouped],
            array_slice($chunks, $sigIdx + 1)
        );
    }

    /**
     * Ekstrak definisi style paragraf dari word/styles.xml (misal Heading1 untuk doa Arab RTL).
     *
     * @return array<string, array<string, mixed>>
     */
    private function extractParagraphStyles(\ZipArchive $zip): array
    {
        $stylesXml = $zip->getFromName('word/styles.xml');
        if (! is_string($stylesXml) || $stylesXml === '') {
            return [];
        }

        $dom = new \DOMDocument();
        if (! @$dom->loadXML($stylesXml)) {
            return [];
        }

        $rawNodes = [];
        foreach ($dom->getElementsByTagNameNS(self::W_NS, 'style') as $styleEl) {
            if (! $styleEl instanceof \DOMElement) {
                continue;
            }
            $type = $styleEl->getAttributeNS(self::W_NS, 'type') ?: $styleEl->getAttribute('w:type');
            $styleId = $styleEl->getAttributeNS(self::W_NS, 'styleId') ?: $styleEl->getAttribute('w:styleId');
            if ($type !== 'paragraph' || $styleId === '') {
                continue;
            }

            $basedOn = null;
            $pPr = null;
            $rPr = null;
            foreach ($styleEl->childNodes as $child) {
                if (! $child instanceof \DOMElement || $child->namespaceURI !== self::W_NS) {
                    continue;
                }
                if ($child->localName === 'basedOn') {
                    $basedOn = $child->getAttributeNS(self::W_NS, 'val') ?: $child->getAttribute('w:val');
                } elseif ($child->localName === 'pPr') {
                    $pPr = $child;
                } elseif ($child->localName === 'rPr') {
                    $rPr = $child;
                }
            }

            $rawNodes[$styleId] = [
                'basedOn' => $basedOn ?: null,
                'pPr'     => $pPr,
                'rPr'     => $rPr,
            ];
        }

        $resolved = [];
        foreach (array_keys($rawNodes) as $styleId) {
            $chain = [];
            $visited = [];
            $curr = $styleId;
            while ($curr !== null && isset($rawNodes[$curr]) && ! isset($visited[$curr])) {
                $visited[$curr] = true;
                array_unshift($chain, $rawNodes[$curr]);
                $curr = $rawNodes[$curr]['basedOn'];
            }

            $props = [
                'align'          => null,
                'bidi'           => false,
                'tightSpacing'   => false,
                'spaceAfterPx'   => null,
                'lineHeight'     => null,
                'indentLeftDxa'  => 0,
                'indentRightDxa' => 0,
                'rPr'            => $this->defaultStyle(),
            ];

            foreach ($chain as $node) {
                if ($node['pPr'] instanceof \DOMElement) {
                    $this->applyPPrToProps($node['pPr'], $props, false);
                }
                if ($node['rPr'] instanceof \DOMElement) {
                    $props['rPr'] = $this->parseRPr($node['rPr'], $props['rPr']);
                }
            }

            $resolved[$styleId] = $props;
        }

        return $resolved;
    }

    /** @param array<string, mixed> $props */
    private function applyPPrToProps(\DOMElement $pPr, array &$props, bool $skipIndents): void
    {
        $bidiNode = $pPr->getElementsByTagNameNS(self::W_NS, 'bidi')->item(0);
        if ($bidiNode instanceof \DOMElement) {
            $bidiVal = $bidiNode->getAttributeNS(self::W_NS, 'val') ?: $bidiNode->getAttribute('w:val');
            $props['bidi'] = $bidiVal !== '0' && $bidiVal !== 'false';
        }

        $jc = $pPr->getElementsByTagNameNS(self::W_NS, 'jc')->item(0);
        if ($jc instanceof \DOMElement) {
            $val = $jc->getAttributeNS(self::W_NS, 'val') ?: $jc->getAttribute('w:val');
            $props['align'] = match ($val) {
                'center'             => 'center',
                'right', 'end'       => 'right',
                'both', 'distribute' => 'justify',
                default              => 'left',
            };
        }

        $spacing = $pPr->getElementsByTagNameNS(self::W_NS, 'spacing')->item(0);
        if ($spacing instanceof \DOMElement) {
            $after = $spacing->getAttributeNS(self::W_NS, 'after') ?: $spacing->getAttribute('w:after');
            if ($after !== '') {
                $props['tightSpacing'] = $after === '0';
                $props['spaceAfterPx'] = min(24, max(0, (int) round(((int) $after) / 20)));
            }
            $line = $spacing->getAttributeNS(self::W_NS, 'line') ?: $spacing->getAttribute('w:line');
            $lineRule = $spacing->getAttributeNS(self::W_NS, 'lineRule') ?: $spacing->getAttribute('w:lineRule');
            if ($line !== '' && (int) $line > 0 && ($lineRule === '' || $lineRule === 'auto')) {
                $props['lineHeight'] = round(max(1.08, min(2.0, (((int) $line) / 240) * 1.15)), 2);
            }
        }

        if (! $skipIndents) {
            $ind = $pPr->getElementsByTagNameNS(self::W_NS, 'ind')->item(0);
            if ($ind instanceof \DOMElement) {
                $leftAttr = $ind->getAttributeNS(self::W_NS, 'left') ?: $ind->getAttribute('w:left');
                if ($leftAttr !== '') {
                    $props['indentLeftDxa'] = max(0, (int) $leftAttr);
                }
                $rightAttr = $ind->getAttributeNS(self::W_NS, 'right') ?: $ind->getAttribute('w:right');
                if ($rightAttr !== '') {
                    $props['indentRightDxa'] = max(0, (int) $rightAttr);
                }
            }
        }
    }

    /** @return array<string, string> peta rId -> data URI base64 */
    private function extractMediaImages(\ZipArchive $zip, string $relsPath): array
    {
        $relsXml = $zip->getFromName($relsPath);
        if (! is_string($relsXml) || $relsXml === '') {
            return [];
        }

        $dom = new \DOMDocument();
        if (! @$dom->loadXML($relsXml)) {
            return [];
        }

        $map = [];
        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            if ($id === '' || $target === '') {
                continue;
            }

            $normalized = ltrim(str_replace('../', '', $target), '/');
            $entryPath = str_starts_with($normalized, 'word/') ? $normalized : 'word/'.$normalized;
            $ext = strtolower(pathinfo($entryPath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png'  => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'gif'  => 'image/gif',
                default => null,
            };

            if ($mime === null) {
                continue;
            }

            $binary = $zip->getFromName($entryPath);
            if (is_string($binary) && $binary !== '') {
                $map[$id] = 'data:'.$mime.';base64,'.base64_encode($binary);
            }
        }

        return $map;
    }

    private function renderTable(\DOMElement $tbl, array $variables, array $images, array $paragraphStyles = []): string
    {
        $tableWidth = 0;
        $tableWidthType = 'dxa';
        $tableIndentDxa = 0;
        $tableAlign = null;
        $colWidths = [];

        foreach ($tbl->childNodes as $child) {
            if (! $child instanceof \DOMElement || $child->namespaceURI !== self::W_NS) {
                continue;
            }
            if ($child->localName === 'tblPr') {
                $tblW = $child->getElementsByTagNameNS(self::W_NS, 'tblW')->item(0);
                if ($tblW instanceof \DOMElement) {
                    $tableWidth = (int) ($tblW->getAttributeNS(self::W_NS, 'w') ?: $tblW->getAttribute('w:w'));
                    $wType = $tblW->getAttributeNS(self::W_NS, 'type') ?: $tblW->getAttribute('w:type');
                    if ($wType !== '') {
                        $tableWidthType = $wType;
                    }
                }
                $tblInd = $child->getElementsByTagNameNS(self::W_NS, 'tblInd')->item(0);
                if ($tblInd instanceof \DOMElement) {
                    $tableIndentDxa = max(0, (int) ($tblInd->getAttributeNS(self::W_NS, 'w') ?: $tblInd->getAttribute('w:w')));
                }
                $tblJc = $child->getElementsByTagNameNS(self::W_NS, 'jc')->item(0);
                if ($tblJc instanceof \DOMElement) {
                    $tableAlign = $tblJc->getAttributeNS(self::W_NS, 'val') ?: $tblJc->getAttribute('w:val');
                }
            } elseif ($child->localName === 'tblGrid') {
                foreach ($child->childNodes as $col) {
                    if ($col instanceof \DOMElement && $col->localName === 'gridCol') {
                        $colWidths[] = (int) ($col->getAttributeNS(self::W_NS, 'w') ?: $col->getAttribute('w:w'));
                    }
                }
            }
        }

        if ($tableWidth <= 0 && $colWidths !== []) {
            $tableWidth = array_sum($colWidths);
        }

        // Kumpulkan seluruh baris dulu untuk menghitung rowspan (w:vMerge), colspan (w:gridSpan), dan trHeight
        $rawRows = [];
        foreach ($tbl->childNodes as $tr) {
            if (! $tr instanceof \DOMElement || $tr->namespaceURI !== self::W_NS || $tr->localName !== 'tr') {
                continue;
            }

            $trHeightDxa = 0;
            foreach ($tr->childNodes as $trChild) {
                if ($trChild instanceof \DOMElement && $trChild->namespaceURI === self::W_NS && $trChild->localName === 'trPr') {
                    $trH = $trChild->getElementsByTagNameNS(self::W_NS, 'trHeight')->item(0);
                    if ($trH instanceof \DOMElement) {
                        $trHeightDxa = max(0, (int) ($trH->getAttributeNS(self::W_NS, 'val') ?: $trH->getAttribute('w:val')));
                    }
                }
            }

            $cells = [];
            $gridColIdx = 0;
            foreach ($tr->childNodes as $tc) {
                if (! $tc instanceof \DOMElement || $tc->namespaceURI !== self::W_NS || $tc->localName !== 'tc') {
                    continue;
                }

                $colspan = 1;
                $vMerge = null;
                $tcWidth = 0;

                foreach ($tc->childNodes as $tcChild) {
                    if (! $tcChild instanceof \DOMElement || $tcChild->localName !== 'tcPr') {
                        continue;
                    }
                    $gs = $tcChild->getElementsByTagNameNS(self::W_NS, 'gridSpan')->item(0);
                    if ($gs instanceof \DOMElement) {
                        $colspan = max(1, (int) ($gs->getAttributeNS(self::W_NS, 'val') ?: $gs->getAttribute('w:val')));
                    }
                    $vm = $tcChild->getElementsByTagNameNS(self::W_NS, 'vMerge')->item(0);
                    if ($vm instanceof \DOMElement) {
                        $val = $vm->getAttributeNS(self::W_NS, 'val') ?: $vm->getAttribute('w:val');
                        $vMerge = $val === 'restart' ? 'restart' : 'continue';
                    }
                    $tcW = $tcChild->getElementsByTagNameNS(self::W_NS, 'tcW')->item(0);
                    if ($tcW instanceof \DOMElement) {
                        $tcWidth = (int) ($tcW->getAttributeNS(self::W_NS, 'w') ?: $tcW->getAttribute('w:w'));
                    }
                }

                $cellParagraphs = [];
                foreach ($tc->childNodes as $tcChild) {
                    if ($tcChild instanceof \DOMElement && $tcChild->namespaceURI === self::W_NS && $tcChild->localName === 'p') {
                        $cellParagraphs[] = $this->renderParagraph($tcChild, $variables, $images, true, $paragraphStyles, $tcWidth);
                    }
                }

                $cells[] = [
                    'colIndex' => $gridColIdx,
                    'colspan'  => $colspan,
                    'vMerge'   => $vMerge,
                    'rowspan'  => 1,
                    'skip'     => $vMerge === 'continue',
                    'width'    => $tcWidth,
                    'html'     => implode('', $cellParagraphs),
                ];

                $gridColIdx += $colspan;
            }

            $rawRows[] = [
                'heightDxa' => $trHeightDxa,
                'cells'     => $cells,
            ];
        }

        // Hitung rowspan ke atas untuk sel dengan vMerge="continue"
        $activeRestartByCol = [];
        foreach ($rawRows as $rIdx => $row) {
            foreach ($row['cells'] as $cIdx => $cell) {
                $colKey = $cell['colIndex'];
                if ($cell['vMerge'] === 'restart') {
                    $activeRestartByCol[$colKey] = [$rIdx, $cIdx];
                } elseif ($cell['vMerge'] === 'continue' && isset($activeRestartByCol[$colKey])) {
                    [$restartR, $restartC] = $activeRestartByCol[$colKey];
                    $rawRows[$restartR]['cells'][$restartC]['rowspan']++;
                } else {
                    unset($activeRestartByCol[$colKey]);
                }
            }
        }

        $rowsHtml = [];
        foreach ($rawRows as $row) {
            $pdfRowHeightPt = ($this->pdfMode && $row['heightDxa'] > 0)
                ? max(12, round($row['heightDxa'] / 20, 1))
                : null;

            $cellsHtml = [];
            foreach ($row['cells'] as $cell) {
                if ($cell['skip']) {
                    continue;
                }

                $attrs = [];
                if ($cell['colspan'] > 1) {
                    $attrs[] = 'colspan="'.$cell['colspan'].'"';
                }
                if ($cell['rowspan'] > 1) {
                    $attrs[] = 'rowspan="'.$cell['rowspan'].'"';
                }

                $widthStyle = '';
                if ($tableWidth > 0 && $cell['width'] > 0) {
                    $pct = round(($cell['width'] / $tableWidth) * 100, 1);
                    $widthStyle = " width: {$pct}%;";
                }

                $cellHeightStyle = ($pdfRowHeightPt !== null && $cell['rowspan'] === 1)
                    ? " height: {$pdfRowHeightPt}pt;"
                    : '';

                $attrStr = $attrs !== [] ? ' '.implode(' ', $attrs) : '';
                $cellsHtml[] = '<td'.$attrStr.' style="vertical-align: top; padding: 1px 6px 1px 0;'.$widthStyle.$cellHeightStyle.'">'.$cell['html'].'</td>';
            }

            if ($cellsHtml !== []) {
                $trStyle = '';
                if ($row['heightDxa'] > 0) {
                    if ($this->pdfMode) {
                        $trStyle = ' style="height: '.$pdfRowHeightPt.'pt;"';
                    } else {
                        $rowHeightPx = max(14, (int) round(($row['heightDxa'] / $this->pageContentWidthDxa) * 540));
                        $trStyle = ' style="height: '.$rowHeightPx.'px;"';
                    }
                }
                $rowsHtml[] = '<tr'.$trStyle.'>'.implode('', $cellsHtml).'</tr>';
            }
        }

        $indPct = ($tableIndentDxa > 0 && $this->pageContentWidthDxa > 0)
            ? min(45, round(($tableIndentDxa / $this->pageContentWidthDxa) * 100, 1))
            : 0;

        if ($tableWidthType === 'pct' && $tableWidth > 0) {
            $tblWidthPct = min(100 - $indPct, max(20, round($tableWidth / 50, 1)));
        } elseif ($tableWidth > 0 && $this->pageContentWidthDxa > 0) {
            $tblWidthPct = min(100 - $indPct, max(20, round(($tableWidth / $this->pageContentWidthDxa) * 100, 1)));
        } else {
            $tblWidthPct = 100 - $indPct;
        }

        $marginCss = match (true) {
            $tableAlign === 'center' && $tblWidthPct < 99 => '10px auto 6px auto',
            $tableAlign === 'right' && $tblWidthPct < 99  => '10px 0 6px auto',
            $indPct > 0                                   => '8px 0 6px '.$indPct.'%',
            default                                       => '12px 0 6px 0',
        };

        $fontUnit = $this->pdfMode ? '11pt' : '12px';

        return '<table style="width: '.$tblWidthPct.'%; border-collapse: collapse; margin: '.$marginCss.'; font-size: '.$fontUnit.'; line-height: 1.4;"><tbody>'.implode('', $rowsHtml).'</tbody></table>';
    }

    private function renderParagraph(
        \DOMElement $p,
        array $variables,
        array $images,
        bool $inTableCell = false,
        array $paragraphStyles = [],
        int $containerWidthDxa = 0,
        bool $inTextBox = false
    ): string {
        $props = [
            'align'          => null,
            'bidi'           => false,
            'tightSpacing'   => false,
            'spaceAfterPx'   => null,
            'lineHeight'     => null,
            'indentLeftDxa'  => 0,
            'indentRightDxa' => 0,
        ];
        $paraDefaultStyle = $this->defaultStyle();

        foreach ($p->childNodes as $child) {
            if (! $child instanceof \DOMElement || $child->namespaceURI !== self::W_NS || $child->localName !== 'pPr') {
                continue;
            }

            $pStyleNode = $child->getElementsByTagNameNS(self::W_NS, 'pStyle')->item(0);
            if ($pStyleNode instanceof \DOMElement) {
                $styleId = $pStyleNode->getAttributeNS(self::W_NS, 'val') ?: $pStyleNode->getAttribute('w:val');
                if ($styleId !== '' && isset($paragraphStyles[$styleId])) {
                    $base = $paragraphStyles[$styleId];
                    $props['align'] = $base['align'];
                    $props['bidi'] = $base['bidi'];
                    $props['tightSpacing'] = $base['tightSpacing'];
                    $props['spaceAfterPx'] = $base['spaceAfterPx'];
                    $props['lineHeight'] = $base['lineHeight'];
                    $props['indentLeftDxa'] = $base['indentLeftDxa'];
                    $props['indentRightDxa'] = $base['indentRightDxa'];
                    $paraDefaultStyle = $base['rPr'];
                }
            }

            $this->applyPPrToProps($child, $props, false);

            $pRPr = $child->getElementsByTagNameNS(self::W_NS, 'rPr')->item(0);
            if ($pRPr instanceof \DOMElement) {
                $paraDefaultStyle = $this->parseRPr($pRPr, $paraDefaultStyle);
            }
        }

        $align = $props['align'] ?? ($props['bidi'] ? 'right' : 'left');
        $bidi = $props['bidi'];
        $tightSpacing = $props['tightSpacing'];
        $spaceAfterPx = $props['spaceAfterPx'];
        $lineHeight = $props['lineHeight'];
        $indentLeftDxa = $props['indentLeftDxa'];
        $indentRightDxa = $props['indentRightDxa'];

        $filteredAllHidden = false;
        $runs = $this->collectParagraphRuns($p, $images, $variables, $paraDefaultStyle, $paragraphStyles, $align, $filteredAllHidden);
        if ($runs === []) {
            if ($filteredAllHidden) {
                return '';
            }

            return $inTableCell ? '' : '<p style="margin: 2px 0; min-height: 0.9em;">&nbsp;</p>';
        }

        $flatText = '';
        $charRunIndex = [];
        foreach ($runs as $idx => $run) {
            if ($run['type'] !== 'text') {
                continue;
            }
            $len = mb_strlen($run['text'], 'UTF-8');
            $flatText .= $run['text'];
            for ($i = 0; $i < $len; $i++) {
                $charRunIndex[] = $idx;
            }
        }

        $overlayParts = [];
        $blockParts = [];
        $inlineHtml = '';

        $contentWidthEmu = $this->pageContentWidthDxa * 635.0;
        foreach ($runs as $run) {
            if ($run['type'] === 'overlay_html') {
                $overlayParts[] = $run['html'];
            } elseif ($run['type'] === 'block_html') {
                $blockParts[] = $run['html'];
            } elseif ($run['type'] === 'image') {
                if ($this->pdfMode && ! empty($run['cx']) && ! empty($run['cy'])) {
                    $wPt = round($run['cx'] / 12700, 1);
                    $hPt = round($run['cy'] / 12700, 1);
                    $inlineHtml .= '<img src="'.e($run['src']).'" alt="" style="display: inline-block; width: '.$wPt.'pt; height: '.$hPt.'pt; vertical-align: middle; margin: 2pt 0;" />';
                } elseif (! empty($run['cx']) && $contentWidthEmu > 0) {
                    $widthPct = min(100, max(2, round(($run['cx'] / $contentWidthEmu) * 100, 2)));
                    $inlineHtml .= '<img src="'.e($run['src']).'" alt="" style="display: inline-block; width: '.$widthPct.'%; height: auto; max-width: 100%; vertical-align: middle; margin: 2px 0;" />';
                } else {
                    $inlineHtml .= '<img src="'.e($run['src']).'" alt="" style="display: inline-block; max-height: 64px; vertical-align: middle; margin: 2px 4px;" />';
                }
            }
        }

        if ($flatText !== '') {
            $inlineHtml .= $this->renderStyledTextWithPlaceholders($flatText, $charRunIndex, $runs, $variables);
        }

        $output = implode('', $overlayParts);
        if (($inlineHtml !== '' && trim(strip_tags($inlineHtml)) !== '') || str_contains($inlineHtml, '<img')) {
            $compact = $tightSpacing || $inTableCell || $inTextBox;
            $marginCss = $inTableCell || $inTextBox
                ? '0'
                : ($spaceAfterPx !== null ? '0 0 '.$spaceAfterPx.'px 0' : ($tightSpacing ? '0' : '2px 0'));
            $lh = $lineHeight ?? ($compact ? 1.18 : 1.35);
            if ($bidi && $lh < 1.2) {
                $lh = 1.2;
            }
            $styles = [
                'margin: '.$marginCss,
                'line-height: '.$lh,
                'text-align: '.$align,
                'position: relative',
                'z-index: 1',
            ];
            if ($inTextBox) {
                if ($indentLeftDxa > 0) {
                    $px = min(120, round($indentLeftDxa / 20, 1));
                    $styles[] = 'margin-left: '.$px.'px';
                }
            } else {
                $refWidth = $containerWidthDxa > 0 ? (float) $containerWidthDxa : $this->pageContentWidthDxa;
                if ($indentLeftDxa > 0) {
                    $pct = min(45, round(($indentLeftDxa / $refWidth) * 100, 1));
                    $styles[] = 'margin-left: '.$pct.'%';
                }
                if ($indentRightDxa > 0) {
                    $pct = min(45, round(($indentRightDxa / $refWidth) * 100, 1));
                    $styles[] = 'margin-right: '.$pct.'%';
                }
            }
            if ($inTableCell && preg_match('/^:\s+/', ltrim($flatText)) === 1) {
                $styles[] = 'padding-left: 0.7em';
                $styles[] = 'text-indent: -0.7em';
            }
            $dirAttr = $this->pdfMode ? '' : ' dir="'.($bidi ? 'rtl' : 'auto').'"';
            $output .= '<p'.$dirAttr.' style="'.implode('; ', $styles).';">'.$inlineHtml.'</p>';
        }

        foreach ($blockParts as $blockHtml) {
            $output .= $blockHtml;
        }

        if ($output === '') {
            return '<p style="margin: 2px 0; min-height: 0.9em;">&nbsp;</p>';
        }

        return $output;
    }

    /**
     * Kumpulkan run hanya dari anak langsung paragraf (dan hyperlink/Choice),
     * melewati mc:Fallback agar teks tidak terduplikasi.
     *
     * @return array<int, array<string, mixed>>
     */
    private function collectParagraphRuns(
        \DOMElement $p,
        array $images,
        array $variables,
        array $paraDefaultStyle,
        array $paragraphStyles = [],
        string $paraAlign = 'left',
        bool &$filteredAllHidden = false
    ): array {
        $runs = [];
        $directRuns = $this->findDirectRuns($p);
        $skippedHiddenCount = 0;

        foreach ($directRuns as $r) {
            $style = $this->extractRunStyle($r, $paraDefaultStyle);
            $effectiveSz = ! empty($style['rtl']) ? ($style['szCs'] ?? $style['sz']) : $style['sz'];
            // Lewati teks tersembunyi atau artefak konversi PDF->Word berukuran <= 2pt (seperti "++")
            if ($style['vanish'] || ($effectiveSz !== null && $effectiveSz <= 4)) {
                $skippedHiddenCount++;
                continue;
            }

            $text = '';
            foreach ($r->childNodes as $child) {
                if (! $child instanceof \DOMElement) {
                    continue;
                }

                if ($child->namespaceURI === self::MC_NS && $child->localName === 'AlternateContent') {
                    $choice = $this->findChoiceNode($child);
                    if ($choice) {
                        foreach ($choice->childNodes as $choiceChild) {
                            if ($choiceChild instanceof \DOMElement && $choiceChild->localName === 'drawing') {
                                $this->appendDrawing($choiceChild, $images, $variables, $runs, $paragraphStyles, $paraAlign);
                            }
                        }
                    }
                    continue;
                }

                if ($child->namespaceURI !== self::W_NS) {
                    continue;
                }

                if ($child->localName === 'drawing') {
                    $this->appendDrawing($child, $images, $variables, $runs, $paragraphStyles, $paraAlign);
                } elseif ($child->localName === 't') {
                    $text .= $child->textContent;
                } elseif ($child->localName === 'tab') {
                    $text .= '    ';
                } elseif ($child->localName === 'br') {
                    $text .= "\n";
                }
            }

            if ($text !== '') {
                $runs[] = array_merge($style, [
                    'type' => 'text',
                    'text' => $text,
                ]);
            }
        }

        if ($runs === [] && $skippedHiddenCount > 0 && $skippedHiddenCount === count($directRuns)) {
            $filteredAllHidden = true;
        }

        return $runs;
    }

    /** @return array<int, \DOMElement> */
    private function findDirectRuns(\DOMElement $container): array
    {
        $result = [];
        foreach ($container->childNodes as $child) {
            if (! $child instanceof \DOMElement) {
                continue;
            }
            if ($child->namespaceURI === self::W_NS && $child->localName === 'r') {
                $result[] = $child;
            } elseif ($child->namespaceURI === self::W_NS && in_array($child->localName, ['hyperlink', 'ins', 'smartTag'], true)) {
                $result = array_merge($result, $this->findDirectRuns($child));
            }
        }

        return $result;
    }

    private function findChoiceNode(\DOMElement $altContent): ?\DOMElement
    {
        foreach ($altContent->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->namespaceURI === self::MC_NS && $child->localName === 'Choice') {
                return $child;
            }
        }

        return null;
    }

    private function appendDrawing(
        \DOMElement $drawing,
        array $images,
        array $variables,
        array &$runs,
        array $paragraphStyles = [],
        string $paraAlign = 'left'
    ): void {
        $extX = 0;
        $extY = 0;
        $extent = $drawing->getElementsByTagNameNS(self::WP_NS, 'extent')->item(0);
        if ($extent instanceof \DOMElement) {
            $extX = max(0, (int) $extent->getAttribute('cx'));
            $extY = max(0, (int) $extent->getAttribute('cy'));
        }

        $wgp = $drawing->getElementsByTagNameNS(self::WPG_NS, 'wgp')->item(0);
        if ($wgp instanceof \DOMElement) {
            $isAnchorBehind = false;
            $posOffsetX = null;
            $posOffsetY = null;
            $anchor = $drawing->getElementsByTagNameNS(self::WP_NS, 'anchor')->item(0);
            if ($anchor instanceof \DOMElement) {
                $isAnchorBehind = $anchor->getAttribute('behindDoc') === '1';
                $posH = $anchor->getElementsByTagNameNS(self::WP_NS, 'positionH')->item(0);
                if ($posH instanceof \DOMElement) {
                    $offXNode = $posH->getElementsByTagNameNS(self::WP_NS, 'posOffset')->item(0);
                    if ($offXNode instanceof \DOMElement && is_numeric(trim($offXNode->textContent))) {
                        $posOffsetX = (int) trim($offXNode->textContent);
                    }
                }
                $posV = $anchor->getElementsByTagNameNS(self::WP_NS, 'positionV')->item(0);
                if ($posV instanceof \DOMElement) {
                    $offNode = $posV->getElementsByTagNameNS(self::WP_NS, 'posOffset')->item(0);
                    if ($offNode instanceof \DOMElement && is_numeric(trim($offNode->textContent))) {
                        $posOffsetY = (int) trim($offNode->textContent);
                    }
                }
            }

            $html = $this->renderDrawingGroup($wgp, $images, $variables, $isAnchorBehind, $paragraphStyles, $extX, $extY, $posOffsetX, $posOffsetY, $paraAlign);
            if ($html !== '') {
                $runs[] = ['type' => $isAnchorBehind ? 'overlay_html' : 'block_html', 'html' => $html];
            }

            return;
        }

        foreach ($drawing->getElementsByTagNameNS(self::A_NS, 'blip') as $blip) {
            if ($blip instanceof \DOMElement) {
                $rId = $blip->getAttributeNS(self::R_NS, 'embed') ?: $blip->getAttribute('r:embed');
                if ($rId !== '' && isset($images[$rId])) {
                    $runs[] = ['type' => 'image', 'src' => $images[$rId], 'cx' => $extX, 'cy' => $extY];
                }
            }
        }
    }

    /**
     * Render grup vektor Word (<wpg:wgp>) seperti Kop Surat (logo + garis hijau)
     * atau blok tanda tangan Ketua (kiri) & Sekretaris (kanan) sesuai koordinat relatifnya.
     */
    private function renderDrawingGroup(
        \DOMElement $wgp,
        array $images,
        array $variables,
        bool $isKopOverlay,
        array $paragraphStyles = [],
        int $extX = 0,
        int $extY = 0,
        ?int $posOffsetX = null,
        ?int $posOffsetY = null,
        string $paraAlign = 'left'
    ): string {
        $chOffX = 0;
        $chOffY = 0;
        $chExtX = 0;
        $chExtY = 0;

        foreach ($wgp->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->namespaceURI === self::WPG_NS && $child->localName === 'grpSpPr') {
                $xfrm = $child->getElementsByTagNameNS(self::A_NS, 'xfrm')->item(0);
                if ($xfrm instanceof \DOMElement) {
                    $extNode = $xfrm->getElementsByTagNameNS(self::A_NS, 'ext')->item(0);
                    if ($extNode instanceof \DOMElement && $extX <= 0) {
                        $extX = max(0, (int) $extNode->getAttribute('cx'));
                        $extY = max(0, (int) $extNode->getAttribute('cy'));
                    }
                    $chOff = $xfrm->getElementsByTagNameNS(self::A_NS, 'chOff')->item(0);
                    $chExt = $xfrm->getElementsByTagNameNS(self::A_NS, 'chExt')->item(0);
                    if ($chOff instanceof \DOMElement) {
                        $chOffX = (int) $chOff->getAttribute('x');
                        $chOffY = (int) $chOff->getAttribute('y');
                    }
                    if ($chExt instanceof \DOMElement) {
                        $chExtX = (int) $chExt->getAttribute('cx');
                        $chExtY = (int) $chExt->getAttribute('cy');
                    }
                }
            }
        }

        if ($chExtX <= 0 || $chExtY <= 0) {
            return '';
        }

        $itemsHtml = [];

        foreach ($wgp->childNodes as $child) {
            if (! $child instanceof \DOMElement) {
                continue;
            }

            if ($child->namespaceURI === self::PIC_NS && $child->localName === 'pic') {
                $box = $this->extractBoxCoords($child, self::PIC_NS, $chOffX, $chOffY, $chExtX, $chExtY);
                $blip = $child->getElementsByTagNameNS(self::A_NS, 'blip')->item(0);
                $rId = $blip instanceof \DOMElement
                    ? ($blip->getAttributeNS(self::R_NS, 'embed') ?: $blip->getAttribute('r:embed'))
                    : '';

                if ($box && $rId !== '' && isset($images[$rId])) {
                    $itemsHtml[] = '<img src="'.e($images[$rId]).'" alt="" style="position: absolute; left: '.$box['left'].'%; top: '.$box['top'].'%; width: '.$box['width'].'%; height: '.$box['height'].'%; object-fit: contain;" />';
                }
            } elseif ($child->namespaceURI === self::WPS_NS && $child->localName === 'wsp') {
                $box = $this->extractBoxCoords($child, self::WPS_NS, $chOffX, $chOffY, $chExtX, $chExtY);
                if (! $box) {
                    continue;
                }

                // Garis horizontal (tinggi 0, lebar > 20%)
                if ($box['cy'] === 0 && $box['width'] > 20) {
                    $lnColor = '166534';
                    $srgb = $child->getElementsByTagNameNS(self::A_NS, 'srgbClr')->item(0);
                    if ($srgb instanceof \DOMElement && $srgb->getAttribute('val') !== '') {
                        $lnColor = $srgb->getAttribute('val');
                    }
                    $itemsHtml[] = '<div style="position: absolute; left: '.$box['left'].'%; top: '.$box['top'].'%; width: '.$box['width'].'%; border-top: 2px solid #'.e($lnColor).';"></div>';
                    continue;
                }

                // Textbox di dalam grup (misal blok Ketua kiri & Sekretaris kanan)
                $txbxContent = $child->getElementsByTagNameNS(self::W_NS, 'txbxContent')->item(0);
                if ($txbxContent instanceof \DOMElement) {
                    $innerChunks = [];
                    foreach ($txbxContent->childNodes as $pNode) {
                        if ($pNode instanceof \DOMElement && $pNode->namespaceURI === self::W_NS && $pNode->localName === 'p') {
                            $innerChunks[] = $this->renderParagraph($pNode, $variables, $images, true, $paragraphStyles, 0, true);
                        }
                    }
                    $inner = implode('', $innerChunks);
                    if (trim(strip_tags($inner)) !== '') {
                        $itemsHtml[] = '<div style="position: absolute; left: '.$box['left'].'%; top: '.$box['top'].'%; min-width: '.$box['width'].'%; white-space: nowrap; font-size: 12px; line-height: 1.3;">'.$inner.'</div>';
                    }
                }
            }
        }

        if ($itemsHtml === []) {
            return '';
        }

        $contentWidthEmu = $this->pageContentWidthDxa * 635.0;
        $ratioW = $extX > 0 ? $extX : $chExtX;
        $ratioH = $extY > 0 ? $extY : $chExtY;

        if ($this->pdfMode) {
            $contentWidthPt = $this->pageContentWidthDxa / 20.0;
            $widthPt = $extX > 0 ? round($extX / 12700, 1) : round($contentWidthPt, 1);
            $heightPt = $extY > 0 ? round($extY / 12700, 1) : round(($ratioH / max(1, $ratioW)) * $widthPt, 1);

            if ($isKopOverlay) {
                $leftPt = $posOffsetX !== null ? round($posOffsetX / 12700, 1) : 0;
                $topPt = $posOffsetY !== null ? round($posOffsetY / 12700, 1) : -32;

                return '<div style="position: relative; width: 100%; height: 0; z-index: 0;">'
                    .'<div style="position: absolute; left: '.$leftPt.'pt; top: '.$topPt.'pt; width: '.$widthPt.'pt; height: '.$heightPt.'pt;">'
                    .implode('', $itemsHtml)
                    .'</div></div>';
            }

            // Sisipkan otomatis TTD Ketua (kiri), TTD Sekretaris (kanan), dan Cap Organisasi pada blok tanda tangan
            $joinedText = strip_tags(implode(' ', $itemsHtml));
            $hasSigBlock = stripos($joinedText, 'Ketua') !== false && stripos($joinedText, 'Sekretaris') !== false;
            $alreadyHasSigImg = str_contains(implode('', $itemsHtml), 'data-sig-asset="1"');
            if ($hasSigBlock && ! $alreadyHasSigImg) {
                if (! empty($this->pdfMediaAssets['ttd_ketua'])) {
                    $itemsHtml[] = '<img data-sig-asset="1" src="'.e($this->pdfMediaAssets['ttd_ketua']).'" alt="TTD Ketua" style="position: absolute; left: 2%; top: 16%; height: 48pt; width: auto; max-width: 30%; z-index: 2;" />';
                }
                if (! empty($this->pdfMediaAssets['ttd_sekretaris'])) {
                    $itemsHtml[] = '<img data-sig-asset="1" src="'.e($this->pdfMediaAssets['ttd_sekretaris']).'" alt="TTD Sekretaris" style="position: absolute; left: 66%; top: 16%; height: 48pt; width: auto; max-width: 30%; z-index: 2;" />';
                }
                if (! empty($this->pdfMediaAssets['cap_organisasi'])) {
                    $itemsHtml[] = '<img data-sig-asset="1" src="'.e($this->pdfMediaAssets['cap_organisasi']).'" alt="Cap Organisasi" style="position: absolute; left: 48%; top: 8%; height: 74pt; width: auto; opacity: 0.85; z-index: 3;" />';
                }
            }

            $marginCss = match ($paraAlign) {
                'center' => '8pt auto 14pt auto',
                'right'  => '8pt 0 14pt auto',
                default  => '8pt 0 14pt 0',
            };

            return '<div style="position: relative; width: '.$widthPt.'pt; height: '.$heightPt.'pt; margin: '.$marginCss.'; page-break-inside: avoid;">'
                .implode('', $itemsHtml)
                .'</div>';
        }

        if ($isKopOverlay) {
            $widthPct = $extX > 0 && $contentWidthEmu > 0
                ? min(110, max(10, round(($extX / $contentWidthEmu) * 100, 2)))
                : 100;
            $leftPct = ($posOffsetX !== null && $contentWidthEmu > 0)
                ? max(-8, min(20, round(($posOffsetX / $contentWidthEmu) * 100, 2)))
                : 0;
            $topPx = ($posOffsetY !== null && $contentWidthEmu > 0)
                ? (int) round(($posOffsetY / $contentWidthEmu) * 490)
                : -32;

            // Kop logo + garis hijau: pakai position: absolute di dalam wrapper height: 0
            // agar tidak pernah menarik atau menggeser paragraf teks di sekitarnya
            return '<div style="position: relative; width: 100%; height: 0; pointer-events: none; z-index: 0;">'
                .'<div style="position: absolute; left: '.$leftPct.'%; top: '.$topPx.'px; width: '.$widthPct.'%; aspect-ratio: '.$ratioW.' / '.$ratioH.';">'
                .implode('', $itemsHtml)
                .'</div></div>';
        }

        $widthPct = $extX > 0 && $contentWidthEmu > 0
            ? min(100, max(10, round(($extX / $contentWidthEmu) * 100, 2)))
            : 100;

        $marginCss = match ($paraAlign) {
            'center' => '8px auto 18px auto',
            'right'  => '8px 0 18px auto',
            default  => '8px 0 18px 0',
        };

        return '<div style="position: relative; width: '.$widthPct.'%; aspect-ratio: '.$ratioW.' / '.$ratioH.'; margin: '.$marginCss.'; padding-bottom: 16px;">'
            .implode('', $itemsHtml)
            .'</div>';
    }

    /** @return array{left: float, top: float, width: float, height: float, cx: int, cy: int}|null */
    private function extractBoxCoords(\DOMElement $el, string $spPrNs, int $chOffX, int $chOffY, int $chExtX, int $chExtY): ?array
    {
        $spPr = $el->getElementsByTagNameNS($spPrNs, 'spPr')->item(0);
        if (! $spPr instanceof \DOMElement) {
            return null;
        }
        $xfrm = $spPr->getElementsByTagNameNS(self::A_NS, 'xfrm')->item(0);
        if (! $xfrm instanceof \DOMElement) {
            return null;
        }
        $off = $xfrm->getElementsByTagNameNS(self::A_NS, 'off')->item(0);
        $ext = $xfrm->getElementsByTagNameNS(self::A_NS, 'ext')->item(0);
        if (! $off instanceof \DOMElement || ! $ext instanceof \DOMElement) {
            return null;
        }

        $x = (int) $off->getAttribute('x');
        $y = (int) $off->getAttribute('y');
        $cx = (int) $ext->getAttribute('cx');
        $cy = (int) $ext->getAttribute('cy');

        return [
            'left'   => round((($x - $chOffX) / $chExtX) * 100, 2),
            'top'    => round((($y - $chOffY) / $chExtY) * 100, 2),
            'width'  => round(($cx / $chExtX) * 100, 2),
            'height' => round(($cy / $chExtY) * 100, 2),
            'cx'     => $cx,
            'cy'     => $cy,
        ];
    }

    /** @return array{bold: bool, italic: bool, underline: bool, color: ?string, sz: ?int, szCs: ?int, font: ?string, fontCs: ?string, rtl: bool, vanish: bool} */
    private function extractRunStyle(\DOMElement $r, array $baseStyle): array
    {
        $style = $baseStyle;

        foreach ($r->childNodes as $child) {
            if (! $child instanceof \DOMElement || $child->namespaceURI !== self::W_NS || $child->localName !== 'rPr') {
                continue;
            }

            $style = $this->parseRPr($child, $style);
        }

        return $style;
    }

    private function parseRPr(\DOMElement $rPr, array $style): array
    {
        $bNode = $rPr->getElementsByTagNameNS(self::W_NS, 'b')->item(0);
        if ($bNode instanceof \DOMElement) {
            $bVal = $bNode->getAttributeNS(self::W_NS, 'val') ?: $bNode->getAttribute('w:val');
            $style['bold'] = $bVal !== '0' && $bVal !== 'false';
        }

        $iNode = $rPr->getElementsByTagNameNS(self::W_NS, 'i')->item(0);
        if ($iNode instanceof \DOMElement) {
            $iVal = $iNode->getAttributeNS(self::W_NS, 'val') ?: $iNode->getAttribute('w:val');
            $style['italic'] = $iVal !== '0' && $iVal !== 'false';
        }

        $uNode = $rPr->getElementsByTagNameNS(self::W_NS, 'u')->item(0);
        if ($uNode instanceof \DOMElement) {
            $uVal = $uNode->getAttributeNS(self::W_NS, 'val') ?: $uNode->getAttribute('w:val');
            $style['underline'] = $uVal !== 'none';
        }

        $colorNode = $rPr->getElementsByTagNameNS(self::W_NS, 'color')->item(0);
        if ($colorNode instanceof \DOMElement) {
            $hex = $colorNode->getAttributeNS(self::W_NS, 'val') ?: $colorNode->getAttribute('w:val');
            if (preg_match('/^[0-9A-Fa-f]{6}$/', $hex) && strtoupper($hex) !== '000000') {
                $style['color'] = '#'.$hex;
            }
        }

        $szNode = $rPr->getElementsByTagNameNS(self::W_NS, 'sz')->item(0);
        if ($szNode instanceof \DOMElement) {
            $szVal = (int) ($szNode->getAttributeNS(self::W_NS, 'val') ?: $szNode->getAttribute('w:val'));
            if ($szVal > 0) {
                $style['sz'] = $szVal;
            }
        }

        $szCsNode = $rPr->getElementsByTagNameNS(self::W_NS, 'szCs')->item(0);
        if ($szCsNode instanceof \DOMElement) {
            $szCsVal = (int) ($szCsNode->getAttributeNS(self::W_NS, 'val') ?: $szCsNode->getAttribute('w:val'));
            if ($szCsVal > 0) {
                $style['szCs'] = $szCsVal;
            }
        }

        $fontsNode = $rPr->getElementsByTagNameNS(self::W_NS, 'rFonts')->item(0);
        if ($fontsNode instanceof \DOMElement) {
            $ascii = trim(
                $fontsNode->getAttributeNS(self::W_NS, 'ascii')
                ?: $fontsNode->getAttribute('w:ascii')
                ?: $fontsNode->getAttributeNS(self::W_NS, 'hAnsi')
                ?: $fontsNode->getAttribute('w:hAnsi')
            );
            $cs = trim($fontsNode->getAttributeNS(self::W_NS, 'cs') ?: $fontsNode->getAttribute('w:cs'));
            if ($ascii !== '') {
                $style['font'] = $ascii;
            }
            if ($cs !== '') {
                $style['fontCs'] = $cs;
            }
        }

        $rtlNode = $rPr->getElementsByTagNameNS(self::W_NS, 'rtl')->item(0);
        if ($rtlNode instanceof \DOMElement) {
            $rtlVal = $rtlNode->getAttributeNS(self::W_NS, 'val') ?: $rtlNode->getAttribute('w:val');
            $style['rtl'] = $rtlVal !== '0' && $rtlVal !== 'false';
        }

        if ($rPr->getElementsByTagNameNS(self::W_NS, 'vanish')->length > 0) {
            $style['vanish'] = true;
        }

        return $style;
    }

    private function renderStyledTextWithPlaceholders(
        string $flatText,
        array $charRunIndex,
        array $runs,
        array $variables
    ): string {
        preg_match_all('/\{\{([^{}]*)\}\}/', $flatText, $matches, PREG_OFFSET_CAPTURE);

        $segments = [];
        $cursorBytes = 0;
        $cursorChars = 0;

        foreach ($matches[0] as $i => $fullMatch) {
            [$rawToken, $bytePos] = $fullMatch;
            $key = trim($matches[1][$i][0]);

            $beforeText = substr($flatText, $cursorBytes, $bytePos - $cursorBytes);
            $beforeChars = mb_strlen($beforeText, 'UTF-8');

            if ($beforeText !== '') {
                $segments[] = [
                    'text'   => $beforeText,
                    'start'  => $cursorChars,
                    'is_var' => false,
                ];
            }

            $tokenChars = mb_strlen($rawToken, 'UTF-8');
            $varStart = $cursorChars + $beforeChars;
            $replacement = array_key_exists($key, $variables) ? $variables[$key] : $rawToken;

            $segments[] = [
                'text'   => $replacement,
                'start'  => $varStart,
                'is_var' => true,
                'key'    => $key,
            ];

            $cursorBytes = $bytePos + strlen($rawToken);
            $cursorChars = $varStart + $tokenChars;
        }

        $tailText = substr($flatText, $cursorBytes);
        if ($tailText !== '') {
            $segments[] = [
                'text'   => $tailText,
                'start'  => $cursorChars,
                'is_var' => false,
            ];
        }

        $out = '';
        foreach ($segments as $seg) {
            if ($seg['is_var']) {
                $varKey = $seg['key'] ?? '';
                if ($this->pdfMode && in_array($varKey, ['ttd_ketua', 'ttd_sekretaris', 'cap_organisasi'], true)) {
                    $assetUri = $this->pdfMediaAssets[$varKey] ?? null;
                    if (! empty($assetUri)) {
                        $hPt = $varKey === 'cap_organisasi' ? 68 : 52;
                        $out .= '<img data-sig-asset="1" src="'.e($assetUri).'" alt="" style="height: '.$hPt.'pt; width: auto; vertical-align: middle;" />';
                    }
                    continue;
                }

                $runIdx = $charRunIndex[$seg['start']] ?? null;
                $style = $runIdx !== null ? $runs[$runIdx] : $this->defaultStyle();
                $out .= $this->wrapStyledSpan($seg['text'], $style);
                continue;
            }

            $len = mb_strlen($seg['text'], 'UTF-8');
            $buf = '';
            $currentStyle = null;
            for ($k = 0; $k < $len; $k++) {
                $ch = mb_substr($seg['text'], $k, 1, 'UTF-8');
                $runIdx = $charRunIndex[$seg['start'] + $k] ?? null;
                $style = $runIdx !== null ? $runs[$runIdx] : $this->defaultStyle();

                if ($currentStyle !== null && $this->stylesDiffer($currentStyle, $style)) {
                    $out .= $this->wrapStyledSpan($buf, $currentStyle);
                    $buf = '';
                }

                $currentStyle = $style;
                $buf .= $ch;
            }

            if ($buf !== '' && $currentStyle !== null) {
                $out .= $this->wrapStyledSpan($buf, $currentStyle);
            }
        }

        return $out;
    }

    private function defaultStyle(): array
    {
        return [
            'bold'      => false,
            'italic'    => false,
            'underline' => false,
            'color'     => null,
            'sz'        => null,
            'szCs'      => null,
            'font'      => null,
            'fontCs'    => null,
            'rtl'       => false,
            'vanish'    => false,
        ];
    }

    private function stylesDiffer(array $a, array $b): bool
    {
        return $a['bold'] !== $b['bold']
            || $a['italic'] !== $b['italic']
            || $a['underline'] !== $b['underline']
            || $a['color'] !== $b['color']
            || $a['sz'] !== $b['sz']
            || $a['szCs'] !== $b['szCs']
            || $a['fontCs'] !== $b['fontCs']
            || $a['rtl'] !== $b['rtl'];
    }

    private function wrapStyledSpan(string $text, array $style): string
    {
        if ($text === '') {
            return '';
        }

        $isArabic = preg_match('/\p{Arabic}/u', $text) === 1;
        $isRtl = ! empty($style['rtl']) || $isArabic;

        if ($this->pdfMode && $isArabic) {
            $text = ArabicPdfShaper::shape($text);
        }

        $escaped = nl2br(e($text), false);
        $escaped = str_replace('  ', '&nbsp;&nbsp;', $escaped);

        $styles = [];
        if (! empty($style['bold'])) {
            $styles[] = 'font-weight: 700';
        }
        if (! empty($style['italic'])) {
            $styles[] = 'font-style: italic';
        }
        if (! empty($style['underline'])) {
            $styles[] = 'text-decoration: underline';
        }
        if (! empty($style['color'])) {
            $styles[] = 'color: '.$style['color'];
        }

        $effectiveSz = $isRtl ? ($style['szCs'] ?? $style['sz']) : $style['sz'];
        if (! empty($effectiveSz)) {
            if ($this->pdfMode) {
                // DejaVu Sans (Arab di DomPDF) jauh lebih besar & lebar dari Calibri Word, jadi diskalakan 0.68x agar proporsional
                $scale = $isArabic ? 0.68 : 1.0;
                $pt = max(8, round(($effectiveSz / 2) * $scale, 1));
                $styles[] = 'font-size: '.$pt.'pt';
            } else {
                // Skala proporsional terhadap lebar area konten dengan margin kertas asli (~490px vs ~650px A4)
                $px = max(10, (int) round(($effectiveSz / 2) * 1.0));
                $styles[] = 'font-size: '.$px.'px';
            }
        }

        if ($isRtl && trim($text) !== '') {
            if ($this->pdfMode) {
                $styles[] = "font-family: 'DejaVu Sans', sans-serif";
            } else {
                $fontFamily = "'Segoe UI', 'Tahoma', 'Arial', sans-serif";
                if (! empty($style['fontCs']) && strcasecmp($style['fontCs'], 'Times New Roman') !== 0) {
                    $cleanFont = preg_replace('/[^A-Za-z0-9 _-]/', '', $style['fontCs']) ?: '';
                    if ($cleanFont !== '') {
                        $fontFamily = "'{$cleanFont}', {$fontFamily}";
                    }
                }
                $styles[] = 'font-family: '.$fontFamily;
            }
        }

        $dirAttr = (! $this->pdfMode && $isRtl && $isArabic) ? ' dir="rtl"' : '';
        if ($styles === [] && $dirAttr === '') {
            return $escaped;
        }

        $styleAttr = $styles !== [] ? ' style="'.implode('; ', $styles).';"' : '';

        return '<span'.$dirAttr.$styleAttr.'>'.$escaped.'</span>';
    }
}
