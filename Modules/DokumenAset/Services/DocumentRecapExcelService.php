<?php

namespace Modules\DokumenAset\Services;

use Modules\SharedCore\Models\OrganizationProfile;
use RuntimeException;
use ZipArchive;

class DocumentRecapExcelService
{
    private const S_TITLE  = 1;
    private const S_META   = 2;
    private const S_HEADER = 3;
    private const S_TEXT   = 4;
    private const S_CENTER = 5;

    private const HEADERS = ['No', 'Judul', 'Tipe', 'Kategori', 'Tanggal Diunggah', 'Akses', 'Status'];
    private const WIDTHS  = [6, 48, 20, 22, 18, 12, 14];

    /**
     * @param  array{documents: iterable, filterLabels: array<string,string>, generatedAt: \Carbon\CarbonInterface}  $data
     * @return array{filename: string, content: string}
     */
    public function build(array $data): array {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk ekspor Excel (.xlsx).');
        }

        $orgName = strtoupper(trim((string) (OrganizationProfile::first()?->name ?? 'PD PEMUDA PERSIS KABUPATEN BANDUNG')));

        $tmpFile = tempnam(sys_get_temp_dir(), 'rekap_dok_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuka arsip XLSX.');
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($data, $orgName));
            $zip->close();

            $binary = file_get_contents($tmpFile);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil berkas Excel.');
            }

            return [
                'filename' => 'rekap-dokumen-' . $data['generatedAt']->format('Ymd-His') . '.xlsx',
                'content'  => $binary,
            ];
        } finally {
            @unlink($tmpFile);
        }
    }

    private function sheetXml(array $data, string $orgName): string{
        $colCount = count(self::HEADERS);
        $last     = $this->colLetter($colCount);

        $filterSummary = empty($data['filterLabels'])
            ? 'Semua data'
            : collect($data['filterLabels'])->map(fn ($v, $k) => "{$k}: {$v}")->implode(' | ');
        $meta = "Filter: {$filterSummary}   |   Diekspor: " . $data['generatedAt']->format('d/m/Y H:i') . ' WIB';

        $merges = ["A1:{$last}1", "A2:{$last}2", "A3:{$last}3"];
        $rows   = [];

        $rows[] = $this->singleCellRow(1, 'REKAPITULASI DOKUMEN', self::S_TITLE, 28);
        $rows[] = $this->singleCellRow(2, $orgName, self::S_META, 20);
        $rows[] = $this->singleCellRow(3, $meta, self::S_META, 20);
        $rows[] = '<row r="4" ht="10" customHeight="1"/>';

        $headerCells = '';
        foreach (self::HEADERS as $i => $label) {
            $headerCells .= $this->textCell($this->colLetter($i + 1) . '5', $label, self::S_HEADER);
        }
        $rows[] = '<row r="5" ht="24" customHeight="1">' . $headerCells . '</row>';

        $r = 6;
        $no = 1;
        foreach ($data['documents'] as $doc) {
            $cells  = $this->numberCell("A{$r}", $no, self::S_CENTER);
            $cells .= $this->textCell("B{$r}", (string) $doc->title, self::S_TEXT);
            $cells .= $this->textCell("C{$r}", (string) $doc->type, self::S_TEXT);
            $cells .= $this->textCell("D{$r}", (string) ($doc->category?->name ?? '-'), self::S_TEXT);
            $cells .= $this->textCell("E{$r}", $doc->created_at->format('d/m/Y'), self::S_CENTER);
            $cells .= $this->textCell("F{$r}", $doc->is_public ? 'Publik' : 'Privat', self::S_CENTER);
            $cells .= $this->textCell("G{$r}", (string) $doc->status, self::S_CENTER);
            $rows[] = "<row r=\"{$r}\">{$cells}</row>";
            $r++;
            $no++;
        }

        if ($no === 1) {
            $rows[]   = $this->singleCellRow(6, 'Tidak ada dokumen yang sesuai filter.', self::S_TEXT, 22);
            $merges[] = "A6:{$last}6";
        }

        $cols = '';
        foreach (self::WIDTHS as $i => $width) {
            $n = $i + 1;
            $cols .= "<col min=\"{$n}\" max=\"{$n}\" width=\"{$width}\" customWidth=\"1\"/>";
        }

        $mergeXml = '<mergeCells count="' . count($merges) . '">'
            . implode('', array_map(fn ($m) => "<mergeCell ref=\"{$m}\"/>", $merges))
            . '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            . '<pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<cols>' . $cols . '</cols>'
            . '<sheetData>' . implode('', $rows) . '</sheetData>'
            . $mergeXml
            . '</worksheet>';
    }

    private function singleCellRow(int $row, string $text, int $style, int $height): string {
        return "<row r=\"{$row}\" ht=\"{$height}\" customHeight=\"1\">"
            . $this->textCell("A{$row}", $text, $style)
            . '</row>';
    }

    private function textCell(string $ref, string $value, int $style): string {
        $safe = $this->xmlEscape($this->sanitize($value));
        return "<c r=\"{$ref}\" s=\"{$style}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$safe}</t></is></c>";
    }

    private function numberCell(string $ref, int|float $value, int $style): string {
        return "<c r=\"{$ref}\" s=\"{$style}\"><v>{$value}</v></c>";
    }

    /** Buang karakter kontrol yang tidak valid di XML. */
    private function sanitize(string $value): string {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '';
    }

    private function xmlEscape(string $value): string {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter(int $index): string {
        return chr(64 + $index); 
    }

    private function contentTypesXml(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Rekap Dokumen" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string {
        $border = '<border>'
            . '<left style="thin"><color rgb="FFBBBBBB"/></left>'
            . '<right style="thin"><color rgb="FFBBBBBB"/></right>'
            . '<top style="thin"><color rgb="FFBBBBBB"/></top>'
            . '<bottom style="thin"><color rgb="FFBBBBBB"/></bottom>'
            . '<diagonal/></border>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF555555"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF14532D"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $border . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}