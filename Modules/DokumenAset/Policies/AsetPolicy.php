<?php

namespace Modules\DokumenAset\Policies;

use App\Models\User;
use Modules\DokumenAset\Models\Aset;

class AsetPolicy
{
    private const BIDANG_ADMIN_SLUGS = ['bidang_administrasi', 'bidang-administrasi'];

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('aset.view');
    }

    public function view(User $user): bool
    {
        return $user->hasPermission('aset.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('aset.create');
    }

    public function update(User $user, Aset $aset): bool
    {
        return $user->hasPermission('aset.edit') && $this->isPencatat($user, $aset);
    }

    public function delete(User $user, Aset $aset): bool
    {
        return $this->isPencatat($user, $aset);
    }

    public function label(User $user, Aset $aset): bool
    {
        return $user->hasPermission('aset.label') && ! $aset->isDihapus();
    }

    private function isPencatat(User $user, Aset $aset): bool
    {
        return ! $aset->isDihapus()
            && (int) $aset->created_by === (int) $user->id
            && $user->roles()->whereIn('slug', self::BIDANG_ADMIN_SLUGS)->exists();
    }
}
