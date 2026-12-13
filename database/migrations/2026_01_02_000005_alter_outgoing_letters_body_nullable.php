<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Surat dari template .docx tidak memiliki isi manual
    public function up(): void
    {
        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->longText('body')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->longText('body')->nullable(false)->change();
        });
    }
};
