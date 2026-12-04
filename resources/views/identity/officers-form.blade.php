@extends('layouts.app')

@section('title', $officer ? 'Ubah Petugas Lapangan' : 'Tambah Petugas Lapangan')
@section('content')
    @php
        $isEdit = $officer !== null;
        $selectedDistrict = (string) old('district_id', $officer?->district_id ?? '');
        $districtOptions = $districts->map(fn ($item) => [
            'value' => (string) $item->id,
            'label' => $item->name . ($item->is_active ? '' : ' (nonaktif)'),
            'sub' => $item->code,
        ])->values()->all();
    @endphp

    <a class="back-link" href="{{ route('admin.officers.index') }}"><x-icon name="back" :size="18" />Master Petugas</a>
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Data Master Petugas</span>
            <h1>{{ $isEdit ? 'Ubah Petugas Lapangan' : 'Tambah Petugas Lapangan' }}</h1>
            <p>{{ $isEdit ? 'Perbarui profil, wilayah kecamatan tugas, password, atau status aktif petugas.' : 'Buat akun petugas lapangan baru dan tetapkan wilayah kecamatan tugasnya.' }}</p>
        </div>
    </header>

    <div class="form-layout-grid">
        <section class="section-panel" aria-label="Form petugas lapangan">
            <form method="POST" action="{{ $isEdit ? route('admin.officers.update', $officer) : route('admin.officers.store') }}" class="form-flow" novalidate>
                @csrf
                @if ($isEdit) @method('PUT') @endif

                <x-field name="name" label="Nama lengkap" :value="old('name', $officer?->name)" maxlength="100" required />
                <x-field name="username" label="Username" :value="old('username', $officer?->username)" hint="Gunakan huruf kecil, angka, titik, garis bawah, atau tanda hubung (3–32 karakter)." autocapitalize="none" spellcheck="false" maxlength="32" required />

                <div class="field">
                    <label for="district_id">Wilayah Kecamatan Tugas</label>
                    <x-select2
                        id="district_id"
                        name="district_id"
                        :options="$districtOptions"
                        :value="$selectedDistrict"
                        placeholder="Pilih kecamatan wilayah tugas"
                        search-placeholder="Cari nama atau kode kecamatan…"
                        :invalid="$errors->has('district_id')"
                    />
                    <p class="field-hint">Petugas hanya akan muncul pada pilihan delegasi untuk pengaduan di kecamatan ini.</p>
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
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $officer ? ($officer->is_active ? '1' : '0') : '1') == '1')>
                        <span>
                            <strong>Petugas Aktif</strong>
                            <span class="field-hint">Hanya petugas aktif yang bisa login dan dipilih saat delegasi tugas.</span>
                        </span>
                    </label>
                    @error('is_active')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="form-actions form-actions--row">
                    <button type="submit" class="button button--primary">{{ $isEdit ? 'Simpan Perubahan' : 'Tambah Petugas' }}</button>
                    <a href="{{ route('admin.officers.index') }}" class="button button--secondary">Batal</a>
                </div>
            </form>
        </section>

        <aside class="section-panel" aria-labelledby="officer-guide">
            <h2 id="officer-guide">Aturan Penugasan Wilayah</h2>
            <dl class="details-list">
                <div>
                    <dt>Sinkron dengan Master Kecamatan</dt>
                    <dd class="muted">Daftar kecamatan diambil langsung dari <a href="{{ route('admin.districts.index') }}">Master Kecamatan</a>.</dd>
                </div>
                <div>
                    <dt>Filter Otomatis saat Delegasi</dt>
                    <dd class="muted">Ketika Admin mendelegasikan aduan, sistem otomatis memfilter dan memvalidasi petugas yang wilayahnya cocok dengan kecamatan aduan.</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
