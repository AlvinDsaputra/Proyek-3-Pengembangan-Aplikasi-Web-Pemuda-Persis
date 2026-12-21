<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            // Total nilai perolehan dalam rupiah, opsional
            $table->unsignedBigInteger('acquisition_price')->nullable()->after('quantity');
            // Lokasi gambar di folder privat, opsional
            $table->string('photo_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['acquisition_price', 'photo_path']);
        });
    }
};
