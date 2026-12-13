<?php

namespace Modules\SharedCore\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;

class UserManagementService
{
    private const PERIOD_BOUND_ROLES = ['ketua', 'sekretaris', 'bidang_administrasi'];

    public function createUser(User $actor, array $data): User
    {
        return DB::transaction(function () use ($actor, $data): User {
            $user = User::create([
                'name'         => trim($data['name']),
                'email'        => strtolower(trim($data['email'])),
                'npa'          => filled($data['npa'] ?? null) ? trim($data['npa']) : null,
                'asal_pc_code' => filled($data['asal_pc_code'] ?? null) ? $data['asal_pc_code'] : null,
                'password'     => $data['password'],
                'is_active'    => (bool) ($data['is_active'] ?? true),
            ]);

            $this->syncRoles($user, $data['roles'], $actor);

            AuditLogService::record(
                $actor,
                'created_user',
                'SharedCore',
                $user,
                [
                    'after' => [
                        'email'     => $user->email,
                        'npa'       => $user->npa,
                        'roles'     => array_values($data['roles']),
                        'is_active' => $user->is_active,
                    ],
                ]
            );

            return $user->fresh('roles');
        });
    }

    public function updateUser(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $before = [
                'name'         => $target->name,
                'email'        => $target->email,
                'npa'          => $target->npa,
                'asal_pc_code' => $target->asal_pc_code,
                'is_active'    => $target->is_active,
                'roles'        => $target->roles()->pluck('slug')->all(),
            ];

            $nextIsActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : $target->is_active;
            $nextRoles = array_values(array_unique($data['roles']));

            $this->ensureSuperAdminSafety($actor, $target, $nextRoles, $nextIsActive);

            $payload = [
                'name'         => trim($data['name']),
                'email'        => strtolower(trim($data['email'])),
                'npa'          => filled($data['npa'] ?? null) ? trim($data['npa']) : null,
                'asal_pc_code' => filled($data['asal_pc_code'] ?? null) ? $data['asal_pc_code'] : null,
                'is_active'    => $nextIsActive,
            ];

            if (filled($data['password'] ?? null)) {
                $payload['password'] = $data['password'];
            }

            $target->update($payload);
            $this->syncRoles($target, $nextRoles, $actor);

            AuditLogService::record(
                $actor,
                'updated_user',
                'SharedCore',
                $target,
                [
                    'before' => $before,
                    'after'  => [
                        'name'         => $target->name,
                        'email'        => $target->email,
                        'npa'          => $target->npa,
                        'asal_pc_code' => $target->asal_pc_code,
                        'is_active'    => $target->is_active,
                        'roles'        => $nextRoles,
                    ],
                ]
            );

            return $target->fresh('roles');
        });
    }

    public function toggleActive(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            if ($actor->id === $target->id) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }

            $nextIsActive = ! $target->is_active;
            $currentRoles = $target->roles()->pluck('slug')->all();

            $this->ensureSuperAdminSafety($actor, $target, $currentRoles, $nextIsActive);

            $before = ['is_active' => $target->is_active];
            $target->update(['is_active' => $nextIsActive]);

            AuditLogService::record(
                $actor,
                $nextIsActive ? 'activated_user' : 'deactivated_user',
                'SharedCore',
                $target,
                [
                    'before' => $before,
                    'after'  => ['is_active' => $nextIsActive],
                ]
            );

            return $target->fresh();
        });
    }

    private function syncRoles(User $target, array $roleSlugs, User $actor): void
    {
        $roles = Role::whereIn('slug', $roleSlugs)->get();
        $activePeriodId = OrganizationalPeriod::active()?->id;
        $now = now();

        $syncData = [];
        foreach ($roles as $role) {
            $syncData[$role->id] = [
                'period_id'   => in_array($role->slug, self::PERIOD_BOUND_ROLES, true) ? $activePeriodId : null,
                'assigned_by' => $actor->id,
                'assigned_at' => $now,
            ];
        }

        $target->roles()->sync($syncData);
    }

    private function ensureSuperAdminSafety(User $actor, User $target, array $nextRoles, bool $nextIsActive): void
    {
        $wasActiveSuperAdmin = $target->is_active && $target->hasRole('superadmin');
        $willRemainActiveSuperAdmin = $nextIsActive && in_array('superadmin', $nextRoles, true);

        if ($actor->id === $target->id && ! $nextIsActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        if ($wasActiveSuperAdmin && ! $willRemainActiveSuperAdmin) {
            $otherActiveAdmins = User::where('id', '!=', $target->id)
                ->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->where('slug', 'superadmin'))
                ->count();

            if ($otherActiveAdmins === 0) {
                throw ValidationException::withMessages([
                    'roles' => 'Sistem harus memiliki minimal satu akun Super Admin yang aktif. Lakukan pelimpahan akses Admin terlebih dahulu.',
                ]);
            }
        }
    }
}
