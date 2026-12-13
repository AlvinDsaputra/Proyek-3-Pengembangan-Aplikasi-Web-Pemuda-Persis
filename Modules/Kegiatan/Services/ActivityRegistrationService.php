<?php

namespace Modules\Kegiatan\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Kegiatan\Events\ActivityRegistrationPromoted;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivityRegistration;
use Modules\SharedCore\Models\ProvincialBranch;

class ActivityRegistrationService
{
    public function register(Activity $activity, User $user): ActivityRegistration
    {
        Gate::forUser($user)->authorize('kegiatan-register');

        return DB::transaction(function () use ($activity, $user): ActivityRegistration {
            // Semua perubahan kapasitas mengunci kegiatan dahulu, lalu pendaftaran.
            $lockedActivity = Activity::query()->lockForUpdate()->findOrFail($activity->id);
            if (! $lockedActivity->registrationIsOpen()) {
                throw ValidationException::withMessages(['registration' => 'Pendaftaran ditutup atau jadwal sesi belum tersedia. Pendaftaran hanya sampai sehari sebelum sesi pertama.']);
            }

            $registration = $lockedActivity->registrations()->where('user_id', $user->id)->lockForUpdate()->first();
            if ($registration && $registration->status !== 'cancelled') {
                throw ValidationException::withMessages(['registration' => 'Anda sudah memiliki pendaftaran pada kegiatan ini.']);
            }
            if (blank($user->name) || blank($user->npa) || blank($user->asal_pc_code)
                || ! ProvincialBranch::query()->whereKey($user->asal_pc_code)->exists()) {
                throw ValidationException::withMessages(['registration' => 'Profil peserta belum lengkap. Nama, NPA, dan Asal PC yang sah diperlukan; hubungi Bidang Administrasi.']);
            }

            $this->promoteWaitingParticipants($lockedActivity);
            $status = $lockedActivity->remainingQuota() > 0 ? 'registered' : 'waitlisted';
            $registration ??= new ActivityRegistration(['activity_id' => $lockedActivity->id, 'user_id' => $user->id]);
            $registration->fill([
                'name' => $user->name, 'npa' => $user->npa, 'asal_pc_code' => $user->asal_pc_code,
                'status' => $status, 'registered_at' => now(),
                'waitlisted_at' => $status === 'waitlisted' ? now() : null,
                'waitlist_sequence' => $status === 'waitlisted' ? ($lockedActivity->registrations()->max('waitlist_sequence') ?? 0) + 1 : $registration->waitlist_sequence,
                'cancellation_reason' => null, 'cancelled_at' => null,
            ])->save();

            return $registration;
        }, 3);
    }

    public function cancel(Activity $activity, User $user, string $reason): ActivityRegistration
    {
        Gate::forUser($user)->authorize('kegiatan-register');

        return DB::transaction(function () use ($activity, $user, $reason): ActivityRegistration {
            $lockedActivity = Activity::query()->lockForUpdate()->findOrFail($activity->id);
            if (! $lockedActivity->cancellationIsOpen()) {
                throw ValidationException::withMessages(['registration' => 'Pembatalan hanya sampai pukul 23.59 WIB sehari sebelum sesi pertama dan tidak tersedia untuk kegiatan selesai/dibatalkan.']);
            }

            $registration = $lockedActivity->registrations()->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $registration || $registration->status === 'cancelled') {
                throw ValidationException::withMessages(['registration' => 'Tidak ada pendaftaran aktif atau daftar tunggu yang dapat dibatalkan.']);
            }

            $wasRegistered = $registration->status === 'registered';
            $registration->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_reason' => trim($reason)]);
            if ($wasRegistered) {
                $this->promoteWaitingParticipants($lockedActivity);
            }

            return $registration;
        }, 3);
    }

    /** Pemanggil harus sudah mengunci baris kegiatan di dalam transaksi. */
    private function promoteWaitingParticipants(Activity $activity): void
    {
        $available = $activity->remainingQuota();
        if ($available === 0) {
            return;
        }

        $waiting = $activity->registrations()->where('status', 'waitlisted')
            ->orderBy('waitlist_sequence')->orderBy('id')->limit($available)->lockForUpdate()->get();

        foreach ($waiting as $registration) {
            $registration->update(['status' => 'registered']);
            ActivityRegistrationPromoted::dispatch($registration);
        }
    }
}
