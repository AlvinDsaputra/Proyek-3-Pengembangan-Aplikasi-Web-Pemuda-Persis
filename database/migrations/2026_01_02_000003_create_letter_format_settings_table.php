<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_format_settings', function (Blueprint $table) {
            $table->id();
            $table->string('font_family', 100)->default('Times New Roman');
            $table->unsignedSmallInteger('font_size_pt')->default(12);
            $table->decimal('line_spacing', 3, 1)->default(1.5);
            $table->unsignedSmallInteger('margin_top_mm')->default(30);
            $table->unsignedSmallInteger('margin_bottom_mm')->default(25);
            $table->unsignedSmallInteger('margin_left_mm')->default(35);
            $table->unsignedSmallInteger('margin_right_mm')->default(25);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_format_settings');
    }
};
