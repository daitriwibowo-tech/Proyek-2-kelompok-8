<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductWarrantySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $warranties = [
            [
                'product_id' => 1,
                'product_warranty_category_id' => 1,
                'warranty_percent_admin' => 100,
                'warranty_percent_client' => 0,
                'warranty_tc' => 'Kerusakan akibat cacat produksi sejak awal penggunaan.',
            ],
            [
                'product_id' => 1,
                'product_warranty_category_id' => 2,
                'warranty_percent_admin' => 70,
                'warranty_percent_client' => 30,
                'warranty_tc' => 'Sensor mengalami kerusakan dalam masa garansi.',
            ],
            [
                'product_id' => 1,
                'product_warranty_category_id' => 3,
                'warranty_percent_admin' => 50,
                'warranty_percent_client' => 50,
                'warranty_tc' => 'Kerusakan ringan yang masih dapat diperbaiki.',
            ],
            [
                'product_id' => 1,
                'product_warranty_category_id' => 4,
                'warranty_percent_admin' => 0,
                'warranty_percent_client' => 100,
                'warranty_tc' => 'Produk rusak karena jatuh, terkena air, atau penggunaan yang tidak sesuai.',
            ],
            [
                'product_id' => 1,
                'product_warranty_category_id' => 5,
                'warranty_percent_admin' => 0,
                'warranty_percent_client' => 100,
                'warranty_tc' => 'Produk telah dibongkar atau dimodifikasi tanpa izin.',
            ],
        ];

        $now = now();
        
        foreach ($warranties as &$warranty) {
            $warranty['created_at'] = $now;
            $warranty['updated_at'] = $now;
        }

        DB::table('product_warranties')->insert($warranties);
    }
}