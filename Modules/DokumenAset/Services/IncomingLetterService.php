<?php

namespace Modules\DokumenAset\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\IncomingLetter;
use RuntimeException;
use Throwable;

class IncomingLetterService
{
    public const DISK = 'local';
    public const DIRECTORY = 'incoming-letters';

    public function store(array $data, UploadedFile $file, User $user): IncomingLetter
    {
        $path = Storage::disk(self::DISK)->putFile(self::DIRECTORY, $file);

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan file surat.');
        }

        try {
            return DB::transaction(function () use ($data, $file, $user, $path) {
                $letter = IncomingLetter::create([
                    'letter_number' => $data['letter_number'],
                    'received_date' => $data['received_date'],
                    'sender'        => $data['sender'],
                    'subject'       => $data['subject'],
                    'category'      => $data['category'],
                    'status'        => IncomingLetter::STATUS_TERCATAT,
                    'file_path'     => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'uploaded_by'   => $user->id,
                ]);

                $letter->histories()->create([
                    'user_id'     => $user->id,
                    'action'      => 'created',
                    'description' => "Surat masuk dicatat: {$letter->letter_number}",
                ]);

                return $letter;
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }
    }

    /** Ubah status penyelesaian dan catat ke riwayat (FR-08). */
    public function updateStatus(IncomingLetter $letter, string $status, User $user): IncomingLetter
    {
        if ($letter->status === $status) {
            return $letter;
        }

        DB::transaction(function () use ($letter, $status, $user) {
            $old = $letter->status;

            $letter->update([
                'status'            => $status,
                'status_changed_by' => $user->id,
                'status_changed_at' => now(),
            ]);

            $letter->histories()->create([
                'user_id'     => $user->id,
                'action'      => 'status_updated',
                'description' => "Status surat masuk: {$old} -> {$status}",
            ]);
        });

        return $letter->refresh();
    }
}