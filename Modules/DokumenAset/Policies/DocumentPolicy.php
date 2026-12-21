<?php

namespace Modules\DokumenAset\Policies;

use App\Models\User;
use Modules\DokumenAset\Models\Document;

class DocumentPolicy{
    // boleh ngubah: punya izin, penggugahnya sendiri, dan belum diarsipkan
    public function update(User $user, Document $document): bool {
        return $user->hasPermission('dokumen.edit')
            && $this->milikSendiri($user, $document)
            && ! $this->diarsipkan($document);
    }
    public function archive(User $user, Document $document): bool {
        return $user->hasPermission('dokumen.delete')
            && $this->milikSendiri($user, $document)
            && ! $this->diarsipkan($document);
    }
    public function restore(User $user, Document $document): bool {
        return $user->hasPermission('dokumen.delete')
            && $this->milikSendiri($user, $document)
            && $this->diarsipkan($document);
    }
    public function report(User $user): bool {
        return $user->hasPermission('dokumen.report');
    }
    private function milikSendiri(User $user, Document $document): bool {
        return (int) $document->uploaded_by === (int) $user->id;
    }
    // atur publik/privat
    public function setVisibility(User $user, Document $document): bool {
        return $user->hasPermission('dokumen.set-visibility')
            && ! $this->diarsipkan($document);
    }
    private function diarsipkan(Document $document): bool {
        return $document->status === Document::STATUS_DIARSIPKAN;
    }
}
