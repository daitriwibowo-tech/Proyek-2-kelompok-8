<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class SriPintarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Mengisi data simulasi operasional Sri Pintar IoT yang selaras dengan UI Flutter.
     * Seluruh data alamat & koordinat disesuaikan khusus untuk wilayah Kabupaten Indramayu.
     */
    public function run(): void
    {
        if (DB::table('notification_types')->count() === 0) {
            $this->call(NotificationTypeSeeder::class);
        }
        if (DB::table('products')->count() === 0) {
            $this->call(ProductSeeder::class);
        }
        if (DB::table('iot_packages')->count() === 0) {
            $this->call(IotPackageSeeder::class);
        }
        if (DB::table('iot_package_details')->count() === 0) {
            $this->call(IotPackageDetailSeeder::class);
        }

        // 1. Mengisi Master Data Peran (Roles)
        DB::table('roles')->updateOrInsert(['role_name' => 'admin'], ['created_at' => now(), 'updated_at' => now()]);
        $adminRoleId = DB::table('roles')->where('role_name', 'admin')->value('id');

        DB::table('roles')->updateOrInsert(['role_name' => 'teknisi'], ['created_at' => now(), 'updated_at' => now()]);
        $teknisiRoleId = DB::table('roles')->where('role_name', 'teknisi')->value('id');

        DB::table('roles')->updateOrInsert(['role_name' => 'client'], ['created_at' => now(), 'updated_at' => now()]);
        $clientRoleId = DB::table('roles')->where('role_name', 'client')->value('id');

        $adminId = DB::table('users')->insertGetId([
            'name' => 'Ahmad Sunandar',
            'email' => 'admin@sripintar.com',
            'username' => 'sunandar',
            'phone_number' => '628123456789',
            'password' => Hash::make('password123'),
            'role_id' => $adminRoleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $clientUserId = DB::table('users')->insertGetId([
            'name' => 'Bpk. Jayadi',
            'email' => 'jayadi@gmail.com',
            'username' => 'jayadi',
            'phone_number' => '628122334455',
            'password' => Hash::make('password123'),
            'role_id' => $clientRoleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $clientId = DB::table('clients')->insertGetId([
            'user_id' => $clientUserId,
            'rmu_name' => 'RMU Jatibarang Sejahtera',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $addressId = DB::table('addresses')->insertGetId([
            'client_id' => $clientId,
            'label' => 'Gudang Utama Indramayu',
            'subdistrict_id' => '120',
            'subdistrict_name' => 'Jatibarang Baru',
            'district_name' => 'Jatibarang',
            'city_name' => 'Indramayu',
            'province_name' => 'Jawa Barat',
            'postal_code' => '45273',
            'full_address' => 'Desa Jatibarang Baru RT 04/RW 02, Kecamatan Jatibarang, Kabupaten Indramayu, Jawa Barat',
            'latitude' => -6.474600,
            'longitude' => 108.312500,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 5. Mengisi Master Data Jenis Alat IoT (Iot Types)
        $tombakTypeId = DB::table('iot_types')->insertGetId([
            'name' => 'Tombak',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $pembakarTypeId = DB::table('iot_types')->insertGetId([
            'name' => 'Pembakar',
            'created_at' => now(),
            'updated_at' => now(),
        ]);


        DB::table('installation_sop_steps')->insert([
            [
                'title' => 'Verifikasi kelayakan fisik perangkat IoT.',
                'description' => 'Pastikan casing kokoh, baterai penuh, dan antena tidak patah.',
                'sequence' => 1,
                'device_type' => 'Semua',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Tempatkan sensor di titik pengukuran optimal.',
                'description' => 'Tusuk sensor tombak ke bagian dalam karung gabah.',
                'sequence' => 2,
                'device_type' => 'Tombak',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Hubungkan sumber daya perangkat.',
                'description' => 'Nyalakan sakelar daya utama dan amati indikator LED.',
                'sequence' => 3,
                'device_type' => 'Semua',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Lakukan pengujian telemetri data pertama.',
                'description' => 'Amati pengiriman data detak jantung (Heartbeat) ke server Laravel.',
                'sequence' => 4,
                'device_type' => 'Semua',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
