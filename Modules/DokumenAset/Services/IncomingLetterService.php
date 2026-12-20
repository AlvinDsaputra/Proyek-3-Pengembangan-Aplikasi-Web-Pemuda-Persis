<?php

namespace Modules\DokumenAset\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\DokumenAset\Models\IncomingLetter;
use RuntimeException;
use Throwable;

class IncomingLetterService
{
    public const DISK = 'local';
    public const DIRECTORY = 'incoming-letters';

    public function store(
        array $data,
        UploadedFile $file,
        User $user
    ): IncomingLetter {
        $path = Storage::disk(self::DISK)
            ->putFile(self::DIRECTORY, $file);

        if ($path === false) {
            throw new RuntimeException(
                'Gagal menyimpan file surat.'
            );
        }

        try {
            return IncomingLetter::create([
                'letter_number' => $data['letter_number'],
                'received_date' => $data['received_date'],
                'sender' => $data['sender'],
                'subject' => $data['subject'],
                'category' => $data['category'],
                'status' => IncomingLetter::STATUS_TERCATAT,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'uploaded_by' => $user->id,
            ]);
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }
    }

    public function updateStatus(
        IncomingLetter $letter,
        string $status,
        User $user
    ): IncomingLetter {
        $transitions = [
            IncomingLetter::STATUS_TERCATAT => [
                IncomingLetter::STATUS_DITINDAKLANJUTI,
                IncomingLetter::STATUS_DIARSIPKAN,
            ],
            IncomingLetter::STATUS_DITINDAKLANJUTI => [
                IncomingLetter::STATUS_DIARSIPKAN,
            ],
            IncomingLetter::STATUS_DIARSIPKAN => [
                IncomingLetter::STATUS_TERCATAT,
            ],
        ];

        if ($letter->status === $status) {
            return $letter;
        }

        if (! in_array(
            $status,
            $transitions[$letter->status] ?? [],
            true
        )) {
            throw ValidationException::withMessages([
                'status' => 'Perubahan status surat tidak diperbolehkan.',
            ]);
        }

        $letter->update([
            'status' => $status,
            'status_changed_by' => $user->id,
            'status_changed_at' => now(),
        ]);

        return $letter->refresh();
    }

    public function updateVisibility(
        IncomingLetter $letter,
        bool $isPublic
    ): IncomingLetter {
        if ($letter->is_public === $isPublic) {
            return $letter;
        }

        $letter->update(['is_public' => $isPublic]);

        return $letter->refresh();
    }
}