<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
<<<<<<< HEAD
            $table->string('letter_number', 100)->index();
            $table->date('received_date');
            $table->string('sender', 150);
            $table->string('subject', 255);
            $table->string('category', 100)->index();

            $table->string('status', 20)->default('Tercatat')->index();

            $table->string('file_path');
            $table->string('original_name');

            $table->foreignId('uploaded_by')->constrained('users');
=======

            $table->foreignId('document_id')->unique()
                ->constrained('documents')->restrictOnDelete();

            $table->string('letter_number', 100);
            $table->string('sender', 150);
            $table->string('subject', 255);

            $table->string('status', 20)->default('Tercatat')->index();
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d
            $table->foreignId('status_changed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('status_changed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_letters');
    }
};