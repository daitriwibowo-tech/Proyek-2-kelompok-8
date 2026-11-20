<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('products')->truncate();
        Schema::enableForeignKeyConstraints();

        DB::table('products')->insert([
            [
                'id' => 1,
                'name' => 'SP-R',
                'iot_type_id' => 1,
                'product_category_id' => 2,
                'min_qty' => 1,
                'unit_id' => null,
                'buy_price' => 400000,
                'sell_price' => 500000,
                'installation_cost_id' => null,
                'weight' => 0,
                'warranty_duration' => 0,
                'description' => null,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'SP-HA',
                'iot_type_id' => 2,
                'product_category_id' => 2,
                'min_qty' => 1,
                'unit_id' => null,
                'buy_price' => 120000,
                'sell_price' => 150000,
                'installation_cost_id' => null,
                'weight' => 0,
                'warranty_duration' => 0,
                'description' => null,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'csm v2',
                'iot_type_id' => 1,
                'product_category_id' => 3,
                'min_qty' => 1,
                'unit_id' => 3,
                'buy_price' => 60000,
                'sell_price' => 65000,
                'installation_cost_id' => 6,
                'weight' => 0,
                'warranty_duration' => 0,
                'description' => '0.5 g',
                'is_visible' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'name' => 'dht22',
                'iot_type_id' => 1,
                'product_category_id' => 3,
                'min_qty' => 1,
                'unit_id' => 3,
                'buy_price' => 22000,
                'sell_price' => 26000,
                'installation_cost_id' => 6,
                'weight' => 0,
                'warranty_duration' => 0,
                'description' => '0.5 g',
                'is_visible' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'name' => 'as stainless 6mm',
                'iot_type_id' => 1,
                'product_category_id' => 3,
                'min_qty' => 2,
                'unit_id' => 3,
                'buy_price' => 15000,
                'sell_price' => 20000,
                'installation_cost_id' => 6,
                'weight' => 0,
                'warranty_duration' => 0,
                'description' => '0.3 g',
                'is_visible' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'name' => 'pt100',
                'iot_type_id' => 2,
                'product_category_id' => 3,
                'min_qty' => 1,
                'unit_id' => 3,
                'buy_price' => 94000,
                'sell_price' => 100000,
                'installation_cost_id' => 6,
                'weight' => 0,
                'warranty_duration' => 0,
                'description' => '0.5 g',
                'is_visible' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 7,
                'name' => '7-segments 3 digit',
                'iot_type_id' => 4,
                'product_category_id' => 3,
                'min_qty' => 1,
                'unit_id' => 3,
                'buy_price' => 10000,
                'sell_price' => 15000,
                'installation_cost_id' => 6,
                'weight' => 0,
                'warranty_duration' => 0,
                'description' => '0.5 g',
                'is_visible' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Sinkronisasi sequence ID di PostgreSQL agar insert data baru via aplikasi tidak error
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('products', 'id'), coalesce(max(id), 1)) FROM products;");
        }
    }
}