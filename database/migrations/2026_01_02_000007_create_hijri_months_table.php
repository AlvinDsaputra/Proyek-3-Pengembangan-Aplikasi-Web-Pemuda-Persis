<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tanggal Masehi untuk setiap tanggal 1 bulan Hijriah. Menjadi acuan konversi
 * tanggal Hijriah pada surat agar sesuai kalender organisasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hijri_months', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('hijri_year');
            $table->unsignedTinyInteger('hijri_month');
            $table->date('starts_on')->unique();
            $table->timestamps();

            $table->unique(['hijri_year', 'hijri_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hijri_months');
    }
};
