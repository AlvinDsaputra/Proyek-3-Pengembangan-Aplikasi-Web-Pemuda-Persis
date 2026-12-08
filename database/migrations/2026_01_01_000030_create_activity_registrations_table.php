<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('activity_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('npa', 50);
            $table->string('asal_pc_code', 20);
            $table->foreign('asal_pc_code')->references('code')->on('provincial_branches')->restrictOnDelete();
            $table->enum('registration_source', ['online', 'on_site'])->default('online');
            $table->enum('status', ['registered', 'cancelled'])->default('registered');
            $table->enum('attendance_status', ['pending', 'present', 'absent'])->default('pending');
            $table->timestamp('registered_at');
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancellation_requested_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['activity_id', 'user_id']);
            $table->index(['activity_id', 'status', 'attendance_status'], 'activity_registration_summary_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_registrations');
    }
};
