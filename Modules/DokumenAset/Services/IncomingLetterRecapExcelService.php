<?php

namespace Modules\DokumenAset\Services;

use RuntimeException;
use ZipArchive;

class IncomingLetterRecapExcelService
{
    private const STYLE_TITLE = 1;
    private const STYLE_SUBTITLE = 2;
    private const STYLE_META = 3;
    private const STYLE_HEADER = 4;
    private const STYLE_TEXT_EVEN = 5;
    private const STYLE_TEXT_ODD = 6;
    private const STYLE_CENTER_EVEN = 7;
    private const STYLE_CENTER_ODD = 8;
    private const STYLE_STATUS_APPROVED = 9;
    private const STYLE_STATUS_PENDING = 10;
    private const STYLE_STATUS_REVISION = 11;
    private const STYLE_STATUS_DRAFT = 12;
    private const STYLE_EMPTY = 13;
    private const STYLE_TOTAL_LABEL = 14;
    private const STYLE_TOTAL_VALUE = 15;
    private const STYLE_STRONG_EVEN = 16;
    private const STYLE_STRONG_ODD = 17;

    /**
     * @param array<string, mixed> $data
     * @return array{filename: string, content: string}
     */
    public function build(array $data): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(
                'Ekstensi PHP ZipArchive diperlukan untuk ekspor Excel (.xlsx).'
            );
        }

        $orgName = strtoupper(trim((string) $data['orgName']));

        $tmpFile = tempnam(sys_get_temp_dir(), 'rekap_xlsx_');

        if ($tmpFile === false) {
            throw new RuntimeException(
                'Gagal membuat berkas sementara untuk ekspor Excel.'
            );
        }

        try {
            $zip = new ZipArchive();

            if ($zip->open(
                $tmpFile,
                ZipArchive::CREATE | ZipArchive::OVERWRITE
            ) !== true) {
                throw new RuntimeException('Gagal membuka arsip XLSX.');
            }

            $zip->addFromString(
                '[Content_Types].xml',
                $this->contentTypesXml()
            );

            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString(
                'xl/_rels/workbook.xml.rels',
                $this->workbookRelsXml()
            );
            $zip->addFromString('xl/styles.xml', $this->stylesXml());

            $zip->addFromString(
                'xl/worksheets/sheet1.xml',
                $this->recapSheetXml($data, $orgName)
            );

            $zip->addFromString(
                'xl/worksheets/sheet2.xml',
                $this->summarySheetXml($data, $orgName)
            );

            $zip->close();

            $binary = file_get_contents($tmpFile);

            if ($binary === false) {
                throw new RuntimeException(
                    'Gagal membaca hasil berkas Excel.'
                );
            }

            return [
                'filename' => 'rekap-surat-masuk-'
                    .$data['generatedAt']->format('Ymd-His')
                    .'.xlsx',
                'content' => $binary,
            ];
        } finally {
            @unlink($tmpFile);
        }
    }

    private function recapSheetXml(array $data, string $orgName): string
    {
        $filterSummary = empty($data['filterLabels'])
            ? 'Semua data'
            : collect($data['filterLabels'])
                ->map(
                    fn (string $value, string $label) => "{$label}: {$value}"
                )
                ->implode(' | ');

        $metaLine = "Filter: {$filterSummary}   |   Diekspor: "
            .$data['generatedAt']->format('d/m/Y H:i')
            .' WIB';

        $columns = [
            1 => 6.5,
            2 => 29.0,
            3 => 30.0,
            4 => 38.0,
            5 => 24.0,
            6 => 19.0,
            7 => 22.0,
        ];

        $headers = [
            'No',
            'Nomor Surat',
            'Pengirim',
            'Perihal',
            'Kategori',
            'Tanggal Diterima',
            'Status',
        ];

        $rowsXml = [
            $this->mergedRowXml(
                1,
                7,
                'REKAPITULASI SURAT MASUK',
                self::STYLE_TITLE,
                30
            ),
            $this->mergedRowXml(
                2,
                7,
                $orgName,
                self::STYLE_SUBTITLE,
                21
            ),
            $this->mergedRowXml(
                3,
                7,
                $metaLine,
                self::STYLE_META,
                21
            ),
            '<row r="4" ht="10" customHeight="1"/>',
        ];

        $merges = ['A1:G1', 'A2:G2', 'A3:G3'];

        $headerCells = [];

        foreach ($headers as $idx => $label) {
            $headerCells[] = $this->stringCell(
                $this->colLetter($idx + 1).'5',
                $label,
                self::STYLE_HEADER
            );
        }

        $rowsXml[] = '<row r="5" ht="28" customHeight="1">'
            .implode('', $headerCells)
            .'</row>';

        $letters = $data['letters']->values();
        $rowNumber = 6;
        $hasLetters = $letters->isNotEmpty();

        if (! $hasLetters) {
            $merges[] = 'A6:G6';

            $rowsXml[] = $this->mergedRowXml(
                6,
                7,
                'Belum ada data surat masuk yang cocok dengan filter ini.',
                self::STYLE_EMPTY,
                32
            );

            $lastDataRow = 6;
            $rowNumber = 7;
        } else {
            foreach ($letters as $index => $letter) {
                $isOdd = ($index % 2) === 1;

                $textStyle = $isOdd
                    ? self::STYLE_TEXT_ODD
                    : self::STYLE_TEXT_EVEN;

                $centerStyle = $isOdd
                    ? self::STYLE_CENTER_ODD
                    : self::STYLE_CENTER_EVEN;

                $strongStyle = $isOdd
                    ? self::STYLE_STRONG_ODD
                    : self::STYLE_STRONG_EVEN;

                $cells = [
                    $this->numberCell(
                        "A{$rowNumber}",
                        $index + 1,
                        $centerStyle
                    ),
                    $this->stringCell(
                        "B{$rowNumber}",
                        (string) $letter->letter_number,
                        $strongStyle
                    ),
                    $this->stringCell(
                        "C{$rowNumber}",
                        (string) $letter->sender,
                        $textStyle
                    ),
                    $this->stringCell(
                        "D{$rowNumber}",
                        (string) $letter->subject,
                        $textStyle
                    ),
                    $this->stringCell(
                        "E{$rowNumber}",
                        (string) $letter->category,
                        $textStyle
                    ),
                    $this->stringCell(
                        "F{$rowNumber}",
                        $letter->received_date?->format('d/m/Y') ?? '-',
                        $centerStyle
                    ),
                    $this->stringCell(
                        "G{$rowNumber}",
                        (string) $letter->status,
                        $this->statusStyle((string) $letter->status)
                    ),
                ];

                $height = $this->estimateRowHeight([
                    [(string) $letter->letter_number, 26],
                    [(string) $letter->sender, 27],
                    [(string) $letter->subject, 34],
                    [(string) $letter->category, 21],
                ], 24);

                $rowsXml[] = "<row r=\"{$rowNumber}\" "
                    ."ht=\"{$height}\" customHeight=\"1\">"
                    .implode('', $cells)
                    .'</row>';

                $rowNumber++;
            }

            $lastDataRow = $rowNumber - 1;
        }

        $totalRow = $rowNumber;
        $merges[] = "A{$totalRow}:F{$totalRow}";

        $totalCells = [
            $this->stringCell(
                "A{$totalRow}",
                'Total Surat Masuk',
                self::STYLE_TOTAL_LABEL
            ),
        ];

        for ($col = 2; $col <= 6; $col++) {
            $totalCells[] = '<c r="'
                .$this->colLetter($col)
                .$totalRow
                .'" s="'.self::STYLE_TOTAL_LABEL.'"/>';
        }

        $totalCells[] = $hasLetters
            ? $this->formulaCell(
                "G{$totalRow}",
                "COUNTA(B6:B{$lastDataRow})",
                $letters->count(),
                self::STYLE_TOTAL_VALUE
            )
            : $this->numberCell(
                "G{$totalRow}",
                0,
                self::STYLE_TOTAL_VALUE
            );

        $rowsXml[] = "<row r=\"{$totalRow}\" ht=\"26\" customHeight=\"1\">"
            .implode('', $totalCells)
            .'</row>';

        return $this->wrapWorksheetXml(
            dimension: "A1:G{$totalRow}",
            freezeRow: 5,
            columns: $columns,
            rowsXml: $rowsXml,
            merges: $merges,
            autoFilterXml: $hasLetters
                ? "<autoFilter ref=\"A5:G{$lastDataRow}\"/>"
                : '',
            landscape: true
        );
    }

    private function summarySheetXml(array $data, string $orgName): string
    {
        $columns = [
            1 => 7.0,
            2 => 44.0,
            3 => 18.0,
        ];

        $rowsXml = [
            $this->mergedRowXml(
                1,
                3,
                'RINGKASAN SURAT MASUK PER KATEGORI',
                self::STYLE_TITLE,
                28
            ),
            $this->mergedRowXml(
                2,
                3,
                $orgName,
                self::STYLE_META,
                21
            ),
            '<row r="3" ht="10" customHeight="1"/>',
        ];

        $merges = ['A1:C1', 'A2:C2'];
        $headerCells = [];

        foreach (['No', 'Kategori', 'Jumlah Surat'] as $idx => $label) {
            $headerCells[] = $this->stringCell(
                $this->colLetter($idx + 1).'4',
                $label,
                self::STYLE_HEADER
            );
        }

        $rowsXml[] = '<row r="4" ht="26" customHeight="1">'
            .implode('', $headerCells)
            .'</row>';

        $counts = $data['letters']
            ->groupBy('category')
            ->map->count()
            ->sortKeys();

        $rowNumber = 5;
        $sumTotal = 0;

        if ($counts->isEmpty()) {
            $merges[] = 'A5:C5';

            $rowsXml[] = $this->mergedRowXml(
                5,
                3,
                'Belum ada kategori surat yang sesuai dengan filter ini.',
                self::STYLE_EMPTY,
                28
            );

            $rowNumber = 6;
        } else {
            foreach ($counts as $category => $count) {
                $isOdd = (($rowNumber - 5) % 2) === 1;

                $textStyle = $isOdd
                    ? self::STYLE_TEXT_ODD
                    : self::STYLE_TEXT_EVEN;

                $centerStyle = $isOdd
                    ? self::STYLE_CENTER_ODD
                    : self::STYLE_CENTER_EVEN;

                $sumTotal += $count;

                $cells = [
                    $this->numberCell(
                        "A{$rowNumber}",
                        $rowNumber - 4,
                        $centerStyle
                    ),
                    $this->stringCell(
                        "B{$rowNumber}",
                        (string) $category,
                        $textStyle
                    ),
                    $this->numberCell(
                        "C{$rowNumber}",
                        $count,
                        $centerStyle
                    ),
                ];

                $rowsXml[] = "<row r=\"{$rowNumber}\" "
                    .'ht="26" customHeight="1">'
                    .implode('', $cells)
                    .'</row>';

                $rowNumber++;
            }
        }

        $totalRow = $rowNumber;
        $merges[] = "A{$totalRow}:B{$totalRow}";

        $cells = [
            $this->stringCell(
                "A{$totalRow}",
                'Total Keseluruhan',
                self::STYLE_TOTAL_LABEL
            ),
            '<c r="B'.$totalRow.'" s="'.self::STYLE_TOTAL_LABEL.'"/>',
            $counts->isEmpty()
                ? $this->numberCell(
                    "C{$totalRow}",
                    0,
                    self::STYLE_TOTAL_VALUE
                )
                : $this->formulaCell(
                    "C{$totalRow}",
                    'SUM(C5:C'.($totalRow - 1).')',
                    $sumTotal,
                    self::STYLE_TOTAL_VALUE
                ),
        ];

        $rowsXml[] = "<row r=\"{$totalRow}\" ht=\"26\" customHeight=\"1\">"
            .implode('', $cells)
            .'</row>';

        return $this->wrapWorksheetXml(
            dimension: "A1:C{$totalRow}",
            freezeRow: 4,
            columns: $columns,
            rowsXml: $rowsXml,
            merges: $merges,
            autoFilterXml: '',
            landscape: false
        );
    }

    private function wrapWorksheetXml(
        string $dimension,
        int $freezeRow,
        array $columns,
        array $rowsXml,
        array $merges,
        string $autoFilterXml,
        bool $landscape
    ): string {
        $colsXml = '<cols>';

        foreach ($columns as $idx => $width) {
            $formatted = number_format($width, 2, '.', '');

            $colsXml .= "<col min=\"{$idx}\" max=\"{$idx}\" "
                ."width=\"{$formatted}\" customWidth=\"1\"/>";
        }

        $colsXml .= '</cols>';
        $mergeXml = '';

        if (! empty($merges)) {
            $mergeItems = array_map(
                fn (string $ref) => "<mergeCell ref=\"{$ref}\"/>",
                $merges
            );

            $mergeXml = '<mergeCells count="'.count($merges).'">'
                .implode('', $mergeItems)
                .'</mergeCells>';
        }

        $topLeftCell = 'A'.($freezeRow + 1);
        $orientation = $landscape ? 'landscape' : 'portrait';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            ."<dimension ref=\"{$dimension}\"/>"
            .'<sheetViews>'
            .'<sheetView workbookViewId="0" showGridLines="1">'
            ."<pane ySplit=\"{$freezeRow}\" topLeftCell=\"{$topLeftCell}\" activePane=\"bottomLeft\" state=\"frozen\"/>"
            .'</sheetView>'
            .'</sheetViews>'
            .'<sheetFormatPr defaultRowHeight="22"/>'
            .$colsXml
            .'<sheetData>'.implode('', $rowsXml).'</sheetData>'
            .$autoFilterXml
            .$mergeXml
            .'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            ."<pageSetup paperSize=\"9\" orientation=\"{$orientation}\" fitToWidth=\"1\" fitToHeight=\"0\"/>"
            .'</worksheet>';
    }

    private function mergedRowXml(
        int $rowNumber,
        int $colCount,
        string $text,
        int $styleIndex,
        int $height
    ): string {
        $cells = [
            $this->stringCell("A{$rowNumber}", $text, $styleIndex),
        ];

        for ($col = 2; $col <= $colCount; $col++) {
            $cells[] = '<c r="'
                .$this->colLetter($col)
                .$rowNumber
                .'" s="'.$styleIndex.'"/>';
        }

        return "<row r=\"{$rowNumber}\" ht=\"{$height}\" customHeight=\"1\">"
            .implode('', $cells)
            .'</row>';
    }

    private function stringCell(
        string $ref,
        string $value,
        int $styleIndex
    ): string {
        $safe = $this->xmlEscape($this->sanitizeExcelText($value));

        return "<c r=\"{$ref}\" s=\"{$styleIndex}\" t=\"inlineStr\">"
            ."<is><t xml:space=\"preserve\">{$safe}</t></is></c>";
    }

    private function numberCell(
        string $ref,
        int|float $value,
        int $styleIndex
    ): string {
        return "<c r=\"{$ref}\" s=\"{$styleIndex}\" t=\"n\">"
            ."<v>{$value}</v></c>";
    }

    private function formulaCell(
        string $ref,
        string $formula,
        int|float $cachedValue,
        int $styleIndex
    ): string {
        $safeFormula = $this->xmlEscape($formula);

        return "<c r=\"{$ref}\" s=\"{$styleIndex}\">"
            ."<f>{$safeFormula}</f><v>{$cachedValue}</v></c>";
    }

    private function statusStyle(string $status): int
    {
        return match ($status) {
            'Ditindaklanjuti' => self::STYLE_STATUS_APPROVED,
            'Diarsipkan' => self::STYLE_STATUS_PENDING,
            default => self::STYLE_STATUS_DRAFT,
        };
    }

    private function estimateRowHeight(
        array $textColumns,
        int $minHeight
    ): int {
        $maxLines = 1;

        foreach ($textColumns as [$text, $charsPerLine]) {
            $length = mb_strlen(trim($text));

            if ($length > 0 && $charsPerLine > 0) {
                $lines = (int) ceil($length / $charsPerLine);
                $maxLines = max($maxLines, $lines);
            }
        }

        return max($minHeight, ($maxLines * 15) + 10);
    }

    private function sanitizeExcelText(string $value): string
    {
        $cleaned = preg_replace(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F]/u',
            '',
            $value
        ) ?? '';

        $cleaned = preg_replace(
            '/[\r\n]+/',
            ' ',
            trim($cleaned)
        ) ?? '';

        if (
            $cleaned !== ''
            && $cleaned !== '-'
            && in_array($cleaned[0], ['=', '+', '-', '@', "\t"], true)
        ) {
            return "'".$cleaned;
        }

        return $cleaned;
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter(int $index): string
    {
        $letter = '';

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Rekap Surat Masuk" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Ringkasan per Kategori" sheetId="2" r:id="rId2"/>'
            .'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="11">'
            .'<font><sz val="10"/><color rgb="FF18221D"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF0D3B2E"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10.5"/><color rgb="FF0D4A38"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="9.5"/><color rgb="FF5A665F"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF0D4A38"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF8A4E08"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF991B1B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="9.5"/><color rgb="FF4B5563"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF0D3B2E"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10.5"/><color rgb="FF0D3B2E"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="10">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF7F6F1"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0D3B2E"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFAF9F5"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE7F4EE"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFDF5E6"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFEF2F2"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="5">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left/><right/><top/><bottom style="medium"><color rgb="FF0F6B50"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FF0D3B2E"/></left><right style="thin"><color rgb="FF0D3B2E"/></right><top style="thin"><color rgb="FF0D3B2E"/></top><bottom style="thin"><color rgb="FF0D3B2E"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD8D3C6"/></left><right style="thin"><color rgb="FFD8D3C6"/></right><top style="thin"><color rgb="FFD8D3C6"/></top><bottom style="thin"><color rgb="FFD8D3C6"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD8D3C6"/></left><right style="thin"><color rgb="FFD8D3C6"/></right><top style="thin"><color rgb="FF0D3B2E"/></top><bottom style="medium"><color rgb="FF0D3B2E"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="18">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="6" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="6" fillId="7" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="7" fillId="8" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="8" fillId="9" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="9" fillId="6" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="10" fillId="6" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="9" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="9" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}