<?php

namespace Modules\SharedCore\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;

class PeriodHandoverService
{
    /**
     * Mengaktifkan periode baru sekaligus memproses pergantian Ketua PD bila dipilih (AC-13, BR-03).
     *
     * @return array{deactivated_ketua_ids: int[], new_ketua_id: int|null}
     */
    public function activatePeriodWithHandover(
        OrganizationalPeriod $period,
        User $actor,
        ?User $newKetua = null,
        bool $deactivatePreviousKetua = true
    ): array {
        return DB::transaction(function () use ($period, $actor, $newKetua, $deactivatePreviousKetua): array {
            $previousPeriod = OrganizationalPeriod::active();
            $period->activate($actor);

            $deactivatedKetuaIds = [];

            if ($newKetua !== null) {
                $ketuaRole = Role::where('slug', 'ketua')->firstOrFail();

                $previousKetuas = User::where('id', '!=', $newKetua->id)
                    ->whereHas('roles', fn ($q) => $q->where('slug', 'ketua'))
                    ->get();

                foreach ($previousKetuas as $oldKetua) {
                    $oldKetua->roles()->detach($ketuaRole->id);

                    if ($deactivatePreviousKetua && ! $oldKetua->hasRole('superadmin') && $oldKetua->id !== $actor->id) {
                        $oldKetua->update(['is_active' => false]);
                        $deactivatedKetuaIds[] = $oldKetua->id;
                    }
                }

                if (! $newKetua->is_active) {
                    $newKetua->update(['is_active' => true]);
                }

                $newKetua->roles()->syncWithoutDetaching([
                    $ketuaRole->id => [
                        'period_id'   => $period->id,
                        'assigned_by' => $actor->id,
                        'assigned_at' => now(),
                    ],
                ]);

                $newKetua->roles()->updateExistingPivot($ketuaRole->id, [
                    'period_id'   => $period->id,
                    'assigned_by' => $actor->id,
                    'assigned_at' => now(),
                ]);
            }

            AuditLogService::record(
                $actor,
                'activated_period',
                'SharedCore',
                $period,
                [
                    'before' => [
                        'active_period_id' => $previousPeriod?->id,
                    ],
                    'after' => [
                        'active_period_id'      => $period->id,
                        'new_ketua_id'          => $newKetua?->id,
                        'deactivated_ketua_ids' => $deactivatedKetuaIds,
                    ],
                ]
            );

            return [
                'deactivated_ketua_ids' => $deactivatedKetuaIds,
                'new_ketua_id'          => $newKetua?->id,
            ];
        });
    }

    /**
     * Melimpahkan akses Super Admin secara eksplisit ke akun pengganti (BR-06).
     */
    public function delegateAdminAccess(
        User $currentAdmin,
        User $targetAdmin,
        bool $deactivateCurrentAdmin = false
    ): void {
        if ($currentAdmin->id === $targetAdmin->id) {
            throw ValidationException::withMessages([
                'target_user_id' => 'Pilih akun pengguna lain sebagai penerima pelimpahan akses Admin.',
            ]);
        }

        DB::transaction(function () use ($currentAdmin, $targetAdmin, $deactivateCurrentAdmin): void {
            $adminRole = Role::where('slug', 'superadmin')->firstOrFail();

            if (! $targetAdmin->is_active) {
                $targetAdmin->update(['is_active' => true]);
            }

            $targetAdmin->roles()->syncWithoutDetaching([
                $adminRole->id => [
                    'period_id'   => null,
                    'assigned_by' => $currentAdmin->id,
                    'assigned_at' => now(),
                ],
            ]);

            if ($deactivateCurrentAdmin) {
                $currentAdmin->roles()->detach($adminRole->id);
                $currentAdmin->update(['is_active' => false]);
            }

            AuditLogService::record(
                $currentAdmin,
                'delegated_admin_access',
                'SharedCore',
                $targetAdmin,
                [
                    'before' => [
                        'from_admin_id' => $currentAdmin->id,
                    ],
                    'after' => [
                        'to_admin_id'              => $targetAdmin->id,
                        'deactivated_previous_admin' => $deactivateCurrentAdmin,
                    ],
                ]
            );
        });
    }
}
