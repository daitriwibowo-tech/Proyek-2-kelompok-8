<?php

namespace Database\Seeders;

use App\Models\GrainType;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class GrainTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $grainTypes = [
            ['name' => 'IR64', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Ciherang', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Mekongga', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Inpari 32', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Membramo', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Sintanur', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Cisokan', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Inpago 12', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Logawa', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Pandawara', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Inpari 12', 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ];

        foreach ($grainTypes as $grainType) {
            GrainType::create($grainType);
        }
    }
}