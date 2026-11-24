<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => '123456',
                'role' => Role::SuperAdmin,
                'is_active' => true,
            ],
            [
                'name' => 'Admin Operasional',
                'username' => 'admin',
                'password' => '123456',
                'role' => Role::Admin,
                'is_active' => true,
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'petugas1',
                'password' => '123456',
                'role' => Role::FieldOfficer,
                'is_active' => true,
            ],
            [
                'name' => 'Rina Wijaya',
                'username' => 'petugas2',
                'password' => '123456',
                'role' => Role::FieldOfficer,
                'is_active' => true,
            ],
            [
                'name' => 'Ahmad Fauzi',
                'username' => 'pelanggan1',
                'password' => '123456',
                'role' => Role::Customer,
                'is_active' => true,
            ],
            [
                'name' => 'Siti Rahma',
                'username' => 'pelanggan2',
                'password' => '123456',
                'role' => Role::Customer,
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['username' => $user['username']],
                [
                    'name' => $user['name'],
                    'password' => $user['password'],
                    'role' => $user['role'],
                    'is_active' => $user['is_active'],
                ],
            );
        }
    }
}
