<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TokenPackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('token_packages')->insert([
            [
                'id' => 1,
                'name' => 'Basic',
                'price_token_package' => 100000,
                'token_qty' => 10,
                'created_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Premium',
                'price_token_package' => 200000,
                'token_qty' => 25,
                'created_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'Business',
                'price_token_package' => 300000,
                'token_qty' => 40,
                'created_at' => now(),
            ],
        ]);
    }
}
