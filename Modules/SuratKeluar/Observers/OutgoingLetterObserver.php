<?php

namespace Modules\SuratKeluar\Observers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\SharedCore\Services\NotificationService;
use Modules\SuratKeluar\Models\LetterApprovalLog;
use Modules\SuratKeluar\Models\OutgoingLetter;

class OutgoingLetterObserver
{
    public function updated(OutgoingLetter $letter): void
    {
        if (! $letter->wasChanged('status')) {
            return;
        }

        $fromStatus = (string) $letter->getOriginal('status');
        $toStatus = (string) $letter->status;
        $numberLabel = $letter->letter_number ?: '(tanpa nomor)';

        if ($toStatus === 'pending_approval') {
            $isResubmit = $fromStatus === 'revision_needed';
            $actorId = Auth::id() ?? $letter->created_by;

            if ($actorId !== null) {
                LetterApprovalLog::create([
                    'outgoing_letter_id' => $letter->id,
                    'user_id'            => $actorId,
                    'action'             => $isResubmit ? 'resubmitted' : 'submitted',
                    'from_status'        => $fromStatus ?: null,
                    'to_status'          => 'pending_approval',
                    'notes'              => $isResubmit
                        ? 'Draf hasil revisi diajukan ulang ke Ketua PD.'
                        : 'Draf surat diajukan untuk persetujuan Ketua PD.',
                    'created_at'         => now(),
                ]);
            }

            NotificationService::sendToRole(
                'ketua',
                'surat_pending',
                ($isResubmit ? 'Perbaikan surat ' : 'Draf surat baru ')
                ."{$numberLabel} (\"{$letter->subject}\") menunggu persetujuan Anda.",
                route('surat-keluar.persetujuan.show', $letter, false),
                [
                    'title'              => $isResubmit ? 'Perbaikan Surat Diajukan Ulang' : 'Draf Surat Menunggu Persetujuan',
                    'outgoing_letter_id' => $letter->id,
                    'letter_number'      => $letter->letter_number,
                ]
            );

            return;
        }

        $creator = $letter->createdBy;
        if (! $creator) {
            return;
        }

        if ($toStatus === 'approved') {
            NotificationService::send(
                $creator,
                'surat_approved',
                "Surat {$numberLabel} (\"{$letter->subject}\") telah disetujui oleh Ketua PD.",
                route('surat-keluar.draf.show', $letter, false),
                [
                    'title'              => 'Surat Keluar Disetujui',
                    'outgoing_letter_id' => $letter->id,
                    'letter_number'      => $letter->letter_number,
                ]
            );
        } elseif ($toStatus === 'revision_needed') {
            $noteExcerpt = filled($letter->revision_note)
                ? ' Catatan: '.Str::limit((string) $letter->revision_note, 120)
                : '';

            NotificationService::send(
                $creator,
                'surat_revision_needed',
                "Surat {$numberLabel} (\"{$letter->subject}\") diminta revisi oleh Ketua PD.{$noteExcerpt}",
                route('surat-keluar.draf.show', $letter, false),
                [
                    'title'              => 'Surat Keluar Perlu Revisi',
                    'outgoing_letter_id' => $letter->id,
                    'letter_number'      => $letter->letter_number,
                ]
            );
        }
    }
}
