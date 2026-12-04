<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class IotDeviceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ambil ID dari iot_types yang sudah ada
        $typeIds = DB::table('iot_types')->pluck('id', 'name')->toArray();

        $devices = [
            [
                'iot_type_id' => $typeIds['spr'] ?? 1,
                'device_name' => 'sri_tmb_test400_001',
                'status' => 'normal',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'iot_type_id' => $typeIds['spr'] ?? 1,
                'device_name' => 'sri_tmb_test400_002',
                'status' => 'normal',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'iot_type_id' => $typeIds['spha'] ?? 2,
                'device_name' => 'sri_pmn_test400_003',
                'status' => 'normal',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ];

        DB::table('iot_devices')->insert($devices);
    }
}
