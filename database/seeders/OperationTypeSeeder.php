<?php

namespace Database\Seeders;

use App\Models\OperationType;
use Illuminate\Database\Seeder;

class OperationTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $operations = [
            [
                'name' => 'Lebih Dari',
                'symbol' => '>',
            ],
            [
                'name' => 'Kurang Dari',
                'symbol' => '<',
            ],
            [
                'name' => 'Lebih Dari Sama Dengan',
                'symbol' => '>=',
            ],
            [
                'name' => 'Kurang Dari Sama Dengan',
                'symbol' => '<=',
            ],
            // [
            //     'name' => 'Sama Dengan',
            //     'symbol' => '=',
            // ],
            // [
            //     'name' => 'Penjumlahan',
            //     'symbol' => '+',
            // ],
            // [
            //     'name' => 'Pengurangan',
            //     'symbol' => '-',
            // ],
            // [
            //     'name' => 'Perkalian',
            //     'symbol' => '*',
            // ],
            // [
            //     'name' => 'Pembagian',
            //     'symbol' => '/',
            // ],
        ];

        foreach ($operations as $operation) {
            OperationType::firstOrCreate(
                ['symbol' => $operation['symbol']],
                ['name' => $operation['name']]
            );
        }
    }
}
