<?php

namespace Modules\DokumenAset\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Modules\DokumenAset\Models\Aset;
use Modules\DokumenAset\Policies\AsetPolicy;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\DokumenAset\Policies\IncomingLetterPolicy;

class DokumenAsetServiceProvider extends ServiceProvider
{
    // empty for now
    public function register(): void {}

    public function boot(): void
    {
        Route::middleware('web')->group(base_path('routes/aset.php'));

        Gate::policy(Aset::class, AsetPolicy::class);
        Gate::policy(IncomingLetter::class, IncomingLetterPolicy::class);
    }
}
