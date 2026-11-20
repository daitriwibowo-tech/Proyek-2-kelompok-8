<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IotPackageBenefitSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('package_benefits')->insert([
            // Paket 1 - Basic
            [
                'package_id' => 1,
                'benefit' => '4 Sensor Tombak/Gabah',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 1,
                'benefit' => '1 Sensor Pembakar/Pengaduk',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 1,
                'benefit' => 'Monitoring Real-time',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 1,
                'benefit' => 'Aplikasi Web & Mobile',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Paket 2 - Premium
            [
                'package_id' => 2,
                'benefit' => '8 Sensor Tombak/Gabah',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 2,
                'benefit' => '2 Sensor Pembakar/Pengaduk',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 2,
                'benefit' => 'Monitoring Real-time',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 2,
                'benefit' => 'Aplikasi Web & Mobile',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Paket 3 - Business
            [
                'package_id' => 3,
                'benefit' => '12 Sensor Tombak/Gabah',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 3,
                'benefit' => '3 Sensor Pembakar/Pengaduk',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 3,
                'benefit' => 'Aplikasi Web & Mobile',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'package_id' => 3,
                'benefit' => 'Analytics Dashboard',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}