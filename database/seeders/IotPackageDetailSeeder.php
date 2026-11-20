<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IotPackageDetailSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('package_details')->insert([
            // Paket 1 - Basic
            [
                'package_id' => 1,
                'product_id' => 1,
                'qty' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 1,
                'product_id' => 2,
                'qty' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Paket 2 - Premium
            [
                'package_id' => 2,
                'product_id' => 1,
                'qty' => 8,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 2,
                'product_id' => 2,
                'qty' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Paket 3 - Business
            [
                'package_id' => 3,
                'product_id' => 1,
                'qty' => 12,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 3,
                'product_id' => 2,
                'qty' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}