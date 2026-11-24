@extends('layouts.app')

@section('title', $managedUser ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('content')
    @php($isEdit = $managedUser !== null)
    @php($isSelf = $isEdit && auth()->user()->is($managedUser))

    <a class="back-link" href="{{ route('superadmin.users.index') }}"><x-icon name="back" :size="18" />Manajemen Pengguna</a>
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Akses Super Admin</span>
            <h1>{{ $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna Baru' }}</h1>
            <p>{{ $isEdit ? 'Perbarui profil, peran akses, password, atau status aktif pengguna.' : 'Buat akun baru untuk Super Admin, Admin, Petugas Lapangan, atau Pelanggan.' }}</p>
        </div>
    </header>

    <div class="form-layout-grid">
        <section class="section-panel" aria-label="Form pengguna">
            <form method="POST" action="{{ $isEdit ? route('superadmin.users.update', $managedUser) : route('superadmin.users.store') }}" class="form-flow" novalidate>
                @csrf
                @if ($isEdit) @method('PUT') @endif

                <x-field name="name" label="Nama lengkap" :value="old('name', $managedUser?->name)" maxlength="100" required />
                <x-field name="username" label="Username" :value="old('username', $managedUser?->username)" hint="Gunakan huruf kecil, angka, titik, garis bawah, atau tanda hubung (3–32 karakter)." autocapitalize="none" spellcheck="false" maxlength="32" required />

                <x-field type="select" name="role" label="Peran akses" required>
                    @foreach ($roles as $option)
                        <option value="{{ $option->value }}" @selected(old('role', $managedUser?->role->value ?? 'customer') === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </x-field>

                <x-field
                    type="password"
                    name="password"
                    :label="$isEdit ? 'Password baru (opsional)' : 'Password'"
                    :hint="$isEdit ? 'Kosongkan jika tidak ingin mengganti password. Minimal 6 karakter jika diisi.' : 'Gunakan minimal 6 karakter.'"
                    autocomplete="new-password"
                    maxlength="128"
                    :required="!$isEdit"
                />

                <div class="field">
                    <label class="checkbox-card">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $managedUser ? ($managedUser->is_active ? '1' : '0') : '1') == '1') @disabled($isSelf)>
                        @if ($isSelf)
                            <input type="hidden" name="is_active" value="1">
                        @endif
                        <span>
                            <strong>Akun Aktif</strong>
                            <span class="field-hint">{{ $isSelf ? 'Akun Anda sendiri tidak dapat dinonaktifkan.' : 'Pengguna aktif dapat masuk dan menggunakan sistem sesuai perannya.' }}</span>
                        </span>
                    </label>
                    @error('is_active')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="form-actions form-actions--row">
                    <button type="submit" class="button button--primary">{{ $isEdit ? 'Simpan Perubahan' : 'Buat Pengguna' }}</button>
                    <a href="{{ route('superadmin.users.index') }}" class="button button--secondary">Batal</a>
                </div>
            </form>
        </section>

        <aside class="section-panel" aria-labelledby="role-guide">
            <h2 id="role-guide">Panduan Peran Akses</h2>
            <dl class="details-list">
                <div>
                    <dt>Super Admin</dt>
                    <dd class="muted">Memiliki akses penuh ke antrean pengaduan sekaligus menu Manajemen Pengguna.</dd>
                </div>
                <div>
                    <dt>Admin</dt>
                    <dd class="muted">Memverifikasi pengaduan masuk, menugaskan petugas lapangan, dan menyelesaikan laporan.</dd>
                </div>
                <div>
                    <dt>Petugas Lapangan</dt>
                    <dd class="muted">Menerima penugasan gangguan air dan mengirimkan laporan tindakan lapangan.</dd>
                </div>
                <div>
                    <dt>Pelanggan</dt>
                    <dd class="muted">Membuat laporan gangguan air dan memantau riwayat status penanganannya.</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
