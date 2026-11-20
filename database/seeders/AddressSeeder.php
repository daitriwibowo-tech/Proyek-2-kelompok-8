<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Address;
use App\Models\Client;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::all();

        if ($clients->isEmpty()) {
            $this->command->error('Tidak ada client! Jalankan ClientUserSeeder terlebih dahulu.');
            return;
        }

        // Data alamat yang berbeda untuk setiap client
        $addressConfigs = [
            [
                // Untuk Client 1
                [
                    'label' => 'Gudang Utama',
                    'subdistrict_id' => '16137',
                    'subdistrict_name' => 'LEGOK',
                    'district_name' => 'LOHBENER',
                    'city_name' => 'INDRAMAYU',
                    'province_name' => 'JAWA BARAT',
                    'postal_code' => '45252',
                    'full_address' => 'Jl. Raya Pantura No. 45',
                    'is_default' => true,
                    'latitude' => '-6.408095046348271',
                    'longitude' => '108.2810259921479'
                ],
                [
                    'label' => 'Kantor Pusat',
                    'subdistrict_id' => '16058',
                    'subdistrict_name' => 'TEGALGIRANG',
                    'district_name' => 'BANGODUA',
                    'city_name' => 'INDRAMAYU',
                    'province_name' => 'JAWA BARAT',
                    'postal_code' => '45261',
                    'full_address' => 'Jl. Merdeka No. 123',
                    'is_default' => false,
                    'latitude' => '-6.388935159178937',
                    'longitude' => '108.301753652148'
                ]
            ],
            [
                // Untuk Client 2
                [
                    'label' => 'Gudang Sentral',
                    'subdistrict_id' => '16305',
                    'subdistrict_name' => 'PASEKAN',
                    'district_name' => 'PASEKAN',
                    'city_name' => 'INDRAMAYU',
                    'province_name' => 'JAWA BARAT',
                    'postal_code' => '45228',
                    'full_address' => 'Jl. Pasekan Raya No. 10',
                    'is_default' => true,
                    'latitude' => '-6.388935159178937',
                    'longitude' => '108.301753652148'
                ],
                [
                    'label' => 'Cabang Cirebon',
                    'subdistrict_id' => '16097',
                    'subdistrict_name' => 'JATIBARANG',
                    'district_name' => 'JATIBARANG',
                    'city_name' => 'INDRAMAYU',
                    'province_name' => 'JAWA BARAT',
                    'postal_code' => '45273',
                    'full_address' => 'Jl. Cirebon Raya No. 55',
                    'is_default' => false,
                    'latitude' => '-6.388935159178937',
                    'longitude' => '108.301753652148'
                ]
            ],
            [
                // Untuk Client 3
                [
                    'label' => 'Gudang Logistik',
                    'subdistrict_id' => '16058',
                    'subdistrict_name' => 'TEGALGIRANG',
                    'district_name' => 'BANGODUA',
                    'city_name' => 'INDRAMAYU',
                    'province_name' => 'JAWA BARAT',
                    'postal_code' => '45261',
                    'full_address' => 'Jl. Logistik No. 88',
                    'is_default' => true,
                    'latitude' => '-6.388935159178937',
                    'longitude' => '108.301753652148'
                ],
                [
                    'label' => 'Kantor Operasional',
                    'subdistrict_id' => '16305',
                    'subdistrict_name' => 'PASEKAN',
                    'district_name' => 'PASEKAN',
                    'city_name' => 'INDRAMAYU',
                    'province_name' => 'JAWA BARAT',
                    'postal_code' => '45228',
                    'full_address' => 'Jl. Operasional No. 22',
                    'is_default' => false,
                    'latitude' => '-6.388935159178937',
                    'longitude' => '108.301753652148'
                ]
            ]
        ];

        foreach ($clients as $index => $client) {
            // Ambil konfigurasi alamat sesuai index client
            $clientAddresses = $addressConfigs[$index] ?? $addressConfigs[0];
            
            foreach ($clientAddresses as $addressData) {
                Address::create(array_merge($addressData, [
                    'client_id' => $client->id,
                ]));
            }
        }

        $this->command->info('Addresses created successfully for ' . $clients->count() . ' clients with different addresses!');
    }
}