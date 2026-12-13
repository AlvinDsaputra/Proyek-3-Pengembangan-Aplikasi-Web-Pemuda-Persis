<?php

namespace Modules\SuratKeluar\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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
        'letter_type_id' => 'integer',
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

    /** Template umum: tidak terikat jenis surat tertentu. */
    public function scopeGeneral(Builder $query): Builder
    {
        return $query->whereNull('letter_type_id');
    }

    public function isGeneral(): bool
    {
        return $this->letter_type_id === null;
    }

    /**
     * Template aktif yang bisa dipakai suatu jenis surat. Template khusus jenis itu
     * diutamakan; template umum hanya dipakai bila jenis itu belum punya template aktif.
     *
     * @return Collection<int, LetterTemplate>
     */
    public static function availableFor(LetterType $letterType): Collection
    {
        $specific = $letterType->templates()->active()->orderBy('name')->get();

        return $specific->isNotEmpty()
            ? $specific
            : static::general()->active()->orderBy('name')->get();
    }

    /** Template boleh dipakai jenis surat ini bila khusus untuk jenis itu atau template umum. */
    public function isUsableFor(int $letterTypeId): bool
    {
        return $this->isGeneral() || $this->letter_type_id === $letterTypeId;
    }

    public function getVariablesList(): array
    {
        return $this->variables ?? [];
    }

    /** @return Collection<int, LetterVariable> variabel yang diisi Sekretaris, urut sesuai dokumen */
    public function inputVariableDefinitions(): Collection
    {
        $keys = $this->variables ?? [];
        $defs = LetterVariable::whereIn('key', $keys)->get()->keyBy('key');

        return collect($keys)
            ->map(fn (string $key) => $defs[$key] ?? LetterVariable::fallbackFor($key))
            ->filter(fn (LetterVariable $var) => $var->isInput())
            ->values();
    }

    public static function isValidDocx(string $filePath): bool
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return false;
        }

        $hasDocument = $zip->locateName('word/document.xml') !== false;
        $zip->close();

        return $hasDocument;
    }

    /** Isi mentah setiap {{...}} di dokumen (body, header, footer), tanpa duplikat. */
    public static function extractPlaceholdersFromDocx(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $xmlEntries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name !== false && preg_match('#^word/(document|header\d*|footer\d*)\.xml$#', $name)) {
                $content = $zip->getFromIndex($i);
                if (is_string($content) && $content !== '') {
                    $xmlEntries[] = $content;
                }
            }
        }
        $zip->close();

        if ($xmlEntries === []) {
            return [];
        }

        $found = [];
        foreach ($xmlEntries as $xml) {
            // Gabungkan semua node teks agar placeholder yang terpecah antar run tetap terdeteksi
            $dom = new \DOMDocument();
            if (! @$dom->loadXML($xml)) {
                continue;
            }

            $nodes = $dom->getElementsByTagNameNS(
                'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
                't'
            );

            $fullText = '';
            foreach ($nodes as $node) {
                $fullText .= $node->textContent;
            }

            preg_match_all('/\{\{([^{}]*)\}\}/', $fullText, $matches);
            foreach ($matches[1] as $raw) {
                $trimmed = trim($raw);
                if ($trimmed !== '') {
                    $found[] = $trimmed;
                }
            }
        }

        return array_values(array_unique($found));
    }
}
