<?php

namespace Database\Seeders;

use App\Models\TicketCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TicketCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        TicketCategory::truncate();
        Schema::enableForeignKeyConstraints();

        $categories = [
            [
                'id' => 1,
                'description' => 'penyajian data',
                'is_active' => true,
            ],
            [
                'id' => 2,
                'description' => 'konektivitas',
                'is_active' => true,
            ],
            [
                'id' => 3,
                'description' => 'kerusakan fisik',
                'is_active' => true,
            ],
            [
                'id' => 4,
                'description' => 'pembayaran',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $catData) {
            TicketCategory::create([
                'id' => $catData['id'],
                'description' => $catData['description'],
                'is_active' => $catData['is_active'],
            ]);
        }
    }
}
