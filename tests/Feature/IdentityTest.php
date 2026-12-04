<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Facades\Hash;
use Tests\MysqlTestCase;

final class IdentityTest extends MysqlTestCase
{
    public function test_customer_registration_normalizes_username_and_ignores_role_input(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pelanggan Uji',
            'username' => '  Pelanggan.Test  ',
            'password' => 'SandiPengujian-123',
            'role' => 'admin',
        ])->assertRedirect(route('login'));

        $user = User::query()->where('username', 'pelanggan.test')->sole();
        self::assertSame(Role::Customer, $user->role);
        self::assertTrue(Hash::check('SandiPengujian-123', $user->password));
        $this->post(route('register.store'), [
            'name' => 'Pelanggan Uji',
            'username' => 'PELANGGAN.TEST',
            'password' => 'SandiPengujian-123',
        ])->assertSessionHasErrors('username');

        $this->post(route('login.store'), [
            'username' => 'PELANGGAN.TEST', 'password' => 'SandiPengujian-123',
        ])->assertRedirect(route('customer.complaints.index'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('customer.complaints.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_and_field_officer_get_their_own_home(): void
    {
        foreach ([Role::Admin, Role::FieldOfficer] as $role) {
            $user = $this->user($role);
            $this->post(route('login.store'), ['username' => $user->username, 'password' => 'Password-Uji-123'])
                ->assertRedirect(route($role->home()));
            $this->get(route('customer.complaints.index'))->assertForbidden();
            $this->post(route('logout'))->assertRedirect();
        }
    }

    public function test_inactive_user_loses_access_and_login_is_rate_limited(): void
    {
        $user = $this->user(Role::Admin);
        $this->actingAs($user)->get(route('admin.complaints.index'))->assertOk();
        $user->update(['is_active' => false]);
        $this->get(route('admin.complaints.index'))->assertRedirect(route('login'));

        $payload = ['username' => $user->username, 'password' => 'Password-Uji-123'];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), $payload)->assertSessionHasErrors('username');
        }
        $this->post(route('login.store'), $payload)->assertTooManyRequests();
    }

    public function test_account_page_is_protected_and_available_to_all_roles(): void
    {
        $this->get(route('account'))->assertRedirect(route('login'));

        foreach (Role::cases() as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('account'))
                ->assertOk()->assertSee('Akun Saya')->assertSee($user->username)->assertSee('Keluar');
        }
    }

    public function test_customer_registration_saves_district_and_prefills_complaint_form(): void
    {
        $district = $this->district();

        $this->get(route('register'))->assertOk()->assertSee($district->name);

        $this->post(route('register.store'), [
            'name' => 'Pelanggan Wilayah',
            'username' => 'pelanggan.wilayah',
            'district_id' => $district->id,
            'password' => '123456',
        ])->assertRedirect(route('login'));

        $customer = User::query()->where('username', 'pelanggan.wilayah')->sole();
        self::assertSame($district->id, $customer->district_id);

        $this->actingAs($customer);
        \Livewire\Livewire::test(\App\Modules\Complaints\Presentation\CreateComplaintForm::class)
            ->assertSet('districtId', (string) $district->id);
    }
}
