<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $districtIds = District::query()
            ->whereIn('code', ['KEC-001', 'KEC-002'])
            ->pluck('id', 'code');

        $firstDistrictId = $districtIds['KEC-001'] ?? District::query()->orderBy('id')->value('id');
        $secondDistrictId = $districtIds['KEC-002'] ?? $firstDistrictId;

        $users = [
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => '123456',
                'role' => Role::SuperAdmin,
                'district_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Admin Operasional',
                'username' => 'admin',
                'password' => '123456',
                'role' => Role::Admin,
                'district_id' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'petugas1',
                'password' => '123456',
                'role' => Role::FieldOfficer,
                'district_id' => $firstDistrictId,
                'is_active' => true,
            ],
            [
                'name' => 'Rina Wijaya',
                'username' => 'petugas2',
                'password' => '123456',
                'role' => Role::FieldOfficer,
                'district_id' => $secondDistrictId,
                'is_active' => true,
            ],
            [
                'name' => 'Ahmad Fauzi',
                'username' => 'pelanggan1',
                'password' => '123456',
                'role' => Role::Customer,
                'district_id' => $firstDistrictId,
                'is_active' => true,
            ],
            [
                'name' => 'Siti Rahma',
                'username' => 'pelanggan2',
                'password' => '123456',
                'role' => Role::Customer,
                'district_id' => $secondDistrictId,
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
                    'district_id' => $user['district_id'],
                    'is_active' => $user['is_active'],
                ],
            );
        }
    }
}
