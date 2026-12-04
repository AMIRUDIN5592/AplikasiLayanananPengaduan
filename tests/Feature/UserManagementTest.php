<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Facades\Hash;
use Tests\MysqlTestCase;

final class UserManagementTest extends MysqlTestCase
{
    public function test_super_admin_can_create_update_filter_and_toggle_users(): void
    {
        $superAdmin = $this->user(Role::SuperAdmin);
        $district = $this->district();

        $this->actingAs($superAdmin)
            ->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertSee('Manajemen Pengguna');

        $this->actingAs($superAdmin)
            ->post(route('superadmin.users.store'), [
                'name' => 'Petugas Tanpa Kecamatan',
                'username' => 'petugas.tanpa.kec',
                'role' => Role::FieldOfficer->value,
                'password' => '123456',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('district_id');

        $this->actingAs($superAdmin)
            ->post(route('superadmin.users.store'), [
                'name' => 'Petugas Baru',
                'username' => '  Petugas.Baru  ',
                'role' => Role::FieldOfficer->value,
                'district_id' => $district->id,
                'password' => '123456',
                'is_active' => '1',
            ])
            ->assertRedirect(route('superadmin.users.index'));

        $managed = User::query()->where('username', 'petugas.baru')->sole();
        self::assertSame(Role::FieldOfficer, $managed->role);
        self::assertSame($district->id, $managed->district_id);
        self::assertTrue($managed->is_active);
        self::assertTrue(Hash::check('123456', $managed->password));

        $this->actingAs($superAdmin)
            ->getJson(route('superadmin.users.data', [
                'draw' => 2,
                'start' => 0,
                'length' => 10,
                'search' => 'petugas.baru',
                'role' => 'field_officer',
                'sort_by' => 'name',
                'sort_dir' => 'asc',
            ]))
            ->assertOk()
            ->assertJsonPath('draw', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.username', 'petugas.baru')
            ->assertJsonPath('data.0.district_name', $district->name);

        $this->actingAs($superAdmin)
            ->put(route('superadmin.users.update', $managed), [
                'name' => 'Admin Promosi',
                'username' => 'petugas.baru',
                'role' => Role::Admin->value,
                'password' => '654321',
                'is_active' => '1',
            ])
            ->assertRedirect(route('superadmin.users.index'));

        $managed->refresh();
        self::assertSame('Admin Promosi', $managed->name);
        self::assertSame(Role::Admin, $managed->role);
        self::assertTrue(Hash::check('654321', $managed->password));

        $this->actingAs($superAdmin)
            ->postJson(route('superadmin.users.toggle-status', $managed))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_active', false);
        self::assertFalse($managed->refresh()->is_active);

        $this->actingAs($superAdmin)
            ->post(route('superadmin.users.toggle-status', $managed))
            ->assertRedirect();
        self::assertTrue($managed->refresh()->is_active);
    }

    public function test_super_admin_cannot_demote_or_deactivate_self(): void
    {
        $superAdmin = $this->user(Role::SuperAdmin);

        $this->actingAs($superAdmin)
            ->put(route('superadmin.users.update', $superAdmin), [
                'name' => $superAdmin->name,
                'username' => $superAdmin->username,
                'role' => Role::Admin->value,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($superAdmin)
            ->post(route('superadmin.users.toggle-status', $superAdmin))
            ->assertSessionHas('notice');

        self::assertTrue($superAdmin->refresh()->is_active);
        self::assertSame(Role::SuperAdmin, $superAdmin->role);
    }

    public function test_non_super_admin_roles_cannot_access_user_management(): void
    {
        foreach ([Role::Admin, Role::FieldOfficer, Role::Customer] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('superadmin.users.index'))->assertForbidden();
            $this->actingAs($user)->getJson(route('superadmin.users.data'))->assertForbidden();
            $this->actingAs($user)->get(route('superadmin.users.create'))->assertForbidden();
        }
    }

    public function test_super_admin_can_execute_full_admin_complaint_workflow(): void
    {
        $superAdmin = $this->user(Role::SuperAdmin);
        $customer = $this->user(Role::Customer);
        $district = $this->district();
        $officer = $this->user(Role::FieldOfficer, $district->id);

        $workflow = app(\App\Modules\Complaints\Application\ComplaintWorkflow::class);
        $reference = $workflow->submitComplaint($customer->id, $district->id, 'Pipa bocor', 'Jl. Merdeka 1', 'Air mengalir deras.', (string) \Illuminate\Support\Str::uuid());

        $this->actingAs($superAdmin)->post(route('admin.complaints.action', [$reference, 'verifikasi']))->assertRedirect();
        $this->actingAs($superAdmin)->post(route('admin.complaints.action', [$reference, 'tugaskan']), ['officer_id' => $officer->id])->assertRedirect();
        $this->actingAs($superAdmin)->post(route('admin.complaints.action', [$reference, 'mulai']))->assertRedirect();

        $complaint = \App\Modules\Complaints\Infrastructure\Complaint::query()->where('reference', $reference)->sole();
        self::assertSame(\App\Modules\Complaints\Domain\ComplaintStatus::InProgress, $complaint->status);

        $workflow->submitHandlingResult($complaint->id, $officer->id, 'Ganti sambungan pipa', 'Kebocoran teratasi');

        $this->actingAs($superAdmin)->post(route('admin.complaints.action', [$reference, 'periksa']), ['version' => 1])->assertRedirect();
        $this->actingAs($superAdmin)->post(route('admin.complaints.action', [$reference, 'selesaikan']))->assertRedirect();

        self::assertSame(\App\Modules\Complaints\Domain\ComplaintStatus::Completed, $complaint->refresh()->status);
    }
}
