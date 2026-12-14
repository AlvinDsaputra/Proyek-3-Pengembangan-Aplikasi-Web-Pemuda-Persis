<?php

namespace Modules\SuratKeluar\Policies;

use App\Models\User;
use Modules\SuratKeluar\Models\OutgoingLetter;

class OutgoingLetterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('surat.view') || $user->hasPermission('surat.draft.create');
    }

    public function view(User $user, OutgoingLetter $letter): bool
    {
        if ($user->hasPermission('surat.view')) {
            return true;
        }

        return $user->hasPermission('surat.draft.create') && $letter->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('surat.draft.create');
    }

    public function update(User $user, OutgoingLetter $letter): bool
    {
        return $user->hasPermission('surat.draft.edit')
            && $letter->created_by === $user->id
            && $letter->isEditable();
    }

    public function delete(User $user, OutgoingLetter $letter): bool
    {
        return $user->hasPermission('surat.draft.delete')
            && $letter->created_by === $user->id
            && $letter->isDraft();
    }

    public function submit(User $user, OutgoingLetter $letter): bool
    {
        return $user->hasPermission('surat.draft.submit')
            && $letter->created_by === $user->id
            && $letter->isEditable();
    }

    public function viewApprovalQueue(User $user): bool
    {
        return $user->is_active !== false
            && $user->hasPermission('surat.approval.approve');
    }

    public function approve(User $user, OutgoingLetter $letter): bool
    {
        return $this->viewApprovalQueue($user) && $letter->isPendingApproval();
    }

    public function requestRevision(User $user, OutgoingLetter $letter): bool
    {
        return $this->viewApprovalQueue($user) && $letter->isPendingApproval();
    }
}
