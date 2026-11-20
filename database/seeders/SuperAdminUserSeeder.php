<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminUserSeeder extends Seeder
{
    public function run()
    {
        $superAdminRole = Role::where('role_name', 'super admin')->first();
        
        if ($superAdminRole) {
            User::updateOrCreate(
                ['email' => 'superadmin@example.com'],
                [
                    'name' => 'Super Admin',
                    'username' => 'superadmin',
                    'email' => 'superadmin@example.com',
                    'password' => Hash::make('superadminpassword'),
                    'role_id' => $superAdminRole->id,
                    'profile_picture' => null
                ]
            );
        }
    }
}