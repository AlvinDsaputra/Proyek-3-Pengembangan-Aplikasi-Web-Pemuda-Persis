<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('incoming_letters')
            ->select('letter_number', DB::raw('COUNT(*) as total'))
            ->groupBy('letter_number')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $list = $duplicates
                ->map(fn ($row) => "{$row->letter_number} ({$row->total}x)")
                ->implode(', ');

            throw new RuntimeException(
                'Nomor surat masuk masih ada yang kembar: ' . $list
                . '. Ubah atau hapus datanya dulu, lalu jalankan migration ini lagi.'
            );
        }

        Schema::table('incoming_letters', function (Blueprint $table) {
            $table->unique('letter_number');
        });
    }

    public function down(): void
    {
        Schema::table('incoming_letters', function (Blueprint $table) {
            $table->dropUnique(['letter_number']);
        });
    }
};