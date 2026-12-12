<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Gabungkan sequence jika sebelumnya ada lebih dari satu baris per periode
        $duplicates = DB::table('letter_number_sequences')
            ->select('organizational_period_id', DB::raw('MAX(last_number) as max_number'), DB::raw('MIN(id) as keep_id'))
            ->groupBy('organizational_period_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $row) {
            DB::table('letter_number_sequences')
                ->where('id', $row->keep_id)
                ->update(['last_number' => $row->max_number]);

            DB::table('letter_number_sequences')
                ->where('organizational_period_id', $row->organizational_period_id)
                ->where('id', '!=', $row->keep_id)
                ->delete();
        }

        $hasPeriodIndex = Schema::hasIndex('letter_number_sequences', 'unique_period_sequence');
        $hasPeriodYearIndex = Schema::hasIndex('letter_number_sequences', 'unique_period_year_sequence');

        Schema::table('letter_number_sequences', function (Blueprint $table) use ($hasPeriodIndex, $hasPeriodYearIndex) {
            // Tambah indeks unik per periode terlebih dahulu agar FK organizational_period_id tetap terjaga di MySQL
            if (! $hasPeriodIndex) {
                $table->unique('organizational_period_id', 'unique_period_sequence');
            }
            if ($hasPeriodYearIndex) {
                $table->dropUnique('unique_period_year_sequence');
            }
        });
    }

    public function down(): void
    {
        $hasPeriodIndex = Schema::hasIndex('letter_number_sequences', 'unique_period_sequence');
        $hasPeriodYearIndex = Schema::hasIndex('letter_number_sequences', 'unique_period_year_sequence');

        Schema::table('letter_number_sequences', function (Blueprint $table) use ($hasPeriodIndex, $hasPeriodYearIndex) {
            if (! $hasPeriodYearIndex) {
                $table->unique(['organizational_period_id', 'year'], 'unique_period_year_sequence');
            }
            if ($hasPeriodIndex) {
                $table->dropUnique('unique_period_sequence');
            }
        });
    }
};
