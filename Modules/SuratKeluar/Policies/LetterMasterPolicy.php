<?php

namespace Modules\SuratKeluar\Policies;

use App\Models\User;
use Modules\SuratKeluar\Models\HijriMonth;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\LetterVariable;

class LetterMasterPolicy
{
    private const MASTER_PERMISSIONS = [
        'surat.jenis.manage',
        'surat.kode.manage',
        'surat.template.manage',
    ];

    public function before(User $user, string $ability, mixed $target = null): ?bool
    {
        if ($user->is_active === false) {
            return false;
        }

        $targetClass = is_object($target) ? $target::class : (is_string($target) ? $target : null);

        return match ($targetClass) {
            LetterType::class => $user->hasPermission('surat.jenis.manage'),
            LetterDestinationCode::class => $user->hasPermission('surat.kode.manage'),
            LetterTemplate::class, LetterVariable::class => $user->hasPermission('surat.template.manage'),
            HijriMonth::class => $this->hasAnyMasterPermission($user),
            default => null,
        };
    }

    private function hasAnyMasterPermission(User $user): bool
    {
        if ($user->is_active === false) {
            return false;
        }

        foreach (self::MASTER_PERMISSIONS as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function viewAny(User $user): bool
    {
        return $this->hasAnyMasterPermission($user);
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $this->hasAnyMasterPermission($user);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyMasterPermission($user);
    }

    public function update(User $user, mixed $model = null): bool
    {
        return $this->hasAnyMasterPermission($user);
    }

    public function delete(User $user, mixed $model = null): bool
    {
        return $this->hasAnyMasterPermission($user);
    }
}