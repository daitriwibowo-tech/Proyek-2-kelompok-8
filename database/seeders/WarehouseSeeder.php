<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Warehouse;
use App\Models\Address;
use App\Models\Client;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::all();

        if ($clients->isEmpty()) {
            $this->command->error('Tidak ada client! Jalankan ClientUserSeeder terlebih dahulu.');
            return;
        }

        foreach ($clients as $client) {
            $addresses = Address::where('client_id', $client->id)->get();

            if ($addresses->isEmpty()) {
                $this->command->error("Client {$client->id} tidak memiliki alamat! Jalankan AddressesTableSeeder terlebih dahulu.");
                continue;
            }

            // Create multiple warehouses for each client
            $warehouseNames = ['Gudang Sentral', 'Gudang Logistik', 'Gudang Pengolahan'];

            foreach ($warehouseNames as $index => $name) {
                $address = $addresses->get($index % $addresses->count());

                Warehouse::create([
                    'address_id' => $address->id,
                    'name' => $name . ' - ' . $client->rmu_name,
                ]);
            }
        }

        $this->command->info('Warehouses created successfully!');
    }
}