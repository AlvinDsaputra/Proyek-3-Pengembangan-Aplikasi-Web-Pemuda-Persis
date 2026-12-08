<?php

namespace Modules\SuratKeluar\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LetterVariable extends Model
{
    public const SOURCE_SYSTEM = 'system';
    public const SOURCE_FORM   = 'form';
    public const SOURCE_INPUT  = 'input';

    public const GROUPS = [
        'pembuka' => 'Pembuka',
        'isi'     => 'Isi',
        'penutup' => 'Penutup',
    ];

    public const SOURCES = [
        self::SOURCE_SYSTEM => 'Otomatis (sistem)',
        self::SOURCE_FORM   => 'Dari isian form',
        self::SOURCE_INPUT  => 'Diisi Sekretaris',
    ];

    public const INPUT_TYPES = [
        'text'     => 'Teks singkat',
        'textarea' => 'Teks panjang',
        'date'     => 'Tanggal',
    ];

    protected $table = 'letter_variables';

    protected $fillable = [
        'key',
        'label',
        'group',
        'source',
        'input_type',
        'placeholder',
        'max_length',
        'is_required',
    ];

    protected $casts = [
        'max_length'  => 'integer',
        'is_required' => 'boolean',
    ];

    // Placeholder di template lama yang belum terdaftar tetap bisa diisi sebagai teks biasa.
    public static function fallbackFor(string $key): self
    {
        return new self([
            'key'         => $key,
            'label'       => Str::of($key)->replace('_', ' ')->ucfirst()->toString(),
            'group'       => 'isi',
            'source'      => self::SOURCE_INPUT,
            'input_type'  => 'text',
            'is_required' => false,
        ]);
    }

    public function isInput(): bool
    {
        return $this->source === self::SOURCE_INPUT;
    }

    public function usageCount(): int
    {
        return LetterTemplate::whereJsonContains('variables', $this->key)->count();
    }

    public function displayValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($this->input_type === 'date') {
            return Carbon::parse($value)->locale('id')->translatedFormat('j F Y');
        }

        return $value;
    }

    public function toFieldArray(): array
    {
        return [
            'key'         => $this->key,
            'label'       => $this->label,
            'input_type'  => $this->input_type,
            'placeholder' => $this->placeholder,
            'max_length'  => $this->max_length,
            'is_required' => $this->is_required,
        ];
    }
}
