<?php

namespace Modules\DokumenAset\Services;

use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\IncomingLetter;
use RuntimeException;

class IncomingLetterPdfService
{
    public function convert(IncomingLetter $letter): string
    {
        $disk = Storage::disk(IncomingLetterService::DISK);

        if (! $disk->exists($letter->file_path)) {
            throw new RuntimeException('File surat tidak ditemukan.');
        }

        $content = $disk->get($letter->file_path);

        if (! is_string($content) || $content === '') {
            throw new RuntimeException('File surat kosong.');
        }

        // PDF asli langsung dikembalikan.
        if (str_starts_with($content, '%PDF-')) {
            return $content;
        }

        $info = @getimagesizefromstring($content);

        if ($info === false) {
            throw new RuntimeException('File surat bukan gambar yang dapat dibaca.');
        }

        [$width, $height, $type] = $info;

        if ($width < 1 || $height < 1 || $width * $height > 6000000) {
            throw new RuntimeException(
                'Resolusi gambar terlalu besar. Gunakan gambar maksimal 6 megapiksel.'
            );
        }

        if ($type === IMAGETYPE_JPEG) {
            $channels = $info['channels'] ?? 3;

            if (! in_array($channels, [1, 3], true)) {
                throw new RuntimeException('JPEG CMYK belum didukung.');
            }

            return $this->buildPdf(
                $width,
                $height,
                $content,
                'DCTDecode',
                $channels === 1 ? 'DeviceGray' : 'DeviceRGB'
            );
        }

        if ($type === IMAGETYPE_PNG) {
            return $this->pngToPdf($content);
        }

        throw new RuntimeException(
            'Format yang didukung adalah PDF, JPG, JPEG, dan PNG.'
        );
    }

    private function pngToPdf(string $png): string
    {
        if (! function_exists('gzuncompress') || ! function_exists('gzcompress')) {
            throw new RuntimeException('Ekstensi PHP zlib diperlukan.');
        }

        $position = 8;
        $length = strlen($png);

        $width = 0;
        $height = 0;
        $depth = 0;
        $colorType = 0;
        $interlace = 0;

        $compressed = '';
        $palette = '';
        $transparency = '';

        while ($position + 12 <= $length) {
            $chunkLength = unpack(
                'N',
                substr($png, $position, 4)
            )[1];

            $chunkType = substr($png, $position + 4, 4);

            if ($chunkLength > $length - $position - 12) {
                throw new RuntimeException('Struktur PNG tidak valid.');
            }

            $data = substr($png, $position + 8, $chunkLength);
            $position += $chunkLength + 12;

            switch ($chunkType) {
                case 'IHDR':
                    if (strlen($data) !== 13) {
                        throw new RuntimeException('Header PNG tidak valid.');
                    }

                    $header = unpack(
                        'Nwidth/Nheight/Cdepth/Ccolor/Ccompression/Cfilter/Cinterlace',
                        $data
                    );

                    $width = $header['width'];
                    $height = $header['height'];
                    $depth = $header['depth'];
                    $colorType = $header['color'];
                    $interlace = $header['interlace'];

                    if ($header['compression'] !== 0 || $header['filter'] !== 0) {
                        throw new RuntimeException('Kompresi PNG tidak didukung.');
                    }
                    break;

                case 'PLTE':
                    $palette = $data;
                    break;

                case 'tRNS':
                    $transparency = $data;
                    break;

                case 'IDAT':
                    $compressed .= $data;
                    break;

                case 'IEND':
                    break 2;
            }
        }

        if ($depth !== 8 || $interlace !== 0) {
            throw new RuntimeException(
                'PNG harus 8-bit non-interlaced. Simpan ulang gambar dengan format tersebut.'
            );
        }

        if ($width < 1 || $height < 1 || $width * $height > 6000000) {
            throw new RuntimeException('Ukuran PNG tidak didukung.');
        }

        $channels = match ($colorType) {
            0 => 1,
            2 => 3,
            3 => 1,
            4 => 2,
            6 => 4,
            default => throw new RuntimeException('Jenis warna PNG tidak didukung.'),
        };

        $stride = $width * $channels;
        $expected = ($stride + 1) * $height;

        $raw = @gzuncompress($compressed, $expected);

        if ($raw === false || strlen($raw) !== $expected) {
            throw new RuntimeException('Data gambar PNG tidak valid.');
        }

        $previous = str_repeat("\0", $stride);
        $offset = 0;

        $rgb = '';
        $alpha = '';
        $hasAlpha = false;

        $transparentGray = strlen($transparency) >= 2 && $colorType === 0
            ? unpack('n', substr($transparency, 0, 2))[1]
            : null;

        $transparentRgb = strlen($transparency) >= 6 && $colorType === 2
            ? array_values(unpack('n3', substr($transparency, 0, 6)))
            : null;

        for ($y = 0; $y < $height; $y++) {
            $filter = ord($raw[$offset++]);
            $row = substr($raw, $offset, $stride);
            $offset += $stride;

            if ($filter > 4) {
                throw new RuntimeException('Filter PNG tidak didukung.');
            }

            for ($x = 0; $x < $stride; $x++) {
                $value = ord($row[$x]);

                $left = $x >= $channels
                    ? ord($row[$x - $channels])
                    : 0;

                $up = ord($previous[$x]);

                $upperLeft = $x >= $channels
                    ? ord($previous[$x - $channels])
                    : 0;

                $predictor = match ($filter) {
                    0 => 0,
                    1 => $left,
                    2 => $up,
                    3 => intdiv($left + $up, 2),
                    4 => $this->paeth($left, $up, $upperLeft),
                };

                $row[$x] = chr(($value + $predictor) & 255);
            }

            for ($x = 0; $x < $stride; $x += $channels) {
                $a = 255;

                switch ($colorType) {
                    case 0:
                        $r = $g = $b = ord($row[$x]);

                        if ($transparentGray !== null && $r === $transparentGray) {
                            $a = 0;
                        }
                        break;

                    case 2:
                        $r = ord($row[$x]);
                        $g = ord($row[$x + 1]);
                        $b = ord($row[$x + 2]);

                        if ($transparentRgb === [$r, $g, $b]) {
                            $a = 0;
                        }
                        break;

                    case 3:
                        $index = ord($row[$x]);
                        $p = $index * 3;

                        if ($p + 2 >= strlen($palette)) {
                            throw new RuntimeException('Palet PNG tidak valid.');
                        }

                        $r = ord($palette[$p]);
                        $g = ord($palette[$p + 1]);
                        $b = ord($palette[$p + 2]);

                        if ($index < strlen($transparency)) {
                            $a = ord($transparency[$index]);
                        }
                        break;

                    case 4:
                        $r = $g = $b = ord($row[$x]);
                        $a = ord($row[$x + 1]);
                        break;

                    case 6:
                        $r = ord($row[$x]);
                        $g = ord($row[$x + 1]);
                        $b = ord($row[$x + 2]);
                        $a = ord($row[$x + 3]);
                        break;
                }

                $rgb .= chr($r).chr($g).chr($b);
                $alpha .= chr($a);

                if ($a !== 255) {
                    $hasAlpha = true;
                }
            }

            $previous = $row;
        }

        $imageData = gzcompress($rgb);

        $alphaData = $hasAlpha
            ? gzcompress($alpha)
            : null;

        if ($imageData === false || $alphaData === false) {
            throw new RuntimeException('Kompresi gambar gagal.');
        }

        return $this->buildPdf(
            $width,
            $height,
            $imageData,
            'FlateDecode',
            'DeviceRGB',
            $alphaData
        );
    }

