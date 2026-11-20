<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        $adminRole = Role::firstOrCreate(
            ['role_name' => 'admin'],
            ['created_at' => now(), 'updated_at' => now()]
        );

        User::create([
            'name' => 'administrator',
            'username' => 'admin',                          // tambahkan username (harus unik)
            'email' => 'adminpanel@sripintar.id',
            'password' => Hash::make('sripintar009988'),
            'role_id' => 2,
            'email_verified_at' => now(),
        ]);
        User::create([
            'name' => 'Admin',
            'username' => 'admin2',
            'email' => 'admin@sripintar.com',
            'password' => Hash::make('password123'),
            'role_id' => 2,
            'email_verified_at' => now(),
        ]);
    }
}
