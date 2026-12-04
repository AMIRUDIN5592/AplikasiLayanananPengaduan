@extends('layouts.app')

@section('title', 'Akun Saya')
@section('content')
    @php
        $user = auth()->user();
        $roleSummary = match ($user->role) {
            \App\Modules\Identity\Domain\Role::SuperAdmin => 'Memiliki akses penuh untuk mengelola akun pengguna, peran akses, serta seluruh operasional pengaduan.',
            \App\Modules\Identity\Domain\Role::Admin => 'Mengelola antrean pengaduan, verifikasi laporan, penugasan petugas, dan penutupan kasus.',
            \App\Modules\Identity\Domain\Role::FieldOfficer => 'Menerima penugasan lapangan, memeriksa lokasi gangguan, dan melaporkan hasil penanganan.',
            \App\Modules\Identity\Domain\Role::Customer => 'Mengirim laporan gangguan air baru serta memantau status dan riwayat penanganannya.',
        };
    @endphp
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Pengaturan Akun</span>
            <h1>Akun Saya</h1>
            <p>Kelola informasi profil, hak akses peran, dan keamanan sesi aktif Anda di LaporAir.</p>
        </div>
        <div class="page-hero-actions">
            <a href="{{ route($user->role->home()) }}" class="button button--secondary">
                <x-icon name="back" :size="17" />Kembali ke Beranda
            </a>
        </div>
    </header>

    <div class="account-grid">
        <section class="section-panel account-card" aria-labelledby="account-name">
            <div class="account-card-header">
                <div class="account-profile">
                    <span class="profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div>
                        <h2 id="account-name">{{ $user->name }}</h2>
                        <p class="muted">{{ '@' . $user->username }} · {{ $user->role->label() }}</p>
                    </div>
                </div>
                <span class="status status--completed"><span aria-hidden="true"></span>Akun Aktif</span>
            </div>

            <dl class="account-meta-grid">
                <div class="account-meta-tile">
                    <dt>Nama Lengkap</dt>
                    <dd>{{ $user->name }}</dd>
                </div>
                <div class="account-meta-tile">
                    <dt>Username</dt>
                    <dd class="mono-value">{{ $user->username }}</dd>
                </div>
                <div class="account-meta-tile">
                    <dt>Peran Akses</dt>
                    <dd>{{ $user->role->label() }}</dd>
                </div>
                @if (in_array($user->role, [\App\Modules\Identity\Domain\Role::FieldOfficer, \App\Modules\Identity\Domain\Role::Customer], true) || $user->district_id)
                    <div class="account-meta-tile">
                        <dt>Wilayah Kecamatan</dt>
                        <dd>{{ $user->district?->name ?? 'Belum ditetapkan' }}</dd>
                    </div>
                @endif
                <div class="account-meta-tile">
                    <dt>Terdaftar Sejak</dt>
                    <dd>{{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '—' }}</dd>
                </div>
            </dl>

            <div class="account-role-box">
                <span class="account-role-icon" aria-hidden="true"><x-icon name="shield" :size="18" /></span>
                <div>
                    <strong>Cakupan Hak Akses {{ $user->role->label() }}</strong>
                    <p>{{ $roleSummary }}</p>
                </div>
            </div>
        </section>

        <section class="section-panel account-card account-security-card" aria-labelledby="account-session">
            <div class="security-head">
                <span class="security-icon" aria-hidden="true"><x-icon name="shield" :size="20" /></span>
                <div>
                    <h2 id="account-session">Sesi &amp; Keamanan</h2>
                    <p class="muted">Kontrol sesi masuk pada perangkat ini.</p>
                </div>
            </div>

            <ul class="security-list">
                <li>
                    <span>Status Sesi</span>
                    <strong class="security-ok">Aktif &amp; Terenkripsi</strong>
                </li>
                <li>
                    <span>Otentikasi</span>
                    <strong>Username &amp; Password</strong>
                </li>
                <li>
                    <span>Zona Waktu</span>
                    <strong>{{ config('app.service_timezone', 'Asia/Jakarta') }}</strong>
                </li>
            </ul>

            <div class="security-footer">
                <p class="muted">Keluar dari akun jika Anda menggunakan perangkat bersama untuk menjaga keamanan data.</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button--danger-outline button--full" type="submit">
                        <x-icon name="logout" :size="18" />Keluar dari Akun
                    </button>
                </form>
            </div>
        </section>
    </div>
@endsection
