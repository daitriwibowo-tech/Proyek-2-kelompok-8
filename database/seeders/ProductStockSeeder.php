<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductStockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stocks = [
            [
                'id' => 1,
                'product_id' => 1,
                'qty' => 12,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'product_id' => 2,
                'qty' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'product_id' => 3,
                'qty' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'product_id' => 4,
                'qty' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'product_id' => 5,
                'qty' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'product_id' => 6,
                'qty' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 7,
                'product_id' => 7,
                'qty' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        $now = now();
        
        foreach ($stocks as &$stock) {
            $stock['created_at'] = $now;
            $stock['updated_at'] = $now;
        }

        DB::table('product_stocks')->insert($stocks);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('product_stocks', 'id'), coalesce(max(id), 1)) FROM product_stocks;");
        }
    }
}