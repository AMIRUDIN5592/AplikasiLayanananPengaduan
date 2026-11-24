<?php

namespace Tests\Feature;

use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Tests\MysqlTestCase;

final class DistrictManagementTest extends MysqlTestCase
{
    public function test_admin_and_super_admin_can_manage_districts_with_server_side_datatable(): void
    {
        $admin = $this->user(Role::Admin);
        $superAdmin = $this->user(Role::SuperAdmin);

        $this->actingAs($admin)->get(route('admin.districts.index'))->assertOk()->assertSee('Master Kecamatan');
        $this->actingAs($superAdmin)->get(route('admin.districts.index'))->assertOk()->assertSee('Master Kecamatan');

        $this->actingAs($admin)
            ->post(route('admin.districts.store'), [
                'code' => '  kec-uji-01 ',
                'name' => 'Kecamatan Uji Barat',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.districts.index'));

        $district = District::query()->where('code', 'KEC-UJI-01')->sole();
        self::assertSame('Kecamatan Uji Barat', $district->name);
        self::assertTrue($district->is_active);

        $this->actingAs($admin)
            ->getJson(route('admin.districts.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => 'Uji Barat',
                'status' => 'active',
                'sort_by' => 'code',
                'sort_dir' => 'asc',
            ]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.code', 'KEC-UJI-01');

        $this->actingAs($admin)
            ->put(route('admin.districts.update', $district), [
                'code' => 'KEC-UJI-01',
                'name' => 'Kecamatan Uji Timur',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.districts.index'));

        self::assertSame('Kecamatan Uji Timur', $district->refresh()->name);

        $this->actingAs($admin)
            ->postJson(route('admin.districts.toggle-status', $district))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_active', false);

        self::assertFalse($district->refresh()->is_active);
    }

    public function test_customer_and_officer_cannot_access_master_districts(): void
    {
        foreach ([Role::Customer, Role::FieldOfficer] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('admin.districts.index'))->assertForbidden();
            $this->actingAs($user)->getJson(route('admin.districts.data'))->assertForbidden();
        }
    }
}
