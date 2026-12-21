<?php

namespace Modules\DokumenAset\Services;

use RuntimeException;
use ZipArchive;

class IncomingLetterRecapExcelService
{
    public function build(array $data): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(
                'Ekstensi PHP ZipArchive diperlukan untuk ekspor Excel.'
            );
        }

        $groups = collect($data['letters'])
            ->groupBy(fn ($letter) => $letter->received_date->format('Y'))
            ->sortKeys();

        $period = $data['period'] ?? null;

        $labels = $data['filterLabels'] ?? [];

        if (
            $period
            && empty($labels['Tahun'])
            && empty($labels['Dari Tanggal'])
            && empty($labels['Sampai Tanggal'])
        ) {
            for ($y = $period->start_date->year; $y <= $period->end_date->year; $y++) {
                if (! $groups->has($y)) {
                    $groups->put($y, collect());
                }
            }

            $groups = $groups->sortKeys();
        }

        if ($groups->isEmpty()) {
            $groups = collect([
                ($data['filterLabels']['Tahun'] ?? 'Rekap') => collect(),
            ]);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'rekap_surat_masuk_');

        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara Excel.');
        }

        try {
            $zip = new ZipArchive();

            if ($zip->open(
                $tmpFile,
                ZipArchive::CREATE | ZipArchive::OVERWRITE
            ) !== true) {
                throw new RuntimeException('Gagal membuka arsip XLSX.');
            }

            $sheetNames = [];

            foreach ($groups as $year => $letters) {
                $sheetNames[] = is_numeric($year)
                    ? 'Tahun '.$year
                    : 'Rekap Surat Masuk';
            }

            $zip->addFromString(
                '[Content_Types].xml',
                $this->contentTypesXml(count($sheetNames))
            );

            $zip->addFromString('_rels/.rels', $this->rootRelsXml());

            $zip->addFromString(
                'xl/workbook.xml',
                $this->workbookXml($sheetNames)
            );

            $zip->addFromString(
                'xl/_rels/workbook.xml.rels',
                $this->workbookRelsXml(count($sheetNames))
            );

            $zip->addFromString('xl/styles.xml', $this->stylesXml());

            $sheetNumber = 1;

            foreach ($groups as $year => $letters) {
                $sheetData = $data;
                $sheetData['letters'] = $letters;

                if (is_numeric($year)) {
                    $sheetData['filterLabels']['Tahun'] = (string) $year;
                }

                $zip->addFromString(
                    "xl/worksheets/sheet{$sheetNumber}.xml",
                    $this->sheetXml($sheetData)
                );

                $sheetNumber++;
            }

            if (! $zip->close()) {
                throw new RuntimeException('Gagal menyimpan arsip XLSX.');
            }

            $content = file_get_contents($tmpFile);

            if ($content === false) {
                throw new RuntimeException('Gagal membaca hasil ekspor Excel.');
            }

            return [
                'filename' => 'rekap-surat-masuk-'
                    .$data['generatedAt']->format('Ymd-His')
                    .'.xlsx',
                'content' => $content,
            ];
        } finally {
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    private function sheetXml(array $data): string
    {
        $letters = collect($data['letters'])->values();
        $orgName = strtoupper(trim((string) $data['orgName']));

        $filterParts = [];

        foreach ($data['filterLabels'] ?? [] as $label => $value) {
            $filterParts[] = "{$label}: {$value}";
        }

        $meta = (empty($filterParts) ? 'Semua data' : implode(' | ', $filterParts))
            .' | Diekspor: '
            .$data['generatedAt']->format('d/m/Y H:i')
            .' WIB';

        $headers = [
            'No',
            'Tanggal',
            'Jenis Surat',
            'Nomor Surat',
            'Keterangan',
        ];

        $rows = [
            $this->mergedRow(1, 'REKAP SURAT MASUK', 1, 30),
            $this->mergedRow(2, $orgName, 2, 22),
            $this->mergedRow(3, $meta, 2, 22),
            '<row r="4" ht="10" customHeight="1"/>',
        ];

        $merges = ['A1:E1', 'A2:E2', 'A3:E3'];
        $headerCells = [];

        foreach ($headers as $index => $header) {
            $headerCells[] = $this->stringCell(
                chr(65 + $index).'5',
                $header,
                3
            );
        }

        $rows[] = '<row r="5" ht="28" customHeight="1">'
            .implode('', $headerCells)
            .'</row>';

        $rowNumber = 6;

        if ($letters->isEmpty()) {
            $merges[] = 'A6:E6';

            $rows[] = $this->mergedRow(
                6,
                'Belum ada surat masuk yang sesuai dengan filter.',
                2,
                30
            );

            $rowNumber = 7;
        } else {
            foreach ($letters as $index => $letter) {
                $style = $index % 2 === 0 ? 4 : 5;

                $date = $letter->received_date
                    ? $letter->received_date
                        ->locale('id')
                        ->translatedFormat('d F Y')
                    : '-';

                $cells = [
                    $this->numberCell("A{$rowNumber}", $index + 1, $style),
                    $this->stringCell("B{$rowNumber}", $date, $style),
                    $this->stringCell(
                        "C{$rowNumber}",
                        $letter->letter_type_name,
                        $style
                    ),
                    $this->stringCell(
                        "D{$rowNumber}",
                        (string) $letter->letter_number,
                        $style
                    ),
                    $this->stringCell(
                        "E{$rowNumber}",
                        (string) $letter->subject,
                        $style
                    ),
                ];

                $length = mb_strlen((string) $letter->subject);
                $height = max(26, (int) ceil($length / 60) * 16 + 10);

                $rows[] = "<row r=\"{$rowNumber}\" ht=\"{$height}\" customHeight=\"1\">"
                    .implode('', $cells)
                    .'</row>';

                $rowNumber++;
            }
        }

        $lastDataRow = $rowNumber - 1;
        $totalRow = $rowNumber;
        $merges[] = "A{$totalRow}:D{$totalRow}";

        $totalCells = [
            $this->stringCell("A{$totalRow}", 'Total Surat Masuk', 6),
        ];

        foreach (['B', 'C', 'D'] as $column) {
            $totalCells[] = "<c r=\"{$column}{$totalRow}\" s=\"6\"/>";
        }

        $totalCells[] = $this->numberCell(
            "E{$totalRow}",
            $letters->count(),
            6
        );

        $rows[] = "<row r=\"{$totalRow}\" ht=\"26\" customHeight=\"1\">"
            .implode('', $totalCells)
            .'</row>';

        $columnsXml = '<cols>';

        foreach ([7, 22, 23, 30, 65] as $index => $width) {
            $column = $index + 1;

            $columnsXml .= "<col min=\"{$column}\" max=\"{$column}\""
                ." width=\"{$width}\" customWidth=\"1\"/>";
        }

        $columnsXml .= '</cols>';

        $mergeXml = '<mergeCells count="'.count($merges).'">';

        foreach ($merges as $range) {
            $mergeXml .= "<mergeCell ref=\"{$range}\"/>";
        }

        $mergeXml .= '</mergeCells>';

        $filterXml = $letters->isNotEmpty()
            ? "<autoFilter ref=\"A5:E{$lastDataRow}\"/>"
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            ."<dimension ref=\"A1:E{$totalRow}\"/>"
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="22"/>'
            .$columnsXml
            .'<sheetData>'.implode('', $rows).'</sheetData>'
            .$filterXml
            .$mergeXml
            .'<pageMargins left="0.4" right="0.4" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }

    private function mergedRow(
        int $row,
        string $text,
        int $style,
        int $height
    ): string {
        $cells = [$this->stringCell("A{$row}", $text, $style)];

        foreach (['B', 'C', 'D', 'E'] as $column) {
            $cells[] = "<c r=\"{$column}{$row}\" s=\"{$style}\"/>";
        }

        return "<row r=\"{$row}\" ht=\"{$height}\" customHeight=\"1\">"
            .implode('', $cells)
            .'</row>';
    }

    private function stringCell(
        string $reference,
        string $value,
        int $style
    ): string {
        $value = preg_replace(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F]/u',
            '',
            $value
        ) ?? '';

        $value = htmlspecialchars(
            $value,
            ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        return "<c r=\"{$reference}\" s=\"{$style}\" t=\"inlineStr\">"
            ."<is><t xml:space=\"preserve\">{$value}</t></is></c>";
    }

    private function numberCell(
        string $reference,
        int $value,
        int $style
    ): string {
        return "<c r=\"{$reference}\" s=\"{$style}\" t=\"n\">"
            ."<v>{$value}</v></c>";
    }

    private function contentTypesXml(int $count): string
    {
        $sheets = '';

        for ($i = 1; $i <= $count; $i++) {
            $sheets .= "<Override PartName=\"/xl/worksheets/sheet{$i}.xml\""
                .' ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$sheets
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(array $sheetNames): string
    {
        $sheets = '';

        foreach ($sheetNames as $index => $name) {
            $id = $index + 1;
            $name = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $sheets .= "<sheet name=\"{$name}\" sheetId=\"{$id}\" r:id=\"rId{$id}\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheets.'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(int $count): string
    {
        $relations = '';

        for ($i = 1; $i <= $count; $i++) {
            $relations .= "<Relationship Id=\"rId{$i}\""
                .' Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"'
                ." Target=\"worksheets/sheet{$i}.xml\"/>";
        }

        $styleId = $count + 1;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relations
            ."<Relationship Id=\"rId{$styleId}\""
            .' Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"'
            .' Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        $fonts = [
            '<font><sz val="10"/><name val="Calibri"/><color rgb="FF18221D"/></font>',
            '<font><b/><sz val="14"/><name val="Calibri"/><color rgb="FF0D3B2E"/></font>',
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF0D4A38"/></font>',
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>',
        ];

        $fills = [
            '<fill><patternFill patternType="none"/></fill>',
            '<fill><patternFill patternType="gray125"/></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF7F6F1"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FF0D3B2E"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFAF9F5"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFE7F4EE"/><bgColor indexed="64"/></patternFill></fill>',
        ];

        $borders = [
            '<border><left/><right/><top/><bottom/><diagonal/></border>',
            '<border>'
                .'<left style="thin"><color rgb="FFD8D3C6"/></left>'
                .'<right style="thin"><color rgb="FFD8D3C6"/></right>'
                .'<top style="thin"><color rgb="FFD8D3C6"/></top>'
                .'<bottom style="thin"><color rgb="FFD8D3C6"/></bottom>'
                .'<diagonal/></border>',
        ];

        $formats = [
            [0, 0, 0, 'left'],
            [1, 2, 0, 'center'],
            [2, 2, 0, 'center'],
            [3, 3, 1, 'center'],
            [0, 4, 1, 'left'],
            [0, 5, 1, 'left'],
            [2, 6, 1, 'center'],
        ];

        $xfs = '';

        foreach ($formats as [$font, $fill, $border, $alignment]) {
            $xfs .= '<xf numFmtId="0"'
                ." fontId=\"{$font}\" fillId=\"{$fill}\" borderId=\"{$border}\""
                .' xfId="0" applyFont="1" applyFill="1"'
                .' applyBorder="1" applyAlignment="1">'
                ."<alignment horizontal=\"{$alignment}\" vertical=\"center\" wrapText=\"1\"/>"
                .'</xf>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="'.count($fonts).'">'.implode('', $fonts).'</fonts>'
            .'<fills count="'.count($fills).'">'.implode('', $fills).'</fills>'
            .'<borders count="'.count($borders).'">'.implode('', $borders).'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($formats).'">'.$xfs.'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}