<?php

namespace Modules\SuratKeluar\Services;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\SharedCore\Models\OrganizationProfile;
use Modules\SharedCore\Models\SignatureImage;
use Modules\SuratKeluar\Models\OutgoingLetter;

/**
 * Generator berkas Word (.docx) surat keluar dengan mengisi placeholder langsung
 * di dalam XML template .docx asli tanpa mengubah layout, margin, font, maupun posisi.
 * Mendukung penyisipan gambar PNG TTD Ketua, TTD Sekretaris, dan Cap Organisasi secara native.
 */
class LetterDocxService
{
    private const W_NS   = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const R_NS   = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const A_NS   = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    private const WP_NS  = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';
    private const WPG_NS = 'http://schemas.microsoft.com/office/word/2010/wordprocessingGroup';
    private const PIC_NS = 'http://schemas.openxmlformats.org/drawingml/2006/picture';
    private const REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const CT_NS  = 'http://schemas.openxmlformats.org/package/2006/content-types';

    private int $nextDrawingId = 9001;

    public function __construct(
        private readonly LetterPreviewService $previewService,
    ) {}

    /**
     * Hasilkan berkas .docx terisi variabel (+ TTD & Cap bila tersedia) dari template asli surat
     * dan simpan ke storage lokal.
     */
    public function generateAndStore(OutgoingLetter $letter, bool $includeSignatures = true): string
    {
        if (! $letter->isApprovedOrFinal()) {
            throw new \DomainException('Dokumen hanya dapat diunduh untuk surat yang sudah disetujui.');
        }

        $letter->loadMissing(['letterType', 'letterTemplate', 'letterDestinationCode', 'createdBy', 'approvedBy']);

        $template = $letter->letterTemplate;
        if (! $template || ! $template->file_path || ! Storage::disk('local')->exists($template->file_path)) {
            throw new \DomainException('Template .docx tidak tersedia untuk surat ini.');
        }

        $variables = $this->resolveVariables($letter);
        $mediaPaths = $includeSignatures ? $this->resolveMediaFilePaths($letter) : [];
        $sourcePath = Storage::disk('local')->path($template->file_path);

        $storagePath = $this->storagePathFor($letter);
        $targetPath = Storage::disk('local')->path($storagePath);

        $this->buildFilledDocxFile($sourcePath, $variables, $targetPath, $mediaPaths);

        return $storagePath;
    }

    /**
     * Salin file .docx sumber ke targetPath, isi seluruh placeholder {{key}} di XML Word,
     * dan sisipkan gambar PNG TTD/Cap bila diberikan (kosong pada mode pratinjau draf / BR-09).
     *
     * @param  array<string, string>   $variables
     * @param  array<string, ?string>  $mediaPaths  peta key (ttd_ketua|ttd_sekretaris|cap_organisasi) => absolute file path
     */
    public function buildFilledDocxFile(
        string $sourcePath,
        array $variables,
        string $targetPath,
        array $mediaPaths = []
    ): void {
        @mkdir(dirname($targetPath), 0777, true);

        if (! @copy($sourcePath, $targetPath)) {
            throw new \RuntimeException('Gagal menyalin file template .docx.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($targetPath) !== true) {
            throw new \RuntimeException('Gagal membuka file template .docx.');
        }

        $this->nextDrawingId = 9001;
        $embeddedMedia = $this->registerEmbeddedImages($zip, $mediaPaths);

        $xmlTargets = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', $name)) {
                $xmlTargets[] = $name;
            }
        }

        foreach ($xmlTargets as $entryName) {
            $xml = $zip->getFromName($entryName);
            if (! is_string($xml) || $xml === '') {
                continue;
            }

            $isMainDoc = $entryName === 'word/document.xml';
            if (! str_contains($xml, '{{') && (! $isMainDoc || $embeddedMedia === [])) {
                continue;
            }

            $updatedXml = $this->processDocumentXml(
                $xml,
                $variables,
                $isMainDoc ? $embeddedMedia : []
            );

            if ($updatedXml !== null) {
                $zip->addFromString($entryName, $updatedXml);
            }
        }

