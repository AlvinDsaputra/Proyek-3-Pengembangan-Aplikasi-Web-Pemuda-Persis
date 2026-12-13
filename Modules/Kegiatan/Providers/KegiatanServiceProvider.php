<?php

namespace Modules\Kegiatan\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Kegiatan\Console\Commands\SendH7ActivityReminders;

class KegiatanServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('kegiatan-register', fn (User $user): bool => $user->is_active && $user->hasRole('anggota'));

        Gate::define('kegiatan-manage', fn (User $user): bool => $user->is_active && $user->hasRole('sekretaris'));

        Gate::define('kegiatan-evaluate', fn (User $user): bool => $user->is_active && $user->hasRole('sekretaris'));

        Gate::define('kegiatan-attendance', fn (User $user): bool => $user->is_active && $user->hasRole('bidang_administrasi'));

        Gate::define('kegiatan-report', function (User $user, string $report = 'rpt-02'): bool {
            if (! $user->is_active) {
                return false;
            }

            $roles = match ($report) {
                'rpt-01' => ['bidang_administrasi'],
                'rpt-02', 'rpt-03' => ['bidang_administrasi', 'sekretaris'],
                default => [],
            };

            return $user->roles()->whereIn('slug', $roles)->exists();
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                SendH7ActivityReminders::class,
            ]);
        }
    }
}
