<?php

namespace Modules\SuratKeluar\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterTemplate extends Model
{
    protected $table = 'letter_templates';

    protected $fillable = [
        'letter_type_id',
        'name',
        'default_subject',
        'file_path',
        'original_filename',
        'variables',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'variables'  => 'array',
    ];

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'letter_type_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function outgoingLetters(): HasMany
    {
        return $this->hasMany(\Modules\SuratKeluar\Models\OutgoingLetter::class, 'letter_template_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getVariablesList(): array
    {
        return $this->variables ?? [];
    }
}
