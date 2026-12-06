<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_templates', function (Blueprint $table) {
            $table->dropColumn('body_template');

            $table->string('file_path', 500)->after('default_subject');
            $table->string('original_filename', 255)->after('file_path');
            $table->json('variables')->nullable()->after('original_filename');
        });
    }

    public function down(): void
    {
        Schema::table('letter_templates', function (Blueprint $table) {
            $table->dropColumn(['file_path', 'original_filename', 'variables']);
            $table->longText('body_template')->after('default_subject');
        });
    }
};
