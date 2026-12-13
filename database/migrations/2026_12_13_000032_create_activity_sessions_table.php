<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->restrictOnDelete();
            $table->string('name');
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime')->nullable();
            $table->enum('mode', ['offline', 'online']);
            $table->string('location')->nullable();
            $table->text('meeting_url')->nullable();
            $table->text('exception_notes')->nullable();
            $table->foreignId('exceptions_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('exceptions_recorded_at')->nullable();
            $table->timestamps();
            $table->index(['activity_id', 'start_datetime']);
        });

        DB::table('activities')->orderBy('id')->chunkById(200, function ($activities): void {
            foreach ($activities as $activity) {
                DB::table('activity_sessions')->insert([
                    'activity_id' => $activity->id, 'name' => 'Sesi utama',
                    'start_datetime' => $activity->start_datetime, 'end_datetime' => $activity->end_datetime,
                    'mode' => 'offline', 'location' => $activity->location,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_sessions');
    }
};

