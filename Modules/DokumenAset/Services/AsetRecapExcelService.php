<?php

namespace Modules\DokumenAset\Services;

use Modules\DokumenAset\Exceptions\AsetRecapExportException;
use ZipArchive;

/**
 * Membuat rekap aset dalam berkas Excel (.xlsx) tanpa library tambahan.
 */
class AsetRecapExcelService
{
    private const XML_DECLARATION =
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    private const CELL_STYLE_ATTRIBUTE = '" s="';

    private const STYLE_TITLE = 1;
    private const STYLE_INFO = 2;
    private const STYLE_HEADER = 3;
    private const STYLE_TEXT = 4;
    private const STYLE_NUMBER = 5;
    private const STYLE_CENTER = 6;

    private const SHEET_NAME = 'Rekap Aset';

    private const HEADERS = [
        'No',
        'Nomor Inventaris',
        'Nama Aset',
        'Jenis',
        'Kondisi',
        'Jumlah',
        'Harga Perolehan (Rp)',
        'Tanggal Perolehan',
        'Status',
        'Keterangan',
        'Dicatat oleh',
    ];

    private const COLUMN_WIDTHS = [
        6, 20, 34, 16, 12, 12, 20, 18, 12, 42, 24,
    ];

    private const COLUMN_STYLES = [
        self::STYLE_CENTER,
        self::STYLE_TEXT,
        self::STYLE_TEXT,
        self::STYLE_TEXT,
        self::STYLE_TEXT,
        self::STYLE_NUMBER,
        self::STYLE_NUMBER,
        self::STYLE_CENTER,
        self::STYLE_CENTER,
        self::STYLE_TEXT,
        self::STYLE_TEXT,
    ];

