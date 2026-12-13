<?php

namespace Modules\SuratKeluar\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Modules\SharedCore\Models\OrganizationalPeriod;

class LetterNumberSequence extends Model
{
    protected $table = 'letter_number_sequences';

    protected $fillable = [
        'organizational_period_id',
        'letter_type_id',
        'year',
        'last_number',
    ];

    public function organizationalPeriod(): BelongsTo
    {
        return $this->belongsTo(OrganizationalPeriod::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /**
     * Atomically increment and return next sequence number for given organizational period.
     */
    public static function nextNumber(int $periodId, ?int $year = null): int
    {
        return DB::transaction(function () use ($periodId, $year) {
            // Kunci baris periode agar pembuatan baris sequence pertama tetap aman dari race condition
            OrganizationalPeriod::where('id', $periodId)->lockForUpdate()->first();

            $seq = static::lockForUpdate()
                ->where('organizational_period_id', $periodId)
                ->first();

            if (! $seq) {
                static::create([
                    'organizational_period_id' => $periodId,
                    'year' => $year ?? (int) date('Y'),
                    'last_number' => 1,
                ]);

                return 1;
            }

            $seq->increment('last_number');

            return (int) $seq->fresh()->last_number;
        });
    }
}
