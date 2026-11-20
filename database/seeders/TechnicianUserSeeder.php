<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TechnicianUserSeeder extends Seeder
{
    public function run()
    {
        $technicianRole = Role::where('role_name', 'technician')->first();
        
        if ($technicianRole) {
            $technicians = [
                [
                    'email' => 'asep02@gmail.com',
                    'name' => 'Asep Komarudin',
                    'username' => 'asep02',
                ],
                [
                    'email' => 'budi_tech@gmail.com',
                    'name' => 'Budi Setiawan',
                    'username' => 'budi_tech',
                ],
                [
                    'email' => 'cecep_tech@gmail.com',
                    'name' => 'Cecep Supriatna',
                    'username' => 'cecep_tech',
                ],
                [
                    'email' => 'dedi_tech@gmail.com',
                    'name' => 'Dedi Hermawan',
                    'username' => 'dedi_tech',
                ],
                [
                    'email' => 'eko_tech@gmail.com',
                    'name' => 'Eko Prasetyo',
                    'username' => 'eko_tech',
                ],
                [
                    'email' => 'fajar_tech@gmail.com',
                    'name' => 'Fajar Ramadhan',
                    'username' => 'fajar_tech',
                ],
                [
                    'email' => 'guntur_tech@gmail.com',
                    'name' => 'Guntur Prabowo',
                    'username' => 'guntur_tech',
                ],
                [
                    'email' => 'hendra_tech@gmail.com',
                    'name' => 'Hendra Wijaya',
                    'username' => 'hendra_tech',
                ],
                [
                    'email' => 'indra_tech@gmail.com',
                    'name' => 'Indra Kusuma',
                    'username' => 'indra_tech',
                ],
                [
                    'email' => 'joko_tech@gmail.com',
                    'name' => 'Joko Susilo',
                    'username' => 'joko_tech',
                ],
            ];

            foreach ($technicians as $techData) {
                $user = User::updateOrCreate(
                    ['email' => $techData['email']],
                    [
                        'name' => $techData['name'],
                        'username' => $techData['username'],
                        'email' => $techData['email'],
                        'password' => Hash::make('password123'),
                        'role_id' => $technicianRole->id,
                        'email_verified_at' => now(),
                        'profile_picture' => null
                    ]
                );

                \App\Models\Technician::updateOrCreate(
                    ['user_id' => $user->id],
                    ['is_approved' => true]
                );
            }
        }
    }
}