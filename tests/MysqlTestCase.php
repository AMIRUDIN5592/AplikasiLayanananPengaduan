<?php

namespace Tests;

use App\Models\User;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

abstract class MysqlTestCase extends TestCase
{
    protected bool $wrapInTransaction = true;

    protected function setUp(): void
    {
        parent::setUp();

        if (! app()->environment('testing') || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'sistem_pengaduan_test') {
            throw new RuntimeException('Tes memerlukan koneksi MySQL sistem_pengaduan_test.');
        }

        $server = DB::selectOne('SELECT DATABASE() AS db, VERSION() AS version');
        if ($server->db !== 'sistem_pengaduan_test' || ! str_starts_with($server->version, '8.4.')) {
            throw new RuntimeException('Tes memerlukan database sistem_pengaduan_test pada MySQL 8.4.');
        }

        $this->withoutVite();

        if ($this->wrapInTransaction) {
            DB::beginTransaction();
            $this->beforeApplicationDestroyed(fn () => DB::rollBack());
        }
    }

    protected function user(Role $role = Role::Customer, ?int $districtId = null): User
    {
        return User::create([
            'name' => 'Akun Uji '.$role->label(),
            'username' => strtolower((string) Str::ulid()),
            'password' => 'Password-Uji-123',
            'role' => $role,
            'district_id' => $districtId,
            'is_active' => true,
        ]);
    }

    protected function district(bool $active = true): District
    {
        return District::create([
            'name' => 'Kecamatan Contoh Uji',
            'code' => (string) Str::ulid(),
            'is_active' => $active,
        ]);
    }
}