        $zip->close();
    }

    public function downloadFilename(OutgoingLetter $letter): string
    {
        $slug = Str::slug($letter->letter_number ?: 'surat-'.$letter->id);

        return 'surat-keluar-'.$slug.'.docx';
    }

    /**
     * Kumpulkan path absolut file gambar TTD Ketua, TTD Sekretaris, dan Cap Organisasi.
     *
     * @return array<string, ?string>
     */
    public function resolveMediaFilePaths(OutgoingLetter $letter): array
    {
        $ketuaUser = $letter->approvedBy
            ?? User::whereHas('roles', fn ($q) => $q->where('slug', 'ketua'))->first();
        $sekretarisUser = $letter->createdBy;
        $orgProfile = OrganizationProfile::current();

        return [
            'ttd_ketua'      => $this->resolveSignaturePath($ketuaUser),
            'ttd_sekretaris' => $this->resolveSignaturePath($sekretarisUser),
            'cap_organisasi' => ($orgProfile && $orgProfile->existsStampInStorage())
                ? Storage::disk('local')->path($orgProfile->stamp_path)
                : null,
        ];
    }

    private function resolveSignaturePath(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $sig = SignatureImage::query()
            ->where('user_id', $user->id)
            ->active()
            ->latest('uploaded_at')
            ->first();

        return ($sig && $sig->existsInStorage()) ? $sig->absolutePath() : null;
    }

    private function storagePathFor(OutgoingLetter $letter): string
    {
        $slug = Str::slug($letter->letter_number ?: 'surat-'.$letter->id);

        return 'outgoing-letters/docx/'.$letter->id.'-'.$slug.'.docx';
    }

    /** @return array<string, string> */
    private function resolveVariables(OutgoingLetter $letter): array
    {
        $payload = [
            'letter_type_id'             => $letter->letter_type_id,
            'letter_template_id'         => $letter->letter_template_id,
            'letter_destination_code_id' => $letter->letter_destination_code_id,
            'letter_date'                => $letter->letter_date?->toDateString(),
            'subject'                    => $letter->subject,
            'recipient_name'             => $letter->recipient_name,
            'attachment'                 => $letter->attachment,
            'body'                       => $letter->body,
            'variables_data'             => $letter->variables_data ?? [],
        ];

        $variables = $this->previewService->resolveVariables($payload, $letter->createdBy, $letter);

        $ketuaUser = $letter->approvedBy
            ?? User::whereHas('roles', fn ($q) => $q->where('slug', 'ketua'))->first();
        if ($ketuaUser) {
            $variables['nama_ketua'] = $ketuaUser->name;
            $variables['npa_ketua'] = $ketuaUser->npa ?: ($variables['npa_ketua'] ?? '-');
        }

        $sekretarisUser = $letter->createdBy;
        if ($sekretarisUser) {
            $variables['nama_sekretaris'] = $sekretarisUser->name;
            $variables['npa_sekretaris'] = $sekretarisUser->npa ?: ($variables['npa_sekretaris'] ?? '-');
        }

        return $variables;
    }

    /**
     * Daftarkan gambar PNG/JPG TTD & Cap ke word/media/, word/_rels/document.xml.rels,
     * dan [Content_Types].xml agar terbaca valid oleh Word maupun LibreOffice.
     *
     * @param  array<string, ?string>  $mediaPaths
     * @return array<string, array{rId: string, cx: int, cy: int, name: string}>
     */
    private function registerEmbeddedImages(\ZipArchive $zip, array $mediaPaths): array
    {
        $valid = [];
        foreach (['ttd_ketua', 'ttd_sekretaris', 'cap_organisasi'] as $key) {
            $path = $mediaPaths[$key] ?? null;
            if (! is_string($path) || $path === '' || ! is_file($path) || ! is_readable($path)) {
                continue;
            }
            $binary = @file_get_contents($path);
            if (! is_string($binary) || $binary === '') {
                continue;
            }
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true)) {
                $ext = 'png';
            }

            $targetHeightEmu = $key === 'cap_organisasi' ? 920000 : 620000;
            $cx = $key === 'cap_organisasi' ? 920000 : 1240000;
            $cy = $targetHeightEmu;

            $size = @getimagesize($path);
            if (is_array($size) && ! empty($size[0]) && ! empty($size[1])) {
                $ratio = $size[0] / $size[1];
                $cx = (int) round($targetHeightEmu * max(0.4, min(3.2, $ratio)));
            }

            $valid[$key] = [
                'binary' => $binary,
                'ext'    => $ext,
                'cx'     => $cx,
                'cy'     => $cy,
            ];
        }

        if ($valid === []) {
            return [];
        }

        $relsPath = 'word/_rels/document.xml.rels';
        $relsXml = $zip->getFromName($relsPath);
        $relsDom = new \DOMDocument();
        $relsDom->preserveWhiteSpace = true;
        $relsDom->formatOutput = false;

        if (! is_string($relsXml) || $relsXml === '' || ! @$relsDom->loadXML($relsXml)) {
            $relsDom->loadXML('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="'.self::REL_NS.'"/>');
        }

        $relsRoot = $relsDom->documentElement;
        $existingIds = [];
        foreach ($relsDom->getElementsByTagName('Relationship') as $rel) {
            $existingIds[$rel->getAttribute('Id')] = true;
        }

        $extensionsAdded = [];
        $registered = [];
        $counter = 1;

        foreach ($valid as $key => $info) {
            $mediaFile = 'embedded_'.$key.'.'.$info['ext'];
            $zip->addFromString('word/media/'.$mediaFile, $info['binary']);
            $extensionsAdded[$info['ext']] = true;

            do {
                $rId = 'rIdEmbSig'.$counter++;
            } while (isset($existingIds[$rId]));
            $existingIds[$rId] = true;

            $relEl = $relsDom->createElementNS(self::REL_NS, 'Relationship');
            $relEl->setAttribute('Id', $rId);
            $relEl->setAttribute('Type', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image');
            $relEl->setAttribute('Target', 'media/'.$mediaFile);
            $relsRoot?->appendChild($relEl);

            $registered[$key] = [
                'rId'  => $rId,
                'cx'   => $info['cx'],
                'cy'   => $info['cy'],
                'name' => $mediaFile,
            ];
        }

        $updatedRels = $relsDom->saveXML();
        if (is_string($updatedRels)) {
            $zip->addFromString($relsPath, $updatedRels);
        }

        $this->ensureImageContentTypes($zip, array_keys($extensionsAdded));

        return $registered;
    }

    /** @param array<int, string> $extensions */
    private function ensureImageContentTypes(\ZipArchive $zip, array $extensions): void
    {
        $ctXml = $zip->getFromName('[Content_Types].xml');
        if (! is_string($ctXml) || $ctXml === '') {
            return;
        }

        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        if (! @$dom->loadXML($ctXml) || ! $dom->documentElement) {
            return;
        }

        $existing = [];
        foreach ($dom->getElementsByTagName('Default') as $def) {
            $existing[strtolower($def->getAttribute('Extension'))] = true;
        }

        $changed = false;
        foreach ($extensions as $ext) {
            $ext = strtolower($ext);
            if (isset($existing[$ext])) {
                continue;
            }
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'gif'         => 'image/gif',
                default       => 'image/png',
            };
            $el = $dom->createElementNS(self::CT_NS, 'Default');
            $el->setAttribute('Extension', $ext);
            $el->setAttribute('ContentType', $mime);
            $dom->documentElement->appendChild($el);
            $changed = true;
        }

        if ($changed) {
            $saved = $dom->saveXML();
            if (is_string($saved)) {
                $zip->addFromString('[Content_Types].xml', $saved);
            }
        }
    }

    /**
     * Ganti placeholder {{key}} dan sisipkan gambar TTD/Cap (baik lewat tag eksplisit maupun
     * overlay otomatis pada blok tanda tangan Ketua & Sekretaris).
     *
     * @param  array<string, string>                                            $variables
     * @param  array<string, array{rId: string, cx: int, cy: int, name: string}>  $embeddedMedia
     */
    private function processDocumentXml(string $xml, array $variables, array $embeddedMedia): ?string
    {
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (! @$dom->loadXML($xml)) {
            return null;
        }

        $placedMediaKeys = [];

        foreach ($dom->getElementsByTagNameNS(self::W_NS, 'p') as $p) {
            if (! $p instanceof \DOMElement) {
                continue;
            }

            $this->replacePlaceholdersInParagraph($dom, $p, $variables, $embeddedMedia, $placedMediaKeys);
        }

        // Bila TTD/Cap belum terpasang lewat tag eksplisit {{ttd_...}}, sisipkan otomatis di blok tanda tangan
        if ($embeddedMedia !== [] && count($placedMediaKeys) < count($embeddedMedia)) {
            $this->injectSignaturesIntoSignatureBlock($dom, $embeddedMedia, $placedMediaKeys);
        }

        // Jaga agar maksimal 2 paragraf penutup (misal kalimat penutup + doa Arab) selalu ikut
        // pindah bersama blok tanda tangan ke halaman berikutnya di Word maupun LibreOffice PDF
        $this->keepClosingWithSignatureInDocx($dom);

        $result = $dom->saveXML();

        return is_string($result) ? $result : null;
    }

    /**
     * @param  array<string, string>                                            $variables
     * @param  array<string, array{rId: string, cx: int, cy: int, name: string}>  $embeddedMedia
     * @param  array<string, bool>                                              $placedMediaKeys
     */
    private function replacePlaceholdersInParagraph(
        \DOMDocument $dom,
        \DOMElement $p,
        array $variables,
        array $embeddedMedia,
        array &$placedMediaKeys
    ): void {
        $tNodes = [];
        foreach ($p->getElementsByTagNameNS(self::W_NS, 't') as $t) {
            if (! $t instanceof \DOMElement) {
                continue;
            }
            // Abaikan <w:t> milik paragraf bersarang di dalam textbox (akan diproses di iterasi <w:p> miliknya sendiri)
            $belongsToSelf = true;
            $ancestor = $t->parentNode;
            while ($ancestor !== null && $ancestor !== $p) {
                if ($ancestor instanceof \DOMElement && $ancestor->namespaceURI === self::W_NS && $ancestor->localName === 'p') {
                    $belongsToSelf = false;
                    break;
                }
                $ancestor = $ancestor->parentNode;
            }
            if ($belongsToSelf) {
                $tNodes[] = $t;
            }
        }

        if ($tNodes === []) {
            return;
        }

        $flat = '';
        $ranges = [];
        $charOffset = 0;

        foreach ($tNodes as $idx => $t) {
            $text = $t->textContent;
            $len = mb_strlen($text, 'UTF-8');
            $flat .= $text;
            $ranges[$idx] = ['start' => $charOffset, 'end' => $charOffset + $len, 'text' => $text];
            $charOffset += $len;
        }

        if (! str_contains($flat, '{{')) {
            return;
        }

        if (! preg_match_all('/\{\{([^{}]*)\}\}/u', $flat, $matches, PREG_OFFSET_CAPTURE)) {
            return;
        }

        $inlineDrawingsToInsert = [];

        // Proses dari belakang ke depan agar offset karakter node sebelumnya tidak bergeser
        for ($m = count($matches[0]) - 1; $m >= 0; $m--) {
            $rawToken = $matches[0][$m][0];
            $byteStart = $matches[0][$m][1];
            $key = trim($matches[1][$m][0]);

            $isMediaTag = isset($embeddedMedia[$key]);
            if (! $isMediaTag && ! array_key_exists($key, $variables)) {
                continue;
            }

            $replacement = $isMediaTag
                ? ''
                : str_replace(["\r\n", "\r"], "\n", (string) $variables[$key]);

            $matchCharStart = mb_strlen(substr($flat, 0, $byteStart), 'UTF-8');
            $matchCharEnd = $matchCharStart + mb_strlen($rawToken, 'UTF-8');

            $firstTouched = true;
            foreach ($ranges as $idx => &$range) {
                if ($range['end'] <= $matchCharStart || $range['start'] >= $matchCharEnd) {
                    continue;
                }

                $localStart = max(0, $matchCharStart - $range['start']);
                $localEnd = min(mb_strlen($range['text'], 'UTF-8'), $matchCharEnd - $range['start']);

                $before = mb_substr($range['text'], 0, $localStart, 'UTF-8');
                $after = mb_substr($range['text'], $localEnd, null, 'UTF-8');

                $range['text'] = $firstTouched
                    ? $before.$replacement.$after
                    : $before.$after;

                if ($firstTouched && $isMediaTag) {
                    $inlineDrawingsToInsert[] = ['tIdx' => $idx, 'media' => $embeddedMedia[$key]];
                    $placedMediaKeys[$key] = true;
                }

                $firstTouched = false;
            }
            unset($range);
        }

        foreach ($ranges as $idx => $range) {
            $tNode = $tNodes[$idx];
            $newText = $range['text'];

            if ($tNode->textContent === $newText) {
                continue;
            }

            if (! str_contains($newText, "\n")) {
                $tNode->textContent = $newText;
                if (str_starts_with($newText, ' ') || str_ends_with($newText, ' ')) {
                    $tNode->setAttribute('xml:space', 'preserve');
                }
                continue;
            }

            // Ubah baris baru (\n) menjadi elemen <w:br/> asli Word agar enter tampil rapi
            $lines = explode("\n", $newText);
            $parentRun = $tNode->parentNode;
            $tNode->textContent = $lines[0];
            if (str_starts_with($lines[0], ' ') || str_ends_with($lines[0], ' ')) {
                $tNode->setAttribute('xml:space', 'preserve');
            }

            if ($parentRun instanceof \DOMElement) {
                $insertBefore = $tNode->nextSibling;
                for ($li = 1; $li < count($lines); $li++) {
                    $br = $dom->createElementNS(self::W_NS, 'w:br');
                    $nextT = $dom->createElementNS(self::W_NS, 'w:t');
                    $nextT->textContent = $lines[$li];
                    if (str_starts_with($lines[$li], ' ') || str_ends_with($lines[$li], ' ')) {
                        $nextT->setAttribute('xml:space', 'preserve');
                    }
                    $parentRun->insertBefore($br, $insertBefore);
                    $parentRun->insertBefore($nextT, $insertBefore);
                }
            }
        }

        foreach ($inlineDrawingsToInsert as $item) {
            $parentRun = $tNodes[$item['tIdx']]->parentNode;
            if ($parentRun instanceof \DOMElement) {
                $drawing = $this->createInlineDrawingElement($dom, $item['media']);
                $parentRun->appendChild($drawing);
            }
        }

        $this->applyColonHangingIndentIfNeeded($dom, $p, $ranges);
    }

    /**
     * Tambahkan hanging indent OOXML (<w:ind w:left="+140" w:hanging="140"/>) pada paragraf
     * di dalam sel tabel yang diawali ": " (misal ": {{perihal}}") agar baris ke-2 lurus
     * di bawah kata pertama setelah titik dua, bukan di bawah ":".
     *
     * @param  array<int, array{start: int, end: int, text: string}>  $ranges
     */
    private function applyColonHangingIndentIfNeeded(\DOMDocument $dom, \DOMElement $p, array $ranges): void
    {
        $parent = $p->parentNode;
        if (! $parent instanceof \DOMElement || $parent->namespaceURI !== self::W_NS || $parent->localName !== 'tc') {
            return;
        }

        $finalText = '';
        foreach ($ranges as $r) {
            $finalText .= $r['text'];
        }

        if (preg_match('/^:\s+\S/u', ltrim($finalText)) !== 1) {
            return;
        }

        $pPr = null;
        foreach ($p->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->namespaceURI === self::W_NS && $child->localName === 'pPr') {
                $pPr = $child;
                break;
            }
        }

        if (! $pPr instanceof \DOMElement) {
            $pPr = $dom->createElementNS(self::W_NS, 'w:pPr');
            $p->insertBefore($pPr, $p->firstChild);
        }

        $ind = $pPr->getElementsByTagNameNS(self::W_NS, 'ind')->item(0);
        if ($ind instanceof \DOMElement) {
            $hasHanging = $ind->hasAttributeNS(self::W_NS, 'hanging') || $ind->hasAttribute('w:hanging');
            $hasFirstLine = $ind->hasAttributeNS(self::W_NS, 'firstLine') || $ind->hasAttribute('w:firstLine');
            if ($hasHanging || $hasFirstLine) {
                return;
            }
            $baseLeft = max(0, (int) ($ind->getAttributeNS(self::W_NS, 'left') ?: $ind->getAttribute('w:left')));
            $ind->setAttributeNS(self::W_NS, 'w:left', (string) ($baseLeft + 140));
            $ind->setAttributeNS(self::W_NS, 'w:hanging', '140');

            return;
        }

        $ind = $dom->createElementNS(self::W_NS, 'w:ind');
        $ind->setAttributeNS(self::W_NS, 'w:left', '140');
        $ind->setAttributeNS(self::W_NS, 'w:hanging', '140');
        $pPr->appendChild($ind);
    }

    /**
     * Tambahkan <w:keepNext/> dan <w:keepLines/> pada maksimal 2 paragraf penutup sebelum
     * blok tanda tangan (Ketua & Sekretaris) agar di Word (.docx) maupun LibreOffice (.pdf)
     * blok tanda tangan tidak pernah turun sendirian ke halaman baru tanpa kalimat penutup.
     */
    private function keepClosingWithSignatureInDocx(\DOMDocument $dom): void
    {
        $body = $dom->getElementsByTagNameNS(self::W_NS, 'body')->item(0);
        if (! $body instanceof \DOMElement) {
            return;
        }

        $blocks = [];
        foreach ($body->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->namespaceURI === self::W_NS && in_array($child->localName, ['p', 'tbl'], true)) {
                $blocks[] = $child;
            }
        }

        $sigIdx = null;
        for ($i = count($blocks) - 1; $i >= 0; $i--) {
            $text = $this->extractElementText($blocks[$i]);
            if (stripos($text, 'Ketua') !== false && stripos($text, 'Sekretaris') !== false) {
                $sigIdx = $i;
                break;
            }
        }

        if ($sigIdx === null || $sigIdx === 0) {
            return;
        }

        $startIdx = $sigIdx;
        $nonEmptyCount = 0;

        for ($j = $sigIdx - 1; $j >= 0 && $nonEmptyCount < 2; $j--) {
            $el = $blocks[$j];
            if ($el->localName !== 'p') {
                break;
            }
            if ($el->getElementsByTagNameNS(self::W_NS, 'drawing')->length > 0
                || $el->getElementsByTagNameNS(self::W_NS, 'pict')->length > 0) {
                break;
            }

            $startIdx = $j;
            if (trim($this->extractElementText($el)) !== '') {
                $nonEmptyCount++;
            }
        }

        for ($k = $startIdx; $k < $sigIdx; $k++) {
            $this->ensureParagraphKeepProps($dom, $blocks[$k], true);
        }
    }

    private function extractElementText(\DOMElement $el): string
    {
        $buf = '';
        foreach ($el->getElementsByTagNameNS(self::W_NS, 't') as $t) {
            $buf .= $t->textContent;
        }

        return $buf;
    }

    private function ensureParagraphKeepProps(\DOMDocument $dom, \DOMElement $p, bool $keepNext): void
    {
        $pPr = null;
        foreach ($p->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->namespaceURI === self::W_NS && $child->localName === 'pPr') {
                $pPr = $child;
                break;
            }
        }

        if (! $pPr instanceof \DOMElement) {
            $pPr = $dom->createElementNS(self::W_NS, 'w:pPr');
            $p->insertBefore($pPr, $p->firstChild);
        }

        // Sesuai skema OOXML CT_PPr, <w:keepNext/> & <w:keepLines/> harus berada tepat setelah <w:pStyle/>
        $insertBefore = $pPr->firstChild;
        foreach ($pPr->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->namespaceURI === self::W_NS && $child->localName === 'pStyle') {
                $insertBefore = $child->nextSibling;
                break;
            }
        }

        if ($keepNext && $pPr->getElementsByTagNameNS(self::W_NS, 'keepNext')->length === 0) {
            $pPr->insertBefore($dom->createElementNS(self::W_NS, 'w:keepNext'), $insertBefore);
        }

        if ($pPr->getElementsByTagNameNS(self::W_NS, 'keepLines')->length === 0) {
            $pPr->insertBefore($dom->createElementNS(self::W_NS, 'w:keepLines'), $insertBefore);
        }
    }

    /**
     * Sisipkan PNG TTD Ketua (kiri), TTD Sekretaris (kanan), dan Cap Organisasi (tengah)
     * ke dalam grup vektor tanda tangan (<wpg:wgp>) atau paragraf Ketua/Sekretaris bila template
     * tidak menyertakan tag {{ttd_ketua}} / {{ttd_sekretaris}} / {{cap_organisasi}} secara eksplisit.
     *
     * @param  array<string, array{rId: string, cx: int, cy: int, name: string}>  $embeddedMedia
     * @param  array<string, bool>                                              $placedMediaKeys
     */
    private function injectSignaturesIntoSignatureBlock(\DOMDocument $dom, array $embeddedMedia, array &$placedMediaKeys): void
    {
        foreach ($dom->getElementsByTagNameNS(self::WPG_NS, 'wgp') as $wgp) {
            if (! $wgp instanceof \DOMElement) {
                continue;
            }

            $text = '';
            foreach ($wgp->getElementsByTagNameNS(self::W_NS, 't') as $t) {
                $text .= ' '.$t->textContent;
            }

            if (stripos($text, 'Ketua') === false || stripos($text, 'Sekretaris') === false) {
                continue;
            }

            $chOffX = 0;
            $chOffY = 0;
            $chExtX = 0;
            $chExtY = 0;
            foreach ($wgp->childNodes as $child) {
                if ($child instanceof \DOMElement && $child->namespaceURI === self::WPG_NS && $child->localName === 'grpSpPr') {
                    $xfrm = $child->getElementsByTagNameNS(self::A_NS, 'xfrm')->item(0);
                    if ($xfrm instanceof \DOMElement) {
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
                continue;
            }

            $slots = [
                'ttd_ketua'      => ['leftFrac' => 0.03, 'topFrac' => 0.16, 'hFrac' => 0.50, 'maxWFrac' => 0.30],
                'ttd_sekretaris' => ['leftFrac' => 0.67, 'topFrac' => 0.16, 'hFrac' => 0.50, 'maxWFrac' => 0.30],
                'cap_organisasi' => ['leftFrac' => 0.44, 'topFrac' => 0.08, 'hFrac' => 0.72, 'maxWFrac' => 0.28],
            ];

            foreach ($slots as $key => $slot) {
                if (isset($placedMediaKeys[$key]) || ! isset($embeddedMedia[$key])) {
                    continue;
                }

                $media = $embeddedMedia[$key];
                $aspect = $media['cy'] > 0 ? ($media['cx'] / $media['cy']) : 1.5;
                $boxCy = (int) round($chExtY * $slot['hFrac']);
                $boxCx = (int) round($boxCy * $aspect);
                $maxCx = (int) round($chExtX * $slot['maxWFrac']);
                if ($boxCx > $maxCx && $maxCx > 0) {
                    $boxCx = $maxCx;
                    $boxCy = (int) round($boxCx / max(0.4, $aspect));
                }

                $x = $chOffX + (int) round($chExtX * $slot['leftFrac']);
                $y = $chOffY + (int) round($chExtY * $slot['topFrac']);

                $pic = $this->createGroupPicElement($dom, $media, $x, $y, $boxCx, $boxCy);
                $wgp->appendChild($pic);
                $placedMediaKeys[$key] = true;
            }

            return;
        }

        // Fallback untuk blok tanda tangan berbentuk tabel 2 kolom (Ketua kiri, Sekretaris kanan)
        foreach ($dom->getElementsByTagNameNS(self::W_NS, 'tbl') as $tbl) {
            if (! $tbl instanceof \DOMElement) {
                continue;
            }
            $tblText = $this->extractElementText($tbl);
            if (stripos($tblText, 'Ketua') === false || stripos($tblText, 'Sekretaris') === false) {
                continue;
            }

            foreach ($tbl->getElementsByTagNameNS(self::W_NS, 'tc') as $tc) {
                if (! $tc instanceof \DOMElement) {
                    continue;
                }
                $tcText = $this->extractElementText($tc);
                $targetKey = null;
                if (stripos($tcText, 'Ketua') !== false && ! isset($placedMediaKeys['ttd_ketua']) && isset($embeddedMedia['ttd_ketua'])) {
                    $targetKey = 'ttd_ketua';
                } elseif (stripos($tcText, 'Sekretaris') !== false && ! isset($placedMediaKeys['ttd_sekretaris']) && isset($embeddedMedia['ttd_sekretaris'])) {
                    $targetKey = 'ttd_sekretaris';
                }

                if ($targetKey === null) {
                    continue;
                }

                // Sisipkan drawing inline tepat setelah paragraf pertama ("Ketua," / "Sekretaris,")
                $firstP = $tc->getElementsByTagNameNS(self::W_NS, 'p')->item(0);
                if ($firstP instanceof \DOMElement) {
                    $sigP = $dom->createElementNS(self::W_NS, 'w:p');
                    $pPr = $dom->createElementNS(self::W_NS, 'w:pPr');
                    $jc = $dom->createElementNS(self::W_NS, 'w:jc');
                    $jc->setAttributeNS(self::W_NS, 'w:val', 'center');
                    $pPr->appendChild($jc);
                    $sigP->appendChild($pPr);

                    $run = $dom->createElementNS(self::W_NS, 'w:r');
                    $run->appendChild($this->createInlineDrawingElement($dom, $embeddedMedia[$targetKey]));
                    $sigP->appendChild($run);

                    $tc->insertBefore($sigP, $firstP->nextSibling);
                    $placedMediaKeys[$targetKey] = true;
                }
            }

            return;
        }
    }

    /** @param array{rId: string, cx: int, cy: int, name: string} $media */
    private function createInlineDrawingElement(\DOMDocument $dom, array $media): \DOMElement
    {
        $id = $this->nextDrawingId++;
        $drawing = $dom->createElementNS(self::W_NS, 'w:drawing');
        $inline = $dom->createElementNS(self::WP_NS, 'wp:inline');
        $inline->setAttribute('distT', '0');
        $inline->setAttribute('distB', '0');
        $inline->setAttribute('distL', '0');
        $inline->setAttribute('distR', '0');

        $extent = $dom->createElementNS(self::WP_NS, 'wp:extent');
        $extent->setAttribute('cx', (string) $media['cx']);
        $extent->setAttribute('cy', (string) $media['cy']);
        $inline->appendChild($extent);

        $docPr = $dom->createElementNS(self::WP_NS, 'wp:docPr');
        $docPr->setAttribute('id', (string) $id);
        $docPr->setAttribute('name', $media['name']);
        $inline->appendChild($docPr);

        $graphic = $dom->createElementNS(self::A_NS, 'a:graphic');
        $graphicData = $dom->createElementNS(self::A_NS, 'a:graphicData');
        $graphicData->setAttribute('uri', self::PIC_NS);
        $graphicData->appendChild($this->createGroupPicElement($dom, $media, 0, 0, $media['cx'], $media['cy']));
        $graphic->appendChild($graphicData);
        $inline->appendChild($graphic);
        $drawing->appendChild($inline);

        return $drawing;
    }

    /** @param array{rId: string, cx: int, cy: int, name: string} $media */
    private function createGroupPicElement(\DOMDocument $dom, array $media, int $x, int $y, int $cx, int $cy): \DOMElement
    {
        $id = $this->nextDrawingId++;
        $pic = $dom->createElementNS(self::PIC_NS, 'pic:pic');

        $nvPicPr = $dom->createElementNS(self::PIC_NS, 'pic:nvPicPr');
        $cNvPr = $dom->createElementNS(self::PIC_NS, 'pic:cNvPr');
        $cNvPr->setAttribute('id', (string) $id);
        $cNvPr->setAttribute('name', $media['name']);
        $nvPicPr->appendChild($cNvPr);
        $nvPicPr->appendChild($dom->createElementNS(self::PIC_NS, 'pic:cNvPicPr'));
        $pic->appendChild($nvPicPr);

        $blipFill = $dom->createElementNS(self::PIC_NS, 'pic:blipFill');
        $blip = $dom->createElementNS(self::A_NS, 'a:blip');
        $blip->setAttributeNS(self::R_NS, 'r:embed', $media['rId']);
        $blipFill->appendChild($blip);
        $stretch = $dom->createElementNS(self::A_NS, 'a:stretch');
        $stretch->appendChild($dom->createElementNS(self::A_NS, 'a:fillRect'));
        $blipFill->appendChild($stretch);
        $pic->appendChild($blipFill);

        $spPr = $dom->createElementNS(self::PIC_NS, 'pic:spPr');
        $xfrm = $dom->createElementNS(self::A_NS, 'a:xfrm');
        $off = $dom->createElementNS(self::A_NS, 'a:off');
        $off->setAttribute('x', (string) $x);
        $off->setAttribute('y', (string) $y);
        $ext = $dom->createElementNS(self::A_NS, 'a:ext');
        $ext->setAttribute('cx', (string) $cx);
        $ext->setAttribute('cy', (string) $cy);
        $xfrm->appendChild($off);
        $xfrm->appendChild($ext);
        $spPr->appendChild($xfrm);

        $prstGeom = $dom->createElementNS(self::A_NS, 'a:prstGeom');
        $prstGeom->setAttribute('prst', 'rect');
        $prstGeom->appendChild($dom->createElementNS(self::A_NS, 'a:avLst'));
        $spPr->appendChild($prstGeom);
        $pic->appendChild($spPr);

        return $pic;
    }
}
