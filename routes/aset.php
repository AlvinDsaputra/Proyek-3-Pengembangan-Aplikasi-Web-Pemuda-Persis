
<?php

use Illuminate\Support\Facades\Route;
use Modules\DokumenAset\Http\Controllers\AsetController;
use Modules\DokumenAset\Http\Controllers\LabelAsetController;
use Modules\DokumenAset\Http\Controllers\ReportAsetController;

$asetPath = '/{aset}';

Route::middleware('auth')
    ->prefix('aset')
    ->name('dokumen-aset.aset.')
    ->group(function () use ($asetPath) {

        Route::middleware('permission:aset.create')->group(function () {
            Route::get('/create', [AsetController::class, 'create'])->name('create');
            Route::post('/', [AsetController::class, 'store'])->name('store');
        });

        Route::middleware('permission:aset.view')->group(function () use ($asetPath) {
            Route::get('/rekap', [ReportAsetController::class, 'export'])->name('rekap');
            Route::get('/', [AsetController::class, 'index'])->name('index');

            Route::get($asetPath, [AsetController::class, 'show'])
                ->whereNumber('aset')
                ->name('show');

            // Rute untuk menampilkan foto aset
            Route::get("{$asetPath}/foto", [AsetController::class, 'foto'])
                ->whereNumber('aset')
                ->name('foto');
        });

        Route::middleware('permission:aset.label')->group(function () use ($asetPath) {
            Route::get("{$asetPath}/label", [LabelAsetController::class, 'show'])
                ->whereNumber('aset')
                ->name('label');
        });

        // Ubah, arsipkan, dan pulihkan dijaga oleh AsetPolicy
        // (hanya Bidang Administrasi pencatatnya).
        // Bukan permission, karena seeder memberi aset.edit
        // dan aset.delete ke Sekretaris.

        Route::get("{$asetPath}/edit", [AsetController::class, 'edit'])
            ->whereNumber('aset')
            ->name('edit');

        Route::put($asetPath, [AsetController::class, 'update'])
            ->whereNumber('aset')
            ->name('update');

        Route::patch("{$asetPath}/arsip", [AsetController::class, 'archive'])
            ->whereNumber('aset')
            ->name('archive');

        Route::patch("{$asetPath}/pulihkan", [AsetController::class, 'restore'])
            ->whereNumber('aset')
            ->name('restore');
    });
