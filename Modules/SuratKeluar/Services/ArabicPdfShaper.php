<?php

namespace Modules\SuratKeluar\Services;

/**
 * Perangkai huruf Arab (contextual glyph shaping + visual RTL reversal) khusus DomPDF.
 *
 * DomPDF tidak melakukan bidi/shaping huruf Arab secara otomatis sehingga karakter Arab
 * terputus dan terbalik. Kelas ini mengubah huruf Arab menjadi Unicode Presentation Forms-B
 * (dengan mempertahankan harakat pada huruf induknya) lalu membalik urutan visual RTL.
 */
class ArabicPdfShaper
{
    /**
     * Peta huruf Arab => [isolated, final, initial, medial].
     * Nilai null pada initial/medial menandakan huruf hanya menyambung ke kanan (sebelumnya).
     *
     * @var array<string, array{0: string, 1: ?string, 2: ?string, 3: ?string}>
     */
    private const GLYPH_MAP = [
        "\u{0621}" => ["\u{FE80}", null, null, null],                     // ء
        "\u{0622}" => ["\u{FE81}", "\u{FE82}", null, null],               // آ
        "\u{0623}" => ["\u{FE83}", "\u{FE84}", null, null],               // أ
        "\u{0624}" => ["\u{FE85}", "\u{FE86}", null, null],               // ؤ
        "\u{0625}" => ["\u{FE87}", "\u{FE88}", null, null],               // إ
        "\u{0626}" => ["\u{FE89}", "\u{FE8A}", "\u{FE8B}", "\u{FE8C}"],   // ئ
        "\u{0627}" => ["\u{FE8D}", "\u{FE8E}", null, null],               // ا
        "\u{0628}" => ["\u{FE8F}", "\u{FE90}", "\u{FE91}", "\u{FE92}"],   // ب
        "\u{0629}" => ["\u{FE93}", "\u{FE94}", null, null],               // ة
        "\u{062A}" => ["\u{FE95}", "\u{FE96}", "\u{FE97}", "\u{FE98}"],   // ت
        "\u{062B}" => ["\u{FE99}", "\u{FE9A}", "\u{FE9B}", "\u{FE9C}"],   // ث
        "\u{062C}" => ["\u{FE9D}", "\u{FE9E}", "\u{FE9F}", "\u{FEA0}"],   // ج
        "\u{062D}" => ["\u{FEA1}", "\u{FEA2}", "\u{FEA3}", "\u{FEA4}"],   // ح
        "\u{062E}" => ["\u{FEA5}", "\u{FEA6}", "\u{FEA7}", "\u{FEA8}"],   // خ
        "\u{062F}" => ["\u{FEA9}", "\u{FEAA}", null, null],               // د
        "\u{0630}" => ["\u{FEAB}", "\u{FEAC}", null, null],               // ذ
        "\u{0631}" => ["\u{FEAD}", "\u{FEAE}", null, null],               // ر
        "\u{0632}" => ["\u{FEAF}", "\u{FEB0}", null, null],               // ز
        "\u{0633}" => ["\u{FEB1}", "\u{FEB2}", "\u{FEB3}", "\u{FEB4}"],   // س
        "\u{0634}" => ["\u{FEB5}", "\u{FEB6}", "\u{FEB7}", "\u{FEB8}"],   // ش
        "\u{0635}" => ["\u{FEB9}", "\u{FEBA}", "\u{FEBB}", "\u{FEBC}"],   // ص
        "\u{0636}" => ["\u{FEBD}", "\u{FEBE}", "\u{FEBF}", "\u{FEC0}"],   // ض
        "\u{0637}" => ["\u{FEC1}", "\u{FEC2}", "\u{FEC3}", "\u{FEC4}"],   // ط
        "\u{0638}" => ["\u{FEC5}", "\u{FEC6}", "\u{FEC7}", "\u{FEC8}"],   // ظ
        "\u{0639}" => ["\u{FEC9}", "\u{FECA}", "\u{FECB}", "\u{FECC}"],   // ع
        "\u{063A}" => ["\u{FECD}", "\u{FECE}", "\u{FECF}", "\u{FED0}"],   // غ
        "\u{0640}" => ["\u{0640}", "\u{0640}", "\u{0640}", "\u{0640}"],   // ـ tatweel
        "\u{0641}" => ["\u{FED1}", "\u{FED2}", "\u{FED3}", "\u{FED4}"],   // ف
        "\u{0642}" => ["\u{FED5}", "\u{FED6}", "\u{FED7}", "\u{FED8}"],   // ق
        "\u{0643}" => ["\u{FED9}", "\u{FEDA}", "\u{FEDB}", "\u{FEDC}"],   // ك
        "\u{0644}" => ["\u{FEDD}", "\u{FEDE}", "\u{FEDF}", "\u{FEE0}"],   // ل
        "\u{0645}" => ["\u{FEE1}", "\u{FEE2}", "\u{FEE3}", "\u{FEE4}"],   // م
        "\u{0646}" => ["\u{FEE5}", "\u{FEE6}", "\u{FEE7}", "\u{FEE8}"],   // ن
        "\u{0647}" => ["\u{FEE9}", "\u{FEEA}", "\u{FEEB}", "\u{FEEC}"],   // ه
        "\u{0648}" => ["\u{FEED}", "\u{FEEE}", null, null],               // و
        "\u{0649}" => ["\u{FEEF}", "\u{FEF0}", null, null],               // ى
        "\u{064A}" => ["\u{FEF1}", "\u{FEF2}", "\u{FEF3}", "\u{FEF4}"],   // ي
    ];

