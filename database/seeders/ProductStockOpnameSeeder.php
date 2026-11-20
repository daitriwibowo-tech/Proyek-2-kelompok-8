<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductStockOpnameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('product_stock_opnames')->truncate();
        Schema::enableForeignKeyConstraints();

        DB::table('product_stock_opnames')->insert([
            [
                'id' => 1,
                'product_id' => 2,
                'qty_before' => 10,
                'qty_after' => 7,
                'description' => 'terjadi kerusakan setelah di crooscheck',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'product_id' => 1,
                'qty_before' => 10,
                'qty_after' => 12,
                'description' => 'penambahan 2 alat sp-r',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'product_id' => 3,
                'qty_before' => 10,
                'qty_after' => 9,
                'description' => 'dicuri 1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('product_stock_opnames', 'id'), coalesce(max(id), 1)) FROM product_stock_opnames;");
        }
    }
}