    private function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;

        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        if ($pa <= $pb && $pa <= $pc) {
            return $a;
        }

        return $pb <= $pc ? $b : $c;
    }

    private function buildPdf(
        int $width,
        int $height,
        string $image,
        string $filter,
        string $colorSpace,
        ?string $alpha = null
    ): string {
        $landscape = $width > $height;

        $pageWidth = $landscape ? 842.0 : 595.0;
        $pageHeight = $landscape ? 595.0 : 842.0;

        // Pertahankan proporsi scan surat.
        $scale = min(
            ($pageWidth - 24) / $width,
            ($pageHeight - 24) / $height
        );

        $drawWidth = $width * $scale;
        $drawHeight = $height * $scale;

        $x = ($pageWidth - $drawWidth) / 2;
        $y = ($pageHeight - $drawHeight) / 2;

        $number = fn (float $value): string =>
            number_format($value, 3, '.', '');

        $w = $number($drawWidth);
        $h = $number($drawHeight);
        $px = $number($x);
        $py = $number($y);

        $stream = "q\n{$w} 0 0 {$h} {$px} {$py} cm\n/Im0 Do\nQ";

        $maskRef = $alpha !== null ? ' /SMask 6 0 R' : '';

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',

            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',

            3 => "<< /Type /Page /Parent 2 0 R
                /MediaBox [0 0 {$pageWidth} {$pageHeight}]
                /Resources << /XObject << /Im0 5 0 R >> >>
                /Contents 4 0 R >>",

            4 => $this->pdfStream('', $stream),

            5 => $this->pdfStream(
                "/Type /XObject /Subtype /Image
                 /Width {$width} /Height {$height}
                 /ColorSpace /{$colorSpace}
                 /BitsPerComponent 8
                 /Filter /{$filter}{$maskRef}",
                $image
            ),
        ];

        if ($alpha !== null) {
            $objects[6] = $this->pdfStream(
                "/Type /XObject /Subtype /Image
                 /Width {$width} /Height {$height}
                 /ColorSpace /DeviceGray
                 /BitsPerComponent 8
                 /Filter /FlateDecode",
                $alpha
            );
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $size = count($objects) + 1;

        $pdf .= "xref\n0 {$size}\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }

    private function pdfStream(string $dictionary, string $content): string
    {
        $length = strlen($content);

        return "<< {$dictionary} /Length {$length} >>\n"
            ."stream\n"
            .$content
            ."\nendstream";
    }
}