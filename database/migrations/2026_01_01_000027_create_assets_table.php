<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('inventory_number', 50)->unique();
            $table->string('name', 150);
            $table->foreignId('asset_type_id')
                ->constrained('asset_types')
                ->restrictOnDelete();
            $table->foreignId('asset_condition_id')
                ->constrained('asset_conditions')
                ->restrictOnDelete();
            $table->date('acquired_at');
            
            // Opsional, boleh 0. Artinya (kg, rupiah, unit) dijelaskan di keterangan
            $table->unsignedBigInteger('quantity')->nullable();
            $table->text('description')->nullable();
            // Tercatat / Diperbarui / Sudah Dihapus (soft delete lewat status)
            $table->string('status', 20)->default('Tercatat');
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
