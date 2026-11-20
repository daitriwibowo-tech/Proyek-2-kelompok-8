<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            ['name' => 'set'],
            ['name' => 'box'],
            ['name' => 'pcs'],
            ['name' => 'meter'],
            ['name' => 'chance'],
        ];

        $now = now();
        
        foreach ($units as &$unit) {
            $unit['created_at'] = $now;
            $unit['updated_at'] = $now;
        }

        DB::table('units')->insert($units);
    }
}