<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Client;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $clientRole = Role::where('role_name', 'client')->first();

        if (!$clientRole) {
            $this->command->error('Role client tidak ditemukan! Jalankan RolesTableSeeder terlebih dahulu.');
            return;
        }

        // Create multiple clients
        $clientsData = [
            [
                'name' => 'Ahmad Fauzi',
                'username' => 'Fauzi',
                'email' => 'Fauzi@gmail.com',
                'password' => Hash::make('password123'),
                'phone_number' => '081234567891',
                'rmu_name' => 'RMU Maju Jaya',
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'Budi',
                'email' => 'Budi@gmail.com',
                'password' => Hash::make('password123'),
                'phone_number' => '081234567892',
                'rmu_name' => 'RMU Sejahtera Abadi',
            ],
            [
                'name' => 'Hendra Wijaya',
                'username' => 'Hendra',
                'email' => 'Hendra@gmail.com',
                'password' => Hash::make('password123'),
                'phone_number' => '081234567893',
                'rmu_name' => 'RMU Berkah Sentosa',
            ],
        ];

        foreach ($clientsData as $clientData) {
            // Create user
            $user = User::create([
                'name' => $clientData['name'],
                'username' => $clientData['username'],
                'email' => $clientData['email'],
                'password' => $clientData['password'],
                'role_id' => $clientRole->id,
                'phone_number' => $clientData['phone_number'],
                'profile_picture' => null,
            ]);

            // Create client profile
            Client::create([
                'user_id' => $user->id,
                'rmu_name' => $clientData['rmu_name'],
            ]);

            $this->command->info("Client {$clientData['name']} created successfully!");
        }
    }
}