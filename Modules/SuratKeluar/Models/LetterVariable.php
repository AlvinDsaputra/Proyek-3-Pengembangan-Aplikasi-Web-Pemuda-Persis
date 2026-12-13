<?php

namespace Modules\SuratKeluar\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\SuratKeluar\Services\LetterDate;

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
        'hari_tanggal' => 'Hari & tanggal (Masehi/Hijriah)',
    ];

    /** Tipe input yang diisi lewat kalender; disimpan sebagai Y-m-d. */
    public const DATE_INPUT_TYPES = ['date', 'hari_tanggal'];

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

    public function isDateInput(): bool
    {
        return in_array($this->input_type, self::DATE_INPUT_TYPES, true);
    }

    /**
     * Teks yang masuk ke surat. Isian kalender disimpan sebagai Y-m-d lalu
     * diformat di sini, mis. "Ahad, 27 September 2026 M/16 Rabiul Akhir 1448 H".
     */
    public function displayValue(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        // Data lama yang masih berupa teks bebas ditampilkan apa adanya
        if (! $this->isDateInput() || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        return $this->input_type === 'hari_tanggal'
            ? LetterDate::dayDateText($value)
            : LetterDate::masehiText($value);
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
