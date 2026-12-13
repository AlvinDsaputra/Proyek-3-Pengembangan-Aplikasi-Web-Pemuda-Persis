<?php

namespace Modules\SuratKeluar\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\SuratKeluar\Models\LetterNumberSequence;
use Modules\SuratKeluar\Models\OutgoingLetter;

class LetterNumberService
{
    public const SENDER_CODE = 'I.2';

    private const ROMAN_MONTHS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    /**
     * Tetapkan nomor urut (dengan row locking) dan format nomor surat I.2 pada surat keluar.
     */
    public function assignNumber(OutgoingLetter $letter): OutgoingLetter
    {
        $this->ensureRequiredAttributes($letter);

        return DB::transaction(function () use ($letter) {
            if ($letter->sequence_number === null) {
                $letter->sequence_number = LetterNumberSequence::nextNumber(
                    $letter->organizational_period_id,
                    $letter->letter_date->year
                );
            }

            return $this->applyFormattedNumber($letter);
        });
    }

    /**
     * Perbarui format nomor surat ketika jenis, kode tujuan, atau tanggal draf diubah
     * tanpa mengambil nomor urut baru.
     */
    public function refreshFormattedNumber(OutgoingLetter $letter): OutgoingLetter
    {
        if ($letter->sequence_number === null) {
            return $this->assignNumber($letter);
        }

        $this->ensureRequiredAttributes($letter);

        return DB::transaction(fn () => $this->applyFormattedNumber($letter));
    }

    /**
     * Format resmi: {nomor_urut}/I.2/{kode_tujuan}-{kode_jenis}/{bulan_romawi}/{tahun}.
     */
    public function format(int $sequenceNumber, OutgoingLetter $letter): string
    {
        $letter->load(['letterType', 'letterDestinationCode']);

        $typeCode = $letter->letterType?->code;
        $destCode = $letter->letterDestinationCode?->code;

        if (! $typeCode || ! $destCode) {
            throw new InvalidArgumentException('Jenis surat dan kode tujuan wajib tersedia untuk membentuk nomor surat.');
        }

        $seqFormatted = str_pad((string) $sequenceNumber, 3, '0', STR_PAD_LEFT);
        $romanMonth = self::ROMAN_MONTHS[$letter->letter_date->month];
        $year = $letter->letter_date->year;

        return "{$seqFormatted}/".self::SENDER_CODE."/{$destCode}-{$typeCode}/{$romanMonth}/{$year}";
    }

    private function applyFormattedNumber(OutgoingLetter $letter): OutgoingLetter
    {
        $letterNumber = $this->format($letter->sequence_number, $letter);

        $vars = $letter->variables_data ?? [];
        $vars['nomor_surat'] = $letterNumber;

        $letter->letter_number = $letterNumber;
        $letter->variables_data = $vars;
        $letter->save();

        return $letter;
    }

    private function ensureRequiredAttributes(OutgoingLetter $letter): void
    {
        if (! $letter->organizational_period_id) {
            throw new InvalidArgumentException('Periode kepengurusan aktif wajib tersedia sebelum membuat nomor surat.');
        }
        if (! $letter->letter_type_id || ! $letter->letter_destination_code_id) {
            throw new InvalidArgumentException('Jenis surat dan kode tujuan surat wajib dipilih untuk penomoran otomatis.');
        }
        if (! $letter->letter_date) {
            throw new InvalidArgumentException('Tanggal surat wajib diisi untuk penomoran otomatis.');
        }
    }
}
