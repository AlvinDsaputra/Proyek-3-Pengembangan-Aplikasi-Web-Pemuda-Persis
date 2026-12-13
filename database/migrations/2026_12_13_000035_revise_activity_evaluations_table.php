<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_evaluations', function (Blueprint $table) {
            $table->dropColumn('participant_evaluation');
        });
    }

    public function down(): void
    {
        Schema::table('activity_evaluations', function (Blueprint $table) {
            $table->text('participant_evaluation')->nullable();
        });
    }
};

