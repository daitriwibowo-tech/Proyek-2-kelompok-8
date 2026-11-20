<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'paket'],
            ['name' => 'set'],
            ['name' => 'suku cadang'],
            ['name' => 'kuota'],
            ['name' => 'pendukung'],
        ];

        $now = now();
        
        foreach ($categories as &$category) {
            $category['created_at'] = $now;
            $category['updated_at'] = $now;
        }

        DB::table('product_categories')->insert($categories);
    }
}