<?php

namespace Modules\Kegiatan\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivityRegistration;
use Modules\SharedCore\Models\ProvincialBranch;

class ActivityRegistrationService
{
    public function register(Activity $activity, User $user): ActivityRegistration
    {
        Gate::forUser($user)->authorize('kegiatan-register');

        return DB::transaction(function () use ($activity, $user): ActivityRegistration {
            // Every registration locks the same activity before reading capacity.
            $lockedActivity = Activity::query()->lockForUpdate()->findOrFail($activity->id);

            if ($lockedActivity->status !== 'published') {
                throw ValidationException::withMessages(['registration' => 'Pendaftaran kegiatan ini tidak dibuka.']);
            }

            if ($lockedActivity->registrations()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['registration' => 'Anda sudah memiliki pendaftaran pada kegiatan ini.']);
            }

            if ($lockedActivity->remainingQuota() === 0) {
                throw ValidationException::withMessages(['registration' => 'Kuota kegiatan sudah penuh.']);
            }

            if (blank($user->name) || blank($user->npa) || blank($user->asal_pc_code)
                || ! ProvincialBranch::query()->whereKey($user->asal_pc_code)->exists()) {
                throw ValidationException::withMessages([
                    'registration' => 'Profil peserta belum lengkap. Nama, NPA, dan Asal PC yang sah diperlukan; hubungi Bidang Administrasi.',
                ]);
            }

            return $lockedActivity->registrations()->create([
                'user_id' => $user->id,
                'name' => $user->name,
                'npa' => $user->npa,
                'asal_pc_code' => $user->asal_pc_code,
                'registration_source' => 'online',
                'status' => 'registered',
                'attendance_status' => 'pending',
                'registered_at' => now(),
            ]);
        }, 3);
    }
}
