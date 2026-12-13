<?php

namespace Modules\DokumenAset\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\DokumenAset\Policies\IncomingLetterPolicy;

class DokumenAsetServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void {
        Gate::policy(IncomingLetter::class, IncomingLetterPolicy::class);
    }
}