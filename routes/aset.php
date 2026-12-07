<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('aset')
    ->name('dokumen-aset.aset.')
    ->group(function () {
        // Rute aset ditambahkan bertahap di step berikutnya
    });