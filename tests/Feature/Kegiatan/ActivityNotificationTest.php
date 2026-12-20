<?php

namespace Tests\Feature\Kegiatan;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Modules\Kegiatan\Events\ActivityChanged;
use Modules\Kegiatan\Events\ActivityRegistrationPromoted;
use Modules\Kegiatan\Jobs\SendRegistrationPromotedEmailJob;
use Modules\Kegiatan\Listeners\SendPromotedRegistrationNotification;
use Modules\Kegiatan\Mail\ActivityChangedMail;
use Modules\Kegiatan\Mail\ActivityRegistrationPromotedMail;
use Modules\Kegiatan\Mail\ActivityReminderMail;
use Modules\Kegiatan\Services\ActivityRegistrationService;

class ActivityNotificationTest extends KegiatanTestCase
{
    public function test_cancelling_registered_participant_dispatches_promotion_event(): void
    {
        $activity = $this->activity(['quota' => 1]);
        $first = $this->member('anggota', ['name' => 'Peserta Pertama']);
        $second = $this->member('anggota', ['name' => 'Peserta Kedua']);
        $service = app(ActivityRegistrationService::class);

        $service->register($activity, $first);
        $waitlisted = $service->register($activity, $second);
        $this->assertSame('waitlisted', $waitlisted->status);

        Event::fake([ActivityRegistrationPromoted::class]);

        $service->cancel($activity, $first, 'Ada keperluan mendadak');

        Event::assertDispatched(
            ActivityRegistrationPromoted::class,
            fn (ActivityRegistrationPromoted $event): bool => $event->registration->id === $waitlisted->id
        );
        $this->assertSame('registered', $waitlisted->fresh()->status);
    }

    public function test_promoted_listener_dispatches_job_and_sends_email_and_notification(): void
    {
        $activity = $this->activity(['name' => 'Kajian Pemuda']);
        $user = $this->member('anggota', ['name' => 'Peserta Promosi']);
        $registration = $this->registration($activity, $user, ['status' => 'registered']);

        Queue::fake();
        (new SendPromotedRegistrationNotification)->handle(new ActivityRegistrationPromoted($registration));
        Queue::assertPushed(
            SendRegistrationPromotedEmailJob::class,
            fn (SendRegistrationPromotedEmailJob $job): bool => $job->registration->id === $registration->id
        );

        Mail::fake();
        (new SendRegistrationPromotedEmailJob($registration))->handle();

        Mail::assertSent(
            ActivityRegistrationPromotedMail::class,
            fn (ActivityRegistrationPromotedMail $mail): bool => $mail->hasTo($user->email)
                && str_contains($mail->render(), 'Kajian Pemuda')
                && str_contains($mail->render(), 'Terdaftar')
        );

        $notification = DB::table('notifications')
            ->where('notifiable_id', $user->id)
            ->where('type', 'kegiatan.waitlist_promoted')
            ->first();

        $this->assertNotNull($notification);
        $payload = json_decode($notification->data, true);
        $this->assertSame(route('kegiatan.show', $activity->id, false), $payload['url']);
    }

