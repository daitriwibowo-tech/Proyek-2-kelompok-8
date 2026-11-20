<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['id' => 1, 'role_name' => 'super admin'],
            ['id' => 2, 'role_name' => 'admin'],
            ['id' => 3, 'role_name' => 'technician'],
            ['id' => 4, 'role_name' => 'client'],
            ['id' => 5, 'role_name' => 'operator'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['id' => $role['id']],
                ['role_name' => $role['role_name']]
            );
        }
    }
}
