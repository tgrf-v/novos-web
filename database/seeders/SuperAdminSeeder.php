<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Admin']
        );

        User::updateOrCreate(
            ['email' => 'superadmin@novos.com'],
            [
                'name' => 'Super Admin',
                'fullname' => 'Super Administrator',
                'password' => Hash::make('password'),
                'role_id' => $role->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
