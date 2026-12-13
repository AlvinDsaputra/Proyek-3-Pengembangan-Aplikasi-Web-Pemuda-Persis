<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_variables', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('label', 100);
            $table->string('group', 20)->default('isi');
            $table->string('source', 20)->default('input');
            $table->string('input_type', 20)->default('text');
            $table->string('placeholder', 150)->nullable();
            $table->unsignedSmallInteger('max_length')->nullable();
            $table->boolean('is_required')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_variables');
    }
};
