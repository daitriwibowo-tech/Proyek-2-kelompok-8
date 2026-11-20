<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InstallationCostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $installationCosts = [
            ['name' => 'sangat sulit', 'cost' => 100000.00],
            ['name' => 'sulit', 'cost' => 75000.00],
            ['name' => 'menengah', 'cost' => 50000.00],
            ['name' => 'mudah', 'cost' => 25000.00],
            ['name' => 'sangat mudah', 'cost' => 10000.00],
            ['name' => 'gratis', 'cost' => 0.00],
        ];

        $now = now();
        
        // Menambahkan created_at dan updated_at agar tabel tidak error jika timestamps aktif
        foreach ($installationCosts as &$cost) {
            $cost['created_at'] = $now;
            $cost['updated_at'] = $now;
        }

        DB::table('installation_costs')->insert($installationCosts);
    }
}