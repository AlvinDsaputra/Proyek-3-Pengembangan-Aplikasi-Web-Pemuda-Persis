<?php

namespace Modules\SuratKeluar\Models;

use Illuminate\Database\Eloquent\Model;

/** Awal bulan Hijriah (tanggal 1) dalam kalender Masehi. */
class HijriMonth extends Model
{
    protected $table = 'hijri_months';

    protected $fillable = ['hijri_year', 'hijri_month', 'starts_on'];

    protected $casts = [
        'hijri_year'  => 'integer',
        'hijri_month' => 'integer',
        'starts_on'   => 'date',
    ];

    public const MONTH_NAMES = [
        1 => 'Muharram', 2 => 'Safar', 3 => 'Rabiul Awal',
        4 => 'Rabiul Akhir', 5 => 'Jumadil Awal', 6 => 'Jumadil Akhir',
        7 => 'Rajab', 8 => 'Syaban', 9 => 'Ramadan',
        10 => 'Syawal', 11 => 'Dzulqaidah', 12 => 'Dzulhijjah',
    ];

    public function monthName(): string
    {
        return self::MONTH_NAMES[$this->hijri_month];
    }

    public function previous(): ?self
    {
        return static::where('starts_on', '<', $this->starts_on)->orderByDesc('starts_on')->first();
    }

    public function next(): ?self
    {
        return static::where('starts_on', '>', $this->starts_on)->orderBy('starts_on')->first();
    }

    /** Panjang bulan (29/30 hari); null bila bulan berikutnya belum ada di tabel. */
    public function length(): ?int
    {
        $next = $this->next();

        return $next ? (int) $this->starts_on->diffInDays($next->starts_on) : null;
    }
}
