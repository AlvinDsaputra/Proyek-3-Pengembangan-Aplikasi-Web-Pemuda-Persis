<?php

namespace Modules\DokumenAset\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class DokumenAsetServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Aset (Ashila)
        Route::middleware('web')->group(base_path('routes/aset.php'));
    }
}