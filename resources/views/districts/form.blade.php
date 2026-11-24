@extends('layouts.app')

@section('title', $district ? 'Ubah Kecamatan' : 'Tambah Kecamatan')
@section('content')
    @php($isEdit = $district !== null)

    <a class="back-link" href="{{ route('admin.districts.index') }}"><x-icon name="back" :size="18" />Master Kecamatan</a>
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Data Master Wilayah</span>
            <h1>{{ $isEdit ? 'Ubah Kecamatan' : 'Tambah Kecamatan Baru' }}</h1>
            <p>{{ $isEdit ? 'Perbarui kode, nama, atau status aktif wilayah kecamatan.' : 'Tambahkan wilayah kecamatan baru agar tersedia pada formulir pengaduan pelanggan.' }}</p>
        </div>
    </header>

    <div class="form-layout-grid">
        <section class="section-panel" aria-label="Form kecamatan">
            <form method="POST" action="{{ $isEdit ? route('admin.districts.update', $district) : route('admin.districts.store') }}" class="form-flow" novalidate>
                @csrf
                @if ($isEdit) @method('PUT') @endif

                <x-field name="code" label="Kode kecamatan" :value="old('code', $district?->code)" hint="Contoh: KEC-001 (huruf kapital, angka, titik, garis bawah, atau tanda hubung)." maxlength="32" required />
                <x-field name="name" label="Nama kecamatan" :value="old('name', $district?->name)" placeholder="Contoh: Kecamatan Sukajadi" maxlength="120" required />

                <div class="field">
                    <label class="checkbox-card">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $district ? ($district->is_active ? '1' : '0') : '1') == '1')>
                        <span>
                            <strong>Kecamatan Aktif</strong>
                            <span class="field-hint">Hanya kecamatan aktif yang dapat dipilih pelanggan saat membuat pengaduan baru.</span>
                        </span>
                    </label>
                    @error('is_active')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>

                <div class="form-actions form-actions--row">
                    <button type="submit" class="button button--primary">{{ $isEdit ? 'Simpan Perubahan' : 'Tambah Kecamatan' }}</button>
                    <a href="{{ route('admin.districts.index') }}" class="button button--secondary">Batal</a>
                </div>
            </form>
        </section>

        <aside class="section-panel" aria-labelledby="district-guide">
            <h2 id="district-guide">Catatan Pengelolaan</h2>
            <dl class="details-list">
                <div>
                    <dt>Kode Unik</dt>
                    <dd class="muted">Setiap kecamatan memiliki kode unik (otomatis diubah ke huruf besar) agar sinkron dengan impor data wilayah.</dd>
                </div>
                <div>
                    <dt>Status Nonaktif</dt>
                    <dd class="muted">Menonaktifkan kecamatan tidak menghapus riwayat pengaduan lama, hanya mencegah laporan baru memilih wilayah tersebut.</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
