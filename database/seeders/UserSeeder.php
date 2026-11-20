<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        $users = [
            [
                'name' => 'Antoni',
                'username' => 'anton',
                'email' => 'anton@gmail.com',
                'email_verified_at' => '2026-02-02',
                'password' => Hash::make('anton123'),
                'profile_picture' => 'anton.jpg',
                'role_id' => 4,
                'created_at' => now(),
            ],
            [
                'name' => 'Hendrawan',
                'username' => 'hendra',
                'email' => 'hendra@gmail.com',
                'email_verified_at' => '2026-02-13',
                'password' => Hash::make('hendra123'),
                'profile_picture' => 'hendra.jpg',
                'role_id' => 4,
                'created_at' => now(),
            ],
            [
                'name' => 'susanto',
                'username' => 'susanto',
                'email' => 'susanto@gmail.com',
                'email_verified_at' => '2026-02-26',
                'password' => Hash::make('susanto123'),
                'profile_picture' => 'susanto.jpg',
                'role_id' => 4,
                'created_at' => now(),
            ],
            [
                'name' => 'jamaludin',
                'username' => 'jamal',
                'email' => 'jamal@gmail.com',
                'email_verified_at' => '2026-03-12',
                'password' => Hash::make('jamal123'),
                'profile_picture' => 'jamal.jpg',
                'role_id' => 3,
                'created_at' => now(),
            ],
            [
                'name' => 'Udin',
                'username' => 'udin',
                'email' => 'udin@gmail.com',
                'email_verified_at' => '2026-03-19',
                'password' => Hash::make('udin1234'),
                'profile_picture' => 'udin.jpg',
                'role_id' => 3,
                'created_at' => now(),
            ],
            [
                'name' => 'Asepia',
                'username' => 'asep',
                'email' => 'asep@gmail.com',
                'email_verified_at' => '2026-04-01',
                'password' => Hash::make('asep1234'),
                'profile_picture' => 'asep.jpg',
                'role_id' => 3,
                'created_at' => now(),
            ],
            [
                'name' => 'Angga Putra',
                'username' => 'angga',
                'email' => 'angga@gmail.com',
                'email_verified_at' => '2026-04-20',
                'password' => Hash::make('angga123'),
                'profile_picture' => 'angga.jpg',
                'role_id' => 3,
                'created_at' => now(),
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']], // Cek berdasarkan email
                $user // Jika tidak ada, insert
            );
        }

        // Reset sequence
        $maxId = DB::table('users')->max('id');
        if ($maxId) {
            DB::statement("SELECT setval('users_id_seq', $maxId)");
            $this->command->info("Sequence users_id_seq reset to: {$maxId}");
        }
    }
}
