@extends('layouts.app')

@section('title', $managedUser ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('content')
    @php
        $isEdit = $managedUser !== null;
        $isSelf = $isEdit && auth()->user()->is($managedUser);
        $selectedRole = old('role', $managedUser?->role->value ?? 'customer');
        $selectedDistrict = (string) old('district_id', $managedUser?->district_id ?? '');
        $districtOptions = $districts->map(fn ($item) => [
            'value' => (string) $item->id,
            'label' => $item->name . ($item->is_active ? '' : ' (nonaktif)'),
            'sub' => $item->code,
        ])->values()->all();
    @endphp

    <a class="back-link" href="{{ route('superadmin.users.index') }}"><x-icon name="back" :size="18" />Manajemen Pengguna</a>
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Akses Super Admin</span>
            <h1>{{ $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna Baru' }}</h1>
            <p>{{ $isEdit ? 'Perbarui profil, peran akses, wilayah tugas petugas, password, atau status aktif pengguna.' : 'Buat akun baru untuk Super Admin, Admin, Petugas Lapangan, atau Pelanggan.' }}</p>
        </div>
    </header>

    <div class="form-layout-grid">
        <section class="section-panel" aria-label="Form pengguna">
            <form
                method="POST"
                action="{{ $isEdit ? route('superadmin.users.update', $managedUser) : route('superadmin.users.store') }}"
                class="form-flow"
                x-data="{ role: @js($selectedRole) }"
                novalidate
            >
                @csrf
                @if ($isEdit) @method('PUT') @endif

                <x-field name="name" label="Nama lengkap" :value="old('name', $managedUser?->name)" maxlength="100" required />
                <x-field name="username" label="Username" :value="old('username', $managedUser?->username)" hint="Gunakan huruf kecil, angka, titik, garis bawah, atau tanda hubung (3–32 karakter)." autocapitalize="none" spellcheck="false" maxlength="32" required />

                <div class="field">
                    <label for="role">Peran akses</label>
                    <select class="control" id="role" name="role" x-model="role" @if ($errors->has('role')) aria-invalid="true" @endif required>
                        @foreach ($roles as $option)
                            <option value="{{ $option->value }}" @selected($selectedRole === $option->value)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    @error('role')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="field">
                    <label for="district_id" x-text="role === 'field_officer' ? 'Wilayah Kecamatan Petugas (Wajib)' : 'Kecamatan'">Kecamatan</label>
                    <x-select2
                        id="district_id"
                        name="district_id"
                        :options="$districtOptions"
                        :value="$selectedDistrict"
                        placeholder="Pilih kecamatan"
                        search-placeholder="Cari nama atau kode kecamatan…"
                        :invalid="$errors->has('district_id')"
                    />
                    <p class="field-hint" x-text="role === 'field_officer' ? 'Wajib diisi. Petugas lapangan hanya dapat ditugaskan pada pengaduan di kecamatan ini.' : 'Pilih kecamatan domisili/wilayah pengguna (otomatis terisi saat pelanggan membuat pengaduan).'"></p>
                    @error('district_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>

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
                    <dd class="muted">Memiliki akses penuh ke antrean pengaduan, Master Kecamatan, dan Manajemen Pengguna.</dd>
                </div>
                <div>
                    <dt>Admin</dt>
                    <dd class="muted">Memverifikasi pengaduan masuk, menugaskan petugas sesuai kecamatan, dan mengelola Master Kecamatan.</dd>
                </div>
                <div>
                    <dt>Petugas Lapangan</dt>
                    <dd class="muted">Terikat pada satu kecamatan tugas. Menerima delegasi, memulai penanganan, mengisi hasil, dan menyelesaikan tugas.</dd>
                </div>
                <div>
                    <dt>Pelanggan</dt>
                    <dd class="muted">Membuat laporan gangguan air dan memantau riwayat status penanganannya.</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
