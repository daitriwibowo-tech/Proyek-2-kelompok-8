<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class IotTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            ['id' => 1, 'name' => 'spr', 'component_category_id' => 1],
            ['id' => 2, 'name' => 'spha', 'component_category_id' => 1],
            ['id' => 3, 'name' => 'additional', 'component_category_id' => 2],
            ['id' => 4, 'name' => 'spr & spha', 'component_category_id' => 2],
        ];

        foreach ($types as $type) {
            DB::table('iot_types')->updateOrInsert(
                ['id' => $type['id']],
                [
                    'name' => $type['name'],
                    'component_category_id' => $type['component_category_id'],
                    'updated_at' => Carbon::now(),
                    'created_at' => Carbon::now()
                ]
            );
        }

        if (DB::getDriverName() === 'pgsql') {
            $maxId = DB::table('iot_types')->max('id') ?? 0;
            if ($maxId > 0) {
                DB::statement("SELECT setval(pg_get_serial_sequence('iot_types', 'id'), {$maxId})");
            }
        }
    }
}