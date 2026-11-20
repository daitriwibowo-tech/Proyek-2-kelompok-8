<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductWarrantyCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Cacat Produksi'],
            ['name' => 'Kerusakan Berat Komponen Pasca Penggunaan'],
            ['name' => 'Kerusakan Ringan Komponen Pasca Penggunaan'],
            ['name' => 'Kerusakan Akibat Kelalaian'],
            ['name' => 'Modifikasi Produk'],
        ];

        $now = now();
        
        // Menambahkan timestamp agar tidak error saat di-insert menggunakan DB::table
        foreach ($categories as &$category) {
            $category['created_at'] = $now;
            $category['updated_at'] = $now;
        }

        DB::table('product_warranty_categories')->insert($categories);
    }
}