<?php

namespace Database\Seeders;

use App\Models\TicketSubCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TicketSubCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        TicketSubCategory::truncate();
        Schema::enableForeignKeyConstraints();

        $subCategories = [
            // Category 1: penyajian data
            ['ticket_category_id' => 1, 'description' => 'aplikasi mobile'],
            ['ticket_category_id' => 1, 'description' => 'aplikasi web'],
            ['ticket_category_id' => 1, 'description' => 'perangkat SPR'],
            ['ticket_category_id' => 1, 'description' => 'perangkat SPHA'],

            // Category 2: konektivitas
            ['ticket_category_id' => 2, 'description' => 'aplikasi mobile'],
            ['ticket_category_id' => 2, 'description' => 'aplikasi web'],
            ['ticket_category_id' => 2, 'description' => 'perangkat SPR'],
            ['ticket_category_id' => 2, 'description' => 'perangkat SPHA'],

            // Category 3: kerusakan fisik
            ['ticket_category_id' => 3, 'description' => 'perangkat SPR'],
            ['ticket_category_id' => 3, 'description' => 'perangkat SPHA'],

            // Category 4: pembayaran
            ['ticket_category_id' => 4, 'description' => 'token'],
            ['ticket_category_id' => 4, 'description' => 'perangkat SPR'],
            ['ticket_category_id' => 4, 'description' => 'perangkat SPHA'],
        ];

        foreach ($subCategories as $subCat) {
            TicketSubCategory::create([
                'ticket_category_id' => $subCat['ticket_category_id'],
                'description' => $subCat['description'],
                'is_active' => true,
            ]);
        }
    }
}
