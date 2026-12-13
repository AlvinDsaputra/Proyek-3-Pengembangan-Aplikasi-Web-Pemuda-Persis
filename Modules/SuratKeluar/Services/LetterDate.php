<?php

namespace Modules\SuratKeluar\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modules\SuratKeluar\Models\HijriMonth;

/**
 * Format tanggal pada surat PD Pemuda Persis: nama hari ("Ahad", "Jum'at"),
 * tanggal Masehi, dan tanggal Hijriah dari tabel Kalender Hijriah.
 */
final class LetterDate
{
    /** Indeks mengikuti Carbon::dayOfWeek (0 = Minggu). */
    public const DAY_NAMES = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];

    public const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * Tanggal Hijriah. `estimated` bernilai true bila tanggal berada di luar
     * jangkauan tabel Kalender Hijriah sehingga dihitung dengan rumus pendekatan.
     *
     * @return array{day: int, month: int, year: int, month_name: string, estimated: bool}
     */
    public static function hijri(CarbonInterface|string $date): array
    {
        $date = self::normalize($date);

        $month = HijriMonth::where('starts_on', '<=', $date->toDateString())->orderByDesc('starts_on')->first();
        $hasNext = $month && HijriMonth::where('starts_on', '>', $date->toDateString())->exists();

        if ($month && $hasNext) {
            return [
                'day'        => (int) $month->starts_on->diffInDays($date) + 1,
                'month'      => $month->hijri_month,
                'year'       => $month->hijri_year,
                'month_name' => $month->monthName(),
                'estimated'  => false,
            ];
        }

        [$year, $monthNumber, $day] = self::tabularHijri($date);

        return [
            'day'        => $day,
            'month'      => $monthNumber,
            'year'       => $year,
            'month_name' => HijriMonth::MONTH_NAMES[$monthNumber],
            'estimated'  => true,
        ];
    }

    /** Contoh: "13 Rabiul Akhir 1448 H" */
    public static function hijriText(CarbonInterface|string $date): string
    {
        $h = self::hijri($date);

        return "{$h['day']} {$h['month_name']} {$h['year']} H";
    }

    /** Contoh: "24 September 2026" */
    public static function masehiText(CarbonInterface|string $date): string
    {
        $date = self::normalize($date);

        return $date->day.' '.self::MONTH_NAMES[$date->month].' '.$date->year;
    }

    /** Contoh: "Ahad" */
    public static function dayName(CarbonInterface|string $date): string
    {
        return self::DAY_NAMES[self::normalize($date)->dayOfWeek];
    }

    /** Contoh: "Ahad, 27 September 2026 M/16 Rabiul Akhir 1448 H" */
    public static function dayDateText(CarbonInterface|string $date): string
    {
        return self::dayName($date).', '.self::masehiText($date).' M/'.self::hijriText($date);
    }

    private static function normalize(CarbonInterface|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date)->startOfDay();
    }

    /** Kalender Hijriah tabular (islamic-civil); hanya cadangan di luar jangkauan tabel. */
    private static function tabularHijri(CarbonInterface $date): array
    {
        $a = intdiv(14 - $date->month, 12);
        $y = $date->year + 4800 - $a;
        $m = $date->month + 12 * $a - 3;
        $jd = $date->day + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - intdiv($y, 100) + intdiv($y, 400) - 32045;

        $l = $jd - 1948440 + 10632;
        $n = intdiv($l - 1, 10631);
        $l = $l - 10631 * $n + 354;
        $j = intdiv(10985 - $l, 5316) * intdiv(50 * $l, 17719) + intdiv($l, 5670) * intdiv(43 * $l, 15238);
        $l = $l - intdiv(30 - $j, 15) * intdiv(17719 * $j, 50) - intdiv($j, 16) * intdiv(15238 * $j, 43) + 29;
        $month = intdiv(24 * $l, 709);
        $day = $l - intdiv(709 * $month, 24);
        $year = 30 * $n + $j - 30;

        return [$year, $month, $day];
    }
}
