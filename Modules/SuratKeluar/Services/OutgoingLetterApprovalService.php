<?php

namespace Modules\SuratKeluar\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\SharedCore\Services\AuditLogService;
use Modules\SuratKeluar\Models\LetterApprovalLog;
use Modules\SuratKeluar\Models\OutgoingLetter;

class OutgoingLetterApprovalService
{
    public function approve(OutgoingLetter $letter, User $ketua, ?string $notes = null): OutgoingLetter
    {
        return DB::transaction(function () use ($letter, $ketua, $notes): OutgoingLetter {
            $locked = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);

            if (! $locked->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya surat berstatus Menunggu Persetujuan yang dapat disetujui.',
                ]);
            }

            $fromStatus = $locked->status;
            $cleanNote = filled($notes) ? trim($notes) : null;

            // Nomor surat resmi tetap dipertahankan sesuai BR-01 & AC-06.
            $locked->update([
                'status'        => 'approved',
                'approved_by'   => $ketua->id,
                'approved_at'   => now(),
                'revision_note' => null,
            ]);

            LetterApprovalLog::create([
                'outgoing_letter_id' => $locked->id,
                'user_id'            => $ketua->id,
                'action'             => 'approved',
                'from_status'        => $fromStatus,
                'to_status'          => 'approved',
                'notes'              => $cleanNote,
                'created_at'         => now(),
            ]);

            AuditLogService::record(
                $ketua,
                'approved_outgoing_letter',
                'SuratKeluar',
                $locked,
                [
                    'before' => ['status' => $fromStatus],
                    'after'  => [
                        'status'        => 'approved',
                        'letter_number' => $locked->letter_number,
                    ],
                ]
            );

            return $locked->fresh();
        });
    }

    public function requestRevision(OutgoingLetter $letter, User $ketua, string $revisionNote): OutgoingLetter
    {
        return DB::transaction(function () use ($letter, $ketua, $revisionNote): OutgoingLetter {
            $locked = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);

            if (! $locked->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya surat berstatus Menunggu Persetujuan yang dapat diminta revisi.',
                ]);
            }

            $fromStatus = $locked->status;
            $cleanNote = trim($revisionNote);

            // Nomor surat resmi tetap dipertahankan saat revisi sesuai BR-01 & AC-07.
            $locked->update([
                'status'        => 'revision_needed',
                'revision_note' => $cleanNote,
            ]);

            LetterApprovalLog::create([
                'outgoing_letter_id' => $locked->id,
                'user_id'            => $ketua->id,
                'action'             => 'revision_requested',
                'from_status'        => $fromStatus,
                'to_status'          => 'revision_needed',
                'notes'              => $cleanNote,
                'created_at'         => now(),
            ]);

            AuditLogService::record(
                $ketua,
                'requested_outgoing_letter_revision',
                'SuratKeluar',
                $locked,
                [
                    'before' => ['status' => $fromStatus],
                    'after'  => [
                        'status'        => 'revision_needed',
                        'revision_note' => $cleanNote,
                    ],
                ]
            );

            return $locked->fresh();
        });
    }
}
