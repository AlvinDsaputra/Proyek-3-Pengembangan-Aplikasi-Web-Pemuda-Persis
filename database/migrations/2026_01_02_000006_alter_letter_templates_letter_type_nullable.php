<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Template dengan letter_type_id NULL adalah template umum: dipakai jenis surat
 * yang belum punya template khusus yang aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_templates', function (Blueprint $table) {
            $table->foreignId('letter_type_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Gagal bila masih ada template umum; hapus atau tetapkan jenisnya lebih dulu.
        Schema::table('letter_templates', function (Blueprint $table) {
            $table->foreignId('letter_type_id')->nullable(false)->change();
        });
    }
};
