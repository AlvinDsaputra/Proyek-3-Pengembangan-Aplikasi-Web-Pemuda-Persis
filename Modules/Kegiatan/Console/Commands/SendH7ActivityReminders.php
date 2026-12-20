<?php

namespace Modules\Kegiatan\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\Kegiatan\Jobs\SendActivityReminderJob;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivityRegistration;

class SendH7ActivityReminders extends Command
{
    protected $signature = 'kegiatan:send-h7-reminders {--force : Kirim ulang meskipun pengingat hari ini sudah pernah dijadwalkan}';

    protected $description = 'Mengirim notifikasi email pengingat H-7 sesi pertama kepada peserta kegiatan yang terdaftar';

    public function handle(): int
    {
        $targetDate = Carbon::now('Asia/Jakarta')->addDays(7)->toDateString();

        $activities = Activity::query()
            ->published()
            ->whereHas('sessions')
            ->with('sessions')
            ->get()
            ->filter(function (Activity $activity) use ($targetDate): bool {
                $firstSession = $activity->sessions->first();

                return $firstSession !== null
                    && $firstSession->startsAt()->toDateString() === $targetDate;
            });

        if ($activities->isEmpty()) {
            $this->info("Tidak ada kegiatan berstatus Dibuka dengan sesi pertama pada {$targetDate} (H-7).");

            return self::SUCCESS;
        }

        $totalDispatched = 0;

        foreach ($activities as $activity) {
            $registrations = ActivityRegistration::query()
                ->active()
                ->where('activity_id', $activity->id)
                ->with('user')
                ->get();

            foreach ($registrations as $registration) {
                if (! $registration->user) {
                    continue;
                }

                $cacheKey = "kegiatan:reminder_h7:{$activity->id}:{$registration->id}";

                if (! $this->option('force') && ! Cache::add($cacheKey, true, now()->addDays(2))) {
                    continue;
                }

                SendActivityReminderJob::dispatch($activity, $registration->user);
                $totalDispatched++;
            }
        }

        $this->info("Berhasil menjadwalkan {$totalDispatched} email pengingat H-7 untuk tanggal {$targetDate}.");

        return self::SUCCESS;
    }
}