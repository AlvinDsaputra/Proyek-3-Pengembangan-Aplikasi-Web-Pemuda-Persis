<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_session_id')->constrained('activity_sessions')->restrictOnDelete();
            $table->foreignId('activity_registration_id')->constrained('activity_registrations')->restrictOnDelete();
            $table->enum('status', ['pending', 'present', 'absent'])->default('pending');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
            $table->unique(['activity_session_id', 'activity_registration_id'], 'activity_session_attendance_unique');
        });

        DB::table('activity_registrations')->orderBy('id')->chunkById(200, function ($registrations): void {
            foreach ($registrations as $registration) {
                $sessionId = DB::table('activity_sessions')->where('activity_id', $registration->activity_id)
                    ->orderBy('start_datetime')->orderBy('id')->value('id');
                if ($sessionId !== null) {
                    DB::table('activity_session_attendances')->insert([
                        'activity_session_id' => $sessionId, 'activity_registration_id' => $registration->id,
                        'status' => $registration->attendance_status, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });

        Schema::table('activity_registrations', function (Blueprint $table) {
            $table->dropColumn('attendance_status');
        });
    }

    public function down(): void
    {
        Schema::table('activity_registrations', function (Blueprint $table) {
            $table->enum('attendance_status', ['pending', 'present', 'absent'])->default('pending');
        });
        Schema::dropIfExists('activity_session_attendances');
    }
};

