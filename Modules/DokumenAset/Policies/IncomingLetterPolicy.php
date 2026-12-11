<?php

namespace Modules\DokumenAset\Policies;

use App\Models\User;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\IncomingLetter;

class IncomingLetterPolicy
{
    private const VIEWER_ROLES = ['sekretaris', 'bidang_administrasi', 'ketua'];

    private const REPORT_ROLES = ['sekretaris', 'ketua'];

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, self::VIEWER_ROLES);
    }

    public function view(User $user, IncomingLetter $letter): bool
    {
        return $this->hasAnyRole($user, self::VIEWER_ROLES);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('surat-masuk.create');
    }

    public function updateStatus(User $user, IncomingLetter $letter): bool
    {
        if ($letter->document?->status === Document::STATUS_DIHAPUS) {
            return false;
        }

        return $user->hasPermission('surat-masuk.status.update');
    }

    public function report(User $user): bool
    {
        return $this->hasAnyRole($user, self::REPORT_ROLES);
    }

    private function hasAnyRole(User $user, array $slugs): bool
    {
        foreach ($slugs as $slug) {
            if ($user->hasRole($slug)) {
                return true;
            }
        }

        return false;
    }
}