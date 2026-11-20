<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BedDryer;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Schema;

class BedDryerSeeder extends Seeder
{
    public function run(): void
    {
        // Hapus semua data bed dryer lama (opsional)
        Schema::disableForeignKeyConstraints();
        BedDryer::truncate();
        Schema::enableForeignKeyConstraints();

        $warehouses = Warehouse::all();

        if ($warehouses->isEmpty()) {
            $this->command->error('Tidak ada warehouse! Jalankan WarehousesTableSeeder terlebih dahulu.');
            return;
        }

        // Jumlah FIX untuk setiap warehouse
        $bedDryerNames = [
            'BD-A-01',
            'BD-B-02',
            'BD-C-03',
            'BD-D-04',
            'BD-E-05',
        ];

        // Dimensi realistis untuk masing-masing bed dryer (dalam meter)
        $dimensions = [
            ['length' => 6.50, 'width' => 2.20, 'height' => 1.20],
            ['length' => 8.00, 'width' => 2.40, 'height' => 1.50],
            ['length' => 10.00, 'width' => 2.50, 'height' => 1.60],
            ['length' => 12.00, 'width' => 3.00, 'height' => 1.80],
            ['length' => 5.50, 'width' => 2.00, 'height' => 1.00],
        ];

        foreach ($warehouses as $warehouse) {
            // Tentukan jumlah FIX, misal 5 bed dryer per warehouse
            $numBedDryers = 5; // <-- TIDAK RANDOM, FIX 5
            $names = array_slice($bedDryerNames, 0, $numBedDryers);

            foreach ($names as $index => $name) {
                BedDryer::create([
                    'warehouse_id' => $warehouse->id,
                    'name' => $name . '-' . $warehouse->id,
                    'length' => $dimensions[$index]['length'],
                    'width' => $dimensions[$index]['width'],
                    'height' => $dimensions[$index]['height'],
                ]);
            }

            $this->command->info("{$numBedDryers} bed dryers created for warehouse: {$warehouse->name}");
        }

        $this->command->info('Bed dryers created successfully!');
    }
}
