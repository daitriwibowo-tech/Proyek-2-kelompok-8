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
            ['name' => 'IR64', 'bulk_density' => 525.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Ciherang', 'bulk_density' => 515.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Mekongga', 'bulk_density' => 515.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Inpari 32', 'bulk_density' => 524.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Membramo', 'bulk_density' => 524.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Sintanur', 'bulk_density' => 524.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Cisokan', 'bulk_density' => 535.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Inpago 12', 'bulk_density' => 524.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Logawa', 'bulk_density' => 524.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Pandawara', 'bulk_density' => 524.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['name' => 'Inpari 12', 'bulk_density' => 524.00, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ];

        foreach ($grainTypes as $grainType) {
            GrainType::create($grainType);
        }
    }
}