    /**
     * Ligatur wajib Lam-Alif => [isolated, final].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const LAM_ALIF = [
        "\u{0622}" => ["\u{FEF5}", "\u{FEF6}"], // لآ
        "\u{0623}" => ["\u{FEF7}", "\u{FEF8}"], // لأ
        "\u{0625}" => ["\u{FEF9}", "\u{FEFA}"], // لإ
        "\u{0627}" => ["\u{FEFB}", "\u{FEFC}"], // لا
    ];

    public static function shape(string $text): string
    {
        if (preg_match('/\p{Arabic}/u', $text) !== 1) {
            return $text;
        }

        // Proses tiap segmen Arab (beserta spasi & tanda baca di antaranya) secara terpisah
        return (string) preg_replace_callback(
            '/[\p{Arabic}\x{064B}-\x{065F}\x{0670}]+(?:[\s\p{P}\p{Arabic}\x{064B}-\x{065F}\x{0670}]*[\p{Arabic}\x{064B}-\x{065F}\x{0670}]+)*/u',
            static fn (array $m): string => self::shapeArabicSegment($m[0]),
            $text
        );
    }

    private static function shapeArabicSegment(string $segment): string
    {
        $chars = preg_split('//u', $segment, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($chars) || $chars === []) {
            return $segment;
        }

        // Kelompokkan tiap huruf dasar bersama harakat/diakritik yang mengikutinya
        $tokens = [];
        foreach ($chars as $ch) {
            if (self::isDiacritic($ch) && $tokens !== []) {
                $tokens[count($tokens) - 1]['marks'] .= $ch;
            } else {
                $tokens[] = ['base' => $ch, 'marks' => ''];
            }
        }

        // Gabungkan ligatur wajib Lam + Alif sebelum penentuan bentuk kontekstual
        $merged = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $curr = $tokens[$i];
            if ($curr['base'] === "\u{0644}" && $i + 1 < $count && isset(self::LAM_ALIF[$tokens[$i + 1]['base']])) {
                $next = $tokens[$i + 1];
                $merged[] = [
                    'base'     => 'LA:'.$next['base'],
                    'marks'    => $curr['marks'].$next['marks'],
                    'isLamAlif' => true,
                    'alifChar' => $next['base'],
                ];
                $i++;
            } else {
                $merged[] = [
                    'base'      => $curr['base'],
                    'marks'     => $curr['marks'],
                    'isLamAlif' => false,
                    'alifChar'  => null,
                ];
            }
        }

        $clusters = [];
        $mCount = count($merged);
        for ($i = 0; $i < $mCount; $i++) {
            $item = $merged[$i];
            $prevConnectsLeft = $i > 0 && self::connectsLeft($merged[$i - 1]);
            $nextConnectsRight = $i + 1 < $mCount && self::connectsRight($merged[$i + 1]);

            if ($item['isLamAlif']) {
                $forms = self::LAM_ALIF[$item['alifChar']];
                $glyph = $prevConnectsLeft ? $forms[1] : $forms[0];
                $clusters[] = $glyph.$item['marks'];
                continue;
            }

            $base = $item['base'];
            if (! isset(self::GLYPH_MAP[$base])) {
                $clusters[] = $base.$item['marks'];
                continue;
            }

            [$isolated, $final, $initial, $medial] = self::GLYPH_MAP[$base];

            if ($prevConnectsLeft && $nextConnectsRight && $medial !== null) {
                $glyph = $medial;
            } elseif ($prevConnectsLeft && $final !== null) {
                $glyph = $final;
            } elseif ($nextConnectsRight && $initial !== null) {
                $glyph = $initial;
            } else {
                $glyph = $isolated;
            }

            $clusters[] = $glyph.$item['marks'];
        }

        return implode('', array_reverse($clusters));
    }

    private static function isDiacritic(string $ch): bool
    {
        return preg_match('/^[\x{064B}-\x{065F}\x{0670}]$/u', $ch) === 1;
    }

    /** @param array{base: string, isLamAlif: bool} $item */
    private static function connectsLeft(array $item): bool
    {
        if ($item['isLamAlif']) {
            return false;
        }

        return isset(self::GLYPH_MAP[$item['base']]) && self::GLYPH_MAP[$item['base']][2] !== null;
    }

    /** @param array{base: string, isLamAlif: bool} $item */
    private static function connectsRight(array $item): bool
    {
        if ($item['isLamAlif']) {
            return true;
        }

        return isset(self::GLYPH_MAP[$item['base']]) && self::GLYPH_MAP[$item['base']][1] !== null;
    }
}
