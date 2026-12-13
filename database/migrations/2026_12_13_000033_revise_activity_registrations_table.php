<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('activity_registrations', function (Blueprint $table) {
            $table->dropIndex('activity_registration_summary_index');
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn(['registration_source', 'cancellation_requested_at']);
            $table->enum('status', ['registered', 'waitlisted', 'cancelled'])->default('registered')->change();
            $table->timestamp('waitlisted_at')->nullable();
            $table->unsignedBigInteger('waitlist_sequence')->nullable();
            $table->index(['activity_id', 'status', 'waitlist_sequence'], 'activity_registration_queue_index');
        });
    }

    public function down(): void
    {
        if (DB::table('activity_registrations')->where('status', 'waitlisted')->exists()) {
            throw new RuntimeException('Selesaikan daftar tunggu sebelum mengembalikan skema pendaftaran lama.');
        }

        Schema::table('activity_registrations', function (Blueprint $table) {
            $table->dropIndex('activity_registration_queue_index');
            $table->dropColumn(['waitlisted_at', 'waitlist_sequence']);
            $table->enum('status', ['registered', 'cancelled'])->default('registered')->change();
            $table->enum('registration_source', ['online', 'on_site'])->default('online');
            $table->timestamp('cancellation_requested_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['activity_id', 'status', 'attendance_status'], 'activity_registration_summary_index');
        });
    }
};

