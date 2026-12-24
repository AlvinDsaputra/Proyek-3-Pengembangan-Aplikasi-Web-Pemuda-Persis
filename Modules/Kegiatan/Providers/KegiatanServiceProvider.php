<?php

namespace Modules\Kegiatan\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Kegiatan\Console\Commands\SendH7ActivityReminders;
use Modules\Kegiatan\Events\ActivityChanged;
use Modules\Kegiatan\Events\ActivityRegistrationPromoted;
use Modules\Kegiatan\Listeners\SendActivityChangedNotification;
use Modules\Kegiatan\Listeners\SendPromotedRegistrationNotification;

class KegiatanServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('kegiatan-register', fn (User $user): bool => $user->is_active && $user->hasRole('anggota'));

        Gate::define('kegiatan-manage', fn (User $user): bool => $user->is_active && $user->hasRole('sekretaris'));

        Gate::define('kegiatan-evaluate', fn (User $user): bool => $user->is_active && $user->hasRole('sekretaris'));

        Gate::define('kegiatan-attendance', fn (User $user): bool => $user->is_active && $user->hasRole('bidang_administrasi'));

        Gate::define('kegiatan-monitor', fn (User $user): bool => $user->is_active && $user->hasRole('ketua'));

        Gate::define('kegiatan-report', function (User $user, string $report = 'rpt-02'): bool {
            if (! $user->is_active) {
                return false;
            }

            $roles = match ($report) {
                'rpt-01' => ['bidang_administrasi'],
                'rpt-02', 'rpt-03' => ['bidang_administrasi', 'sekretaris', 'ketua'],
                default => [],
            };

            return $user->roles()->whereIn('slug', $roles)->exists();
        });

        Event::listen(ActivityRegistrationPromoted::class, SendPromotedRegistrationNotification::class);
        Event::listen(ActivityChanged::class, SendActivityChangedNotification::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                SendH7ActivityReminders::class,
            ]);
        }
    }
}
