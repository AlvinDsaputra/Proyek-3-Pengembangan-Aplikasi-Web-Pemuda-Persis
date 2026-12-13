<?php

namespace Modules\Kegiatan\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivitySession;

class ActivityAttendanceService
{
    public function save(ActivitySession $session, User $user, array $data): void
    {
        Gate::forUser($user)->authorize('kegiatan-attendance');

        DB::transaction(function () use ($session, $user, $data): void {
            $activity = Activity::query()->lockForUpdate()->findOrFail($session->activity_id);
            $session = $activity->sessions()->lockForUpdate()->findOrFail($session->id);
            if (in_array($activity->status, ['draft', 'cancelled'], true)) {
                throw ValidationException::withMessages(['attendance' => 'Presensi tidak tersedia untuk kegiatan draf atau dibatalkan.']);
            }

            foreach ($data['attendances'] ?? [] as $row) {
                $registration = $activity->activeRegistrations()->whereKey($row['registration_id'])->lockForUpdate()->first();
                if (! $registration) {
                    throw ValidationException::withMessages(['attendance' => 'Presensi hanya dapat diisi untuk peserta terdaftar pada kegiatan sesi ini.']);
                }
                $attendance = $session->attendances()->firstOrNew(['activity_registration_id' => $registration->id]);
                if (! $attendance->exists && $row['status'] === 'pending') {
                    continue;
                }
                if ($attendance->exists && $attendance->status === $row['status']) {
                    continue;
                }
                $attendance->fill(['status' => $row['status'], 'recorded_by' => $user->id, 'recorded_at' => now()])->save();
            }

            if (array_key_exists('exception_notes', $data) && $session->exception_notes !== ($data['exception_notes'] ?? null)) {
                $session->update([
                    'exception_notes' => $data['exception_notes'],
                    'exceptions_recorded_by' => $user->id, 'exceptions_recorded_at' => now(),
                ]);
            }
        }, 3);
    }
}

