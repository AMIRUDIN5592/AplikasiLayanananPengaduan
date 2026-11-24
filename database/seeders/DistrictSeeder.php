<?php

namespace Database\Seeders;

use App\Modules\Districts\Infrastructure\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        $districts = [
            ['code' => 'KEC-001', 'name' => 'Kecamatan Sukajadi', 'is_active' => true],
            ['code' => 'KEC-002', 'name' => 'Kecamatan Coblong', 'is_active' => true],
            ['code' => 'KEC-003', 'name' => 'Kecamatan Cicendo', 'is_active' => true],
            ['code' => 'KEC-004', 'name' => 'Kecamatan Andir', 'is_active' => true],
            ['code' => 'KEC-005', 'name' => 'Kecamatan Antapani', 'is_active' => true],
            ['code' => 'KEC-006', 'name' => 'Kecamatan Arcamanik', 'is_active' => true],
            ['code' => 'KEC-007', 'name' => 'Kecamatan Buahbatu', 'is_active' => true],
            ['code' => 'KEC-008', 'name' => 'Kecamatan Cibeunying Kaler', 'is_active' => true],
            ['code' => 'KEC-009', 'name' => 'Kecamatan Kiaracondong', 'is_active' => true],
            ['code' => 'KEC-010', 'name' => 'Kecamatan Lengkong', 'is_active' => true],
        ];

        foreach ($districts as $district) {
            District::query()->updateOrCreate(
                ['code' => $district['code']],
                [
                    'name' => $district['name'],
                    'is_active' => $district['is_active'],
                ],
            );
        }
    }
}
