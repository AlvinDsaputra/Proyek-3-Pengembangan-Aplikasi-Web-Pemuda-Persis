<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;

class AsetSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Aset Tetap', 'Habis Pakai', 'Digital'] as $name) {
            AssetType::firstOrCreate(['name' => $name]);
        }

        foreach (['Baik', 'Rusak', 'Hilang'] as $name) {
            AssetCondition::firstOrCreate(['name' => $name]);
        }
    }
}
