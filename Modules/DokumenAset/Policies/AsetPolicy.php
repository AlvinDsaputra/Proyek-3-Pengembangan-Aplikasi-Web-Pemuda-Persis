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

    // Hanya aset Tercatat milik pencatatnya yang dapat diubah
    public function update(User $user, Aset $aset): bool
    {
        return $user->hasPermission('aset.edit')
            && ! $aset->isDiarsipkan()
            && $this->isPencatat($user, $aset);
    }

    public function archive(User $user, Aset $aset): bool
    {
        return ! $aset->isDiarsipkan() && $this->isPencatat($user, $aset);
    }

    public function restore(User $user, Aset $aset): bool
    {
        return $aset->isDiarsipkan() && $this->isPencatat($user, $aset);
    }

    // QR dan label tersedia pada aset Tercatat maupun Diarsipkan
    public function label(User $user): bool
    {
        return $user->hasPermission('aset.label');
    }

    private function isPencatat(User $user, Aset $aset): bool
    {
        return (int) $aset->created_by === (int) $user->id
            && $user->roles()->whereIn('slug', self::BIDANG_ADMIN_SLUGS)->exists();
    }
}
