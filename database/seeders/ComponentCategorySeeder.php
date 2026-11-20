<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ComponentCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['id' => 1, 'name' => 'main'],
            ['id' => 2, 'name' => 'support'],
        ];

        foreach ($categories as $cat) {
            DB::table('component_categories')->updateOrInsert(
                ['id' => $cat['id']],
                ['name' => $cat['name'], 'updated_at' => Carbon::now(), 'created_at' => Carbon::now()]
            );
        }

        if (DB::getDriverName() === 'pgsql') {
            $maxId = DB::table('component_categories')->max('id') ?? 0;
            if ($maxId > 0) {
                DB::statement("SELECT setval(pg_get_serial_sequence('component_categories', 'id'), {$maxId})");
            }
        }
    }
}
