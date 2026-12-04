<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Facades\Hash;
use Tests\MysqlTestCase;

final class OfficerManagementTest extends MysqlTestCase
{
    public function test_admin_and_super_admin_can_manage_officers_linked_to_districts(): void
    {
        $admin = $this->user(Role::Admin);
        $superAdmin = $this->user(Role::SuperAdmin);
        $districtA = $this->district();
        $districtB = $this->district();

        $this->actingAs($admin)->get(route('admin.officers.index'))->assertOk()->assertSee('Master Petugas Lapangan');
        $this->actingAs($superAdmin)->get(route('admin.officers.index'))->assertOk()->assertSee('Master Petugas Lapangan');

        $this->actingAs($admin)
            ->post(route('admin.officers.store'), [
                'name' => 'Petugas Wilayah A',
                'username' => 'petugas.wilayah.a',
                'district_id' => $districtA->id,
                'password' => '123456',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.officers.index'));

        $officer = User::query()->where('username', 'petugas.wilayah.a')->sole();
        self::assertSame(Role::FieldOfficer, $officer->role);
        self::assertSame($districtA->id, $officer->district_id);
        self::assertTrue(Hash::check('123456', $officer->password));

        $this->actingAs($admin)
            ->getJson(route('admin.officers.data', [
                'draw' => 1,
                'district' => $districtA->id,
                'search' => 'petugas.wilayah.a',
            ]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.district_id', $districtA->id)
            ->assertJsonPath('data.0.district_edit_url', route('admin.districts.edit', $districtA->id));

        $this->actingAs($admin)
            ->put(route('admin.officers.update', $officer), [
                'name' => 'Petugas Pindah Wilayah B',
                'username' => 'petugas.wilayah.a',
                'district_id' => $districtB->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.officers.index'));

        self::assertSame($districtB->id, $officer->refresh()->district_id);
        self::assertSame('Petugas Pindah Wilayah B', $officer->name);

        $this->actingAs($admin)
            ->postJson(route('admin.officers.toggle-status', $officer))
            ->assertOk()
            ->assertJsonPath('is_active', false);

        self::assertFalse($officer->refresh()->is_active);
    }

    public function test_admin_cannot_modify_non_officer_accounts_through_master_officers(): void
    {
        $admin = $this->user(Role::Admin);
        $superAdmin = $this->user(Role::SuperAdmin);
        $customer = $this->user(Role::Customer);

        $this->actingAs($admin)->get(route('admin.officers.edit', $superAdmin))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.officers.toggle-status', $superAdmin))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.officers.edit', $customer))->assertNotFound();
    }

    public function test_customer_and_officer_cannot_access_master_officers(): void
    {
        foreach ([Role::Customer, Role::FieldOfficer] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('admin.officers.index'))->assertForbidden();
            $this->actingAs($user)->getJson(route('admin.officers.data'))->assertForbidden();
        }
    }
}
