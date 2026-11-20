<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NotificationTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('notification_types')->insert([
            // Tipe umum (default)
            [
                'id' => 1,
                'name' => 'info',
                'json_key' => 'info_id',
                'created_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'alert',
                'json_key' => 'alert_id',
                'created_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'promo',
                'json_key' => 'promo_id',
                'created_at' => now(),
            ],
            // Tipe spesifik sistem
            [
                'id' => 4,
                'name' => 'pembelian_paket',
                'json_key' => 'order_id',
                'created_at' => now(),
            ],
            [
                'id' => 5,
                'name' => 'pembelian_token',
                'json_key' => 'order_id',
                'created_at' => now(),
            ],
            [
                'id' => 6,
                'name' => 'penggunaan_token',
                'json_key' => 'token_transaction_id',
                'created_at' => now(),
            ],
            [
                'id' => 7,
                'name' => 'status_pesanan',
                'json_key' => 'order_id',
                'created_at' => now(),
            ],
            [
                'id' => 8,
                'name' => 'jadwal_pemasangan',
                'json_key' => 'installation_schedule_id',
                'created_at' => now(),
            ],
            [
                'id' => 9,
                'name' => 'status_pemasangan',
                'json_key' => 'installation_schedule_id',
                'created_at' => now(),
            ],
            [
                'id' => 10,
                'name' => 'reschedule',
                'json_key' => 'installation_schedule_id',
                'created_at' => now(),
            ],
        ]);
    }
}