    /**
     * Membuat file Excel dan mengembalikan konten binary.
     *
     * @param list<string> $infoLines
     * @param iterable<list<string|int|null>> $rows
     */
    public function build(
        string $orgName,
        array $infoLines,
        iterable $rows
    ): string {
        if (! class_exists(ZipArchive::class)) {
            throw AsetRecapExportException::zipExtensionMissing();
        }

        [$sheetXml, $headerRow, $lastRow] =
            $this->sheetXml($orgName, $infoLines, $rows);

        $tmpFile = tempnam(sys_get_temp_dir(), 'rekap_aset_');

        if ($tmpFile === false) {
            throw AsetRecapExportException::tempFileFailed();
        }

        try {
            $this->writeArchive(
                $tmpFile,
                $sheetXml,
                $headerRow,
                $lastRow
            );

            $content = file_get_contents($tmpFile);

            if ($content === false || $content === '') {
                throw AsetRecapExportException::readFailed();
            }

            if (! str_starts_with($content, "PK\x03\x04")) {
                throw AsetRecapExportException::readFailed();
            }

            return $content;
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    /**
     * Membuat seluruh komponen ZIP yang diperlukan oleh Excel.
     */
    private function writeArchive(
        string $path,
        string $sheetXml,
        int $headerRow,
        int $lastRow
    ): void {
        $zip = new ZipArchive();

        if ($zip->open(
            $path,
            ZipArchive::CREATE | ZipArchive::OVERWRITE
        ) !== true) {
            throw AsetRecapExportException::archiveOpenFailed();
        }

        $lastColumn = $this->columnName(count(self::HEADERS) - 1);

        $range = "'" . self::SHEET_NAME
            . "'!\$A\${$headerRow}:\${$lastColumn}\${$lastRow}";

        $border = '<border>'
            . '<left style="thin"><color rgb="FFD6D3C9"/></left>'
            . '<right style="thin"><color rgb="FFD6D3C9"/></right>'
            . '<top style="thin"><color rgb="FFD6D3C9"/></top>'
            . '<bottom style="thin"><color rgb="FFD6D3C9"/></bottom>'
            . '<diagonal/></border>';

        $files = [
            '[Content_Types].xml' => self::XML_DECLARATION
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',

            '_rels/.rels' => self::XML_DECLARATION
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',

            'xl/workbook.xml' => self::XML_DECLARATION
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<bookViews><workbookView/></bookViews>'
                . '<sheets><sheet name="' . self::SHEET_NAME . '" sheetId="1" r:id="rId1"/></sheets>'
                . '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">'
                . $range
                . '</definedName></definedNames>'
                . '</workbook>',

            'xl/_rels/workbook.xml.rels' => self::XML_DECLARATION
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',

            'xl/styles.xml' => self::XML_DECLARATION
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="4">'
                . '<font><sz val="11"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
                . '<font><sz val="10"/><color rgb="FF555555"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                . '</fonts>'
                . '<fills count="3">'
                . '<fill><patternFill patternType="none"/></fill>'
                . '<fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FF0D3B2E"/><bgColor indexed="64"/></patternFill></fill>'
                . '</fills>'
                . '<borders count="2">'
                . '<border><left/><right/><top/><bottom/><diagonal/></border>'
                . $border
                . '</borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="7">'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
                . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
                . '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top" wrapText="1"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
                . '</cellXfs>'
                . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
                . '</styleSheet>',

            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        try {
            foreach ($files as $name => $content) {
                if (! $zip->addFromString($name, $content)) {
                    throw AsetRecapExportException::archiveOpenFailed();
                }
            }
        } finally {
            if (! $zip->close()) {
                throw AsetRecapExportException::archiveOpenFailed();
            }
        }
    }

    /**
     * Menyusun keseluruhan XML worksheet.
     *
     * @param list<string> $infoLines
     * @param iterable<list<string|int|null>> $rows
     * @return array{0:string,1:int,2:int}
     */
    private function sheetXml(
        string $orgName,
        array $infoLines,
        iterable $rows
    ): array {
        [$headingXml, $merges, $nextRow] =
            $this->headingRowsXml($orgName, $infoLines);

        $headerRow = $nextRow + 1;

        $rowsXml = $headingXml
            . $this->headerRowXml($headerRow);

        [$dataXml, $afterLastData] =
            $this->dataRowsXml($rows, $headerRow + 1);

        $rowsXml .= $dataXml;

        $lastRow = max($headerRow, $afterLastData - 1);

        $xml = $this->worksheetXml(
            $rowsXml,
            $merges,
            $headerRow,
            $lastRow
        );

        return [$xml, $headerRow, $lastRow];
    }

    /**
     * Membuat baris judul organisasi dan informasi laporan.
     *
     * @param list<string> $infoLines
     * @return array{0:string,1:list<string>,2:int}
     */
    private function headingRowsXml(
        string $orgName,
        array $infoLines
    ): array {
        $lines = [
            [mb_strtoupper($orgName), self::STYLE_TITLE, 24],
            ['REKAP ASET', self::STYLE_TITLE, 24],
        ];

        foreach ($infoLines as $line) {
            $lines[] = [(string) $line, self::STYLE_INFO, 16];
        }

        $xml = '';
        $merges = [];
        $lastColumn = $this->columnName(count(self::HEADERS) - 1);
        $rowNumber = 1;

        foreach ($lines as [$text, $style, $height]) {
            $xml .= $this->rowXml(
                $rowNumber,
                $this->textCell('A', $rowNumber, $text, $style),
                $height
            );

            $merges[] = "A{$rowNumber}:{$lastColumn}{$rowNumber}";
            $rowNumber++;
        }

        return [$xml, $merges, $rowNumber];
    }

    /**
     * Membuat baris header tabel.
     */
    private function headerRowXml(int $rowNumber): string
    {
        $cells = '';

        foreach (self::HEADERS as $index => $header) {
            $cells .= $this->textCell(
                $this->columnName($index),
                $rowNumber,
                $header,
                self::STYLE_HEADER
            );
        }

        return $this->rowXml($rowNumber, $cells, 42);
    }

    /**
     * Membuat seluruh baris data aset.
     *
     * @param iterable<list<string|int|null>> $rows
     * @return array{0:string,1:int}
     */
    private function dataRowsXml(
        iterable $rows,
        int $startRow
    ): array {
        $xml = '';
        $rowNumber = $startRow;
        $no = 1;

        foreach ($rows as $row) {
            $values = array_merge([$no], array_values($row));

            $xml .= $this->rowXml(
                $rowNumber,
                $this->dataCellsXml($rowNumber, $values),
                30
            );

            $rowNumber++;
            $no++;
        }

        return [$xml, $rowNumber];
    }

    /**
     * Membuat seluruh sel dalam satu baris data.
     *
     * @param list<string|int|null> $values
     */
    private function dataCellsXml(
        int $rowNumber,
        array $values
    ): string {
        $cells = '';

        foreach (self::COLUMN_STYLES as $index => $style) {
            $value = $values[$index] ?? null;
            $column = $this->columnName($index);

            if ($this->isNumericColumn($style, $index)) {
                $cells .= $this->numericCellXml(
                    $column,
                    $rowNumber,
                    $value,
                    $style
                );

                continue;
            }

            $textValue = $value === null ? null : (string) $value;

            $cells .= $this->textCell(
                $column,
                $rowNumber,
                $textValue,
                $style
            );
        }

        return $cells;
    }

    /**
     * Membuat sel angka.
     */
    private function numericCellXml(
        string $column,
        int $row,
        mixed $value,
        int $style
    ): string {
        $number = is_numeric($value) ? (int) $value : null;

        return $this->numberCell($column, $row, $number, $style);
    }

    /**
     * Membuat struktur utama worksheet.
     *
     * @param list<string> $merges
     */
    private function worksheetXml(
        string $rowsXml,
        array $merges,
        int $headerRow,
        int $lastRow
    ): string {
        $lastColumn = $this->columnName(count(self::HEADERS) - 1);

        return self::XML_DECLARATION
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'

            // Gridline normal Excel aktif.
            // Freeze Panes dinonaktifkan agar tidak ada pembagian pane.
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="1"/></sheetViews>'

            . '<sheetFormatPr defaultRowHeight="15"/>'
            . $this->colsXml()
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '<autoFilter ref="A' . $headerRow
            . ':' . $lastColumn . $lastRow . '"/>'
            . $this->mergeCellsXml($merges)
            . '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    /**
     * Membuat pengaturan lebar kolom.
     */
    private function colsXml(): string
    {
        $xml = '';

        foreach (self::COLUMN_WIDTHS as $index => $width) {
            $position = $index + 1;

            $xml .= '<col min="' . $position
                . '" max="' . $position
                . '" width="' . $width
                . '" customWidth="1"/>';
        }

        return '<cols>' . $xml . '</cols>';
    }

    /**
     * Membuat penggabungan sel judul.
     *
     * @param list<string> $merges
     */
    private function mergeCellsXml(array $merges): string
    {
        $items = '';

        foreach ($merges as $merge) {
            $items .= '<mergeCell ref="' . $merge . '"/>';
        }

        return '<mergeCells count="' . count($merges) . '">'
            . $items
            . '</mergeCells>';
    }

    /**
     * Memeriksa apakah kolom berisi angka.
     */
    private function isNumericColumn(int $style, int $index): bool
    {
        return $style === self::STYLE_NUMBER || $index === 0;
    }

    /**
     * Membuat elemen baris worksheet.
     */
    private function rowXml(
        int $rowNumber,
        string $cells,
        ?int $height = null
    ): string {
        $attributes = $height === null
            ? ''
            : ' ht="' . $height . '" customHeight="1"';

        return '<row r="' . $rowNumber . '"'
            . $attributes
            . '>'
            . $cells
            . '</row>';
    }

    /**
     * Membuat pembuka elemen sel.
     */
    private function cellOpen(string $ref, int $style): string
    {
        return '<c r="' . $ref
            . self::CELL_STYLE_ATTRIBUTE
            . $style
            . '"';
    }

    /**
     * Membuat sel teks.
     */
    private function textCell(
        string $column,
        int $row,
        ?string $value,
        int $style
    ): string {
        $open = $this->cellOpen($column . $row, $style);

        if ($value === null || $value === '') {
            return $open . '/>';
        }

        return $open
            . ' t="inlineStr"><is><t xml:space="preserve">'
            . $this->escape($value)
            . '</t></is></c>';
    }

    /**
     * Membuat sel angka.
     */
    private function numberCell(
        string $column,
        int $row,
        ?int $value,
        int $style
    ): string {
        $open = $this->cellOpen($column . $row, $style);

        if ($value === null) {
            return $open . '/>';
        }

        return $open . '><v>' . $value . '</v></c>';
    }

    /**
     * Mengubah indeks kolom menjadi nama kolom Excel.
     */
    private function columnName(int $index): string
    {
        $name = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;

            $name = chr(65 + $remainder) . $name;
            $index = intdiv($index - 1, 26);
        }

        return $name;
    }

    /**
     * Membersihkan karakter dan melakukan escaping XML.
     */
    private function escape(string $value): string
    {
        $clean = preg_replace(
            '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u',
            '',
            $value
        ) ?? '';

        return htmlspecialchars(
            $clean,
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
    }
}
