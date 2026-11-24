<?php

use App\Models\User;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('laporair:akun {role : admin atau field_officer} {username} {name}', function (): int {
    $role = Role::tryFrom($this->argument('role'));
    $username = strtolower(trim($this->argument('username')));
    $name = trim($this->argument('name'));

    if (! in_array($role, [Role::Admin, Role::FieldOfficer], true)
        || ! preg_match('/\A[a-z0-9._-]{3,32}\z/', $username)
        || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $this->error('Gunakan peran internal dan nama serta username yang valid.');

        return 1;
    }

    $password = $this->secret('Password awal (6–128 karakter)');
    if (! is_string($password) || mb_strlen($password) < 6 || mb_strlen($password) > 128) {
        $this->error('Password harus sepanjang 6–128 karakter.');

        return 1;
    }

    try {
        User::create(['name' => $name, 'username' => $username, 'password' => $password, 'role' => $role, 'is_active' => true]);
    } catch (UniqueConstraintViolationException) {
        $this->error('Username sudah digunakan.');

        return 1;
    }

    $this->info('Akun internal dibuat.');

    return 0;
})->purpose('Menyediakan akun internal melalui terminal');

Artisan::command('laporair:kecamatan {csv : Path CSV dengan kolom code,name,is_active}', function (): int {
    $path = $this->argument('csv');

    if (! is_file($path) || ! is_readable($path) || filesize($path) > 2 * 1024 * 1024) {
        $this->error('Pilih file CSV yang dapat dibaca dengan ukuran maksimal 2 MB.');

        return 1;
    }

    $stream = fopen($path, 'r');
    if ($stream === false) {
        $this->error('File CSV gagal dibuka.');

        return 1;
    }

    $districts = [];
    try {
        $header = fgetcsv($stream, escape: '');
        if ($header !== ['code', 'name', 'is_active'] && $header !== ["\u{FEFF}code", 'name', 'is_active']) {
            $this->error('Header CSV harus berurutan code,name,is_active.');

            return 1;
        }

        for ($line = 2; ($row = fgetcsv($stream, escape: '')) !== false; $line++) {
            if ($row === [null]) {
                continue;
            }

            [$code, $name, $active] = array_map(static fn ($field) => trim((string) $field), $row + [null, null, null]);
            $code = strtoupper($code);
            if (count($row) !== 3 || ! preg_match('/\A[A-Z0-9._-]{1,32}\z/', $code)
                || $name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 120
                || ! in_array($active, ['0', '1'], true) || isset($districts[$code])) {
                $this->error("Data tidak valid pada baris {$line}. Gunakan kode unik dan nilai aktif 0 atau 1.");

                return 1;
            }

            $districts[$code] = ['code' => $code, 'name' => $name, 'is_active' => (int) $active];
        }
    } finally {
        fclose($stream);
    }

    if ($districts === []) {
        $this->error('CSV belum berisi data kecamatan.');

        return 1;
    }

    DB::transaction(function () use ($districts) {
        foreach (array_chunk($districts, 250) as $chunk) {
            District::query()->upsert($chunk, ['code'], ['name', 'is_active']);
        }
    });

    $this->info(count($districts).' data kecamatan disimpan.');

    return 0;
})->purpose('Mengimpor data master kecamatan dari CSV');
