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
     * Atomically increment and return next sequence number for given period+year.
     */
    public static function nextNumber(int $periodId, int $year): int
    {
        return DB::transaction(function () use ($periodId, $year) {
            $seq = static::lockForUpdate()
                ->where('organizational_period_id', $periodId)
                ->where('year', $year)
                ->first();

            if (!$seq) {
                $seq = static::create([
                    'organizational_period_id' => $periodId,
                    'year'        => $year,
                    'last_number' => 1,
                ]);
                return 1;
            }

            $seq->increment('last_number');
            return $seq->fresh()->last_number;
        });
    }
}
