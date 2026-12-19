<?php

namespace Modules\DokumenAset\Policies;

use App\Models\User;
use Modules\DokumenAset\Models\Document;

class DocumentPolicy{
    // boleh ngubah: punya izin, penggugahnya sendiri, dan belum dihapus
    public function update(User $user, Document $document): bool {
        return $user->hasPermission('dokumen.edit')
            && $this->milikSendiri($user, $document)
            && $document->status !== Document::STATUS_DIHAPUS;
    }
    public function delete(User $user, Document $document): bool {
        return $user->hasPermission('dokumen.delete')
            && $this->milikSendiri($user, $document)
            && $document->status !== Document::STATUS_DIHAPUS;
    }
    private function milikSendiri(User $user, Document $document): bool {
        return (int) $document->uploaded_by === (int) $user->id;
    }
    // atur publik/privat
    public function setVisibility(User $user, Document $document): bool {
        return $user->hasPermission('dokumen.set-visibility')
            && $document->status !== Document::STATUS_DIHAPUS;
    }
}
