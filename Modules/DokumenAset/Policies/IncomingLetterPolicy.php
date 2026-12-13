<?php

namespace Modules\DokumenAset\Policies;

use App\Models\User;
use Modules\DokumenAset\Models\IncomingLetter;

class IncomingLetterPolicy
{
    private const PERMISSION_VIEW   = 'surat-masuk.view';
    private const PERMISSION_CREATE = 'surat-masuk.create';
    private const PERMISSION_STATUS = 'surat-masuk.status.update';
    private const PERMISSION_REPORT = 'surat-masuk.report';

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(self::PERMISSION_VIEW);
    }

    public function view(User $user, IncomingLetter $letter): bool
    {
        return $user->hasPermission(self::PERMISSION_VIEW);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(self::PERMISSION_CREATE);
    }

    public function updateStatus(User $user, IncomingLetter $letter): bool
    {
        if ($letter->status === IncomingLetter::STATUS_DIHAPUS) {
            return false;
        }

        return $user->hasPermission(self::PERMISSION_STATUS);
    }

    public function report(User $user): bool
    {
        return $user->hasPermission(self::PERMISSION_REPORT);
    }
}