    public function test_activity_update_notifies_registered_and_waitlisted_participants_only(): void
    {
        $activity = $this->activity(['name' => 'Dauroh Kader']);
        $registered = $this->member('anggota', ['name' => 'Peserta Aktif']);
        $waitlisted = $this->member('anggota', ['name' => 'Peserta Tunggu']);
        $cancelled = $this->member('anggota', ['name' => 'Peserta Batal']);

        $this->registration($activity, $registered, ['status' => 'registered']);
        $this->registration($activity, $waitlisted, ['status' => 'waitlisted']);
        $this->registration($activity, $cancelled, ['status' => 'cancelled']);

        Mail::fake();

        ActivityChanged::dispatch($activity, 'updated', [
            'location' => ['from' => 'Aula Soreang', 'to' => 'Masjid Agung'],
            'sessions' => ['from' => [], 'to' => []],
        ]);

        Mail::assertSent(ActivityChangedMail::class, 2);
        Mail::assertSent(
            ActivityChangedMail::class,
            fn (ActivityChangedMail $mail): bool => $mail->hasTo($registered->email)
                && str_contains($mail->render(), 'Aula Soreang')
                && str_contains($mail->render(), 'Masjid Agung')
        );
        Mail::assertSent(
            ActivityChangedMail::class,
            fn (ActivityChangedMail $mail): bool => $mail->hasTo($waitlisted->email)
        );
        Mail::assertNotSent(
            ActivityChangedMail::class,
            fn (ActivityChangedMail $mail): bool => $mail->hasTo($cancelled->email)
        );

        foreach ([$registered, $waitlisted] as $recipient) {
            $notification = DB::table('notifications')
                ->where('notifiable_id', $recipient->id)
                ->where('type', 'kegiatan.updated')
                ->first();
            $this->assertNotNull($notification);
            $this->assertSame(
                route('kegiatan.show', $activity->id, false),
                json_decode($notification->data, true)['url']
            );
        }

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $cancelled->id,
            'type' => 'kegiatan.updated',
        ]);
    }

    public function test_activity_cancellation_sends_email_with_reason(): void
    {
        $activity = $this->activity(['name' => 'Seminar Pemuda']);
        $registered = $this->member('anggota', ['name' => 'Peserta Terdaftar']);
        $this->registration($activity, $registered, ['status' => 'registered']);

        $activity->update([
            'status' => 'cancelled',
            'cancellation_reason' => 'Pemateri berhalangan hadir',
        ]);

        Mail::fake();

        ActivityChanged::dispatch($activity, 'cancelled', [
            'cancellation_reason' => ['from' => null, 'to' => 'Pemateri berhalangan hadir'],
        ]);

        Mail::assertSent(
            ActivityChangedMail::class,
            fn (ActivityChangedMail $mail): bool => $mail->hasTo($registered->email)
                && str_contains($mail->render(), 'Pemateri berhalangan hadir')
        );

        $notification = DB::table('notifications')
            ->where('notifiable_id', $registered->id)
            ->where('type', 'kegiatan.cancelled')
            ->first();
        $this->assertNotNull($notification);
        $this->assertSame(
            route('kegiatan.show', $activity->id, false),
            json_decode($notification->data, true)['url']
        );
    }

    public function test_h7_reminder_targets_first_session_in_wib_and_skips_duplicates(): void
    {
        Cache::flush();
        $targetDate = Carbon::now('Asia/Jakarta')->addDays(7);

        $matchingActivity = $this->activity([
            'name' => 'Kajian H-7',
            'start_datetime' => Carbon::now('Asia/Jakarta')->addDays(5)->setTime(9, 0)->format('Y-m-d H:i:s'),
        ]);
        $matchingActivity->sessions()->first()->update([
            'start_datetime' => $targetDate->copy()->setTime(9, 0)->format('Y-m-d H:i:s'),
            'end_datetime' => $targetDate->copy()->setTime(11, 0)->format('Y-m-d H:i:s'),
        ]);

        $registered = $this->member('anggota', ['name' => 'Peserta H-7']);
        $waitlisted = $this->member('anggota', ['name' => 'Waitlist H-7']);
        $cancelled = $this->member('anggota', ['name' => 'Batal H-7']);
        $this->registration($matchingActivity, $registered, ['status' => 'registered']);
        $this->registration($matchingActivity, $waitlisted, ['status' => 'waitlisted']);
        $this->registration($matchingActivity, $cancelled, ['status' => 'cancelled']);

        // Sesi pertama H-6, sesi kedua H-7: tidak boleh memicu pengingat H-7.
        $otherActivity = $this->activity([
            'name' => 'Kajian Sesi Kedua',
            'start_datetime' => Carbon::now('Asia/Jakarta')->addDays(6)->setTime(8, 0)->format('Y-m-d H:i:s'),
        ]);
        $otherActivity->sessions()->create([
            'name' => 'Sesi kedua',
            'mode' => 'online',
            'meeting_url' => 'https://meet.example.com/sesi-2',
            'start_datetime' => $targetDate->copy()->setTime(8, 0)->format('Y-m-d H:i:s'),
            'end_datetime' => $targetDate->copy()->setTime(10, 0)->format('Y-m-d H:i:s'),
        ]);
        $otherParticipant = $this->member('anggota', ['name' => 'Peserta Lain']);
        $this->registration($otherActivity, $otherParticipant, ['status' => 'registered']);

        Mail::fake();

        $this->artisan('kegiatan:send-h7-reminders')->assertSuccessful();
        $this->artisan('kegiatan:send-h7-reminders')->assertSuccessful();

        Mail::assertSent(ActivityReminderMail::class, 1);
        Mail::assertSent(
            ActivityReminderMail::class,
            fn (ActivityReminderMail $mail): bool => $mail->hasTo($registered->email)
                && str_contains($mail->render(), 'Kajian H-7')
        );

        $notification = DB::table('notifications')
            ->where('notifiable_id', $registered->id)
            ->where('type', 'kegiatan.reminder_h7')
            ->first();
        $this->assertNotNull($notification);
        $this->assertSame(
            route('kegiatan.show', $matchingActivity->id, false),
            json_decode($notification->data, true)['url']
        );
    }
}