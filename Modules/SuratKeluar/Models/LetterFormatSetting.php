<?php

namespace Modules\SuratKeluar\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterFormatSetting extends Model
{
    protected $table = 'letter_format_settings';

    protected $fillable = [
        'font_family',
        'font_size_pt',
        'line_spacing',
        'margin_top_mm',
        'margin_bottom_mm',
        'margin_left_mm',
        'margin_right_mm',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'line_spacing' => 'float',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by');
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->latest()->first();
    }
}
