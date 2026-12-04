@extends('layouts.base')

@use(App\Modules\Complaints\Domain\ComplaintStatus)
@use(App\Modules\Identity\Domain\Role)

@section('body-class', 'app-body')
@section('body')
    @php
        $currentUser = auth()->user();
        $officerHistory = (request()->routeIs('officer.tasks.index') && request()->query('tab') === 'riwayat')
            || (request()->routeIs('officer.tasks.show') && ($complaint->status ?? null) === ComplaintStatus::Completed);
        $adminStatus = request()->routeIs('admin.complaints.index') ? request()->query('status') : null;
        $menu = match ($currentUser->role) {
            Role::Customer => [
                ['Pengaduan', 'Pengaduan Saya', 'list', route('customer.complaints.index'), request()->routeIs('customer.complaints.index', 'customer.complaints.show')],
                ['Buat', 'Buat Pengaduan', 'plus', route('customer.complaints.create'), request()->routeIs('customer.complaints.create')],
            ],
            Role::FieldOfficer => [
                ['Tugas', 'Tugas Aktif', 'list', route('officer.tasks.index'), request()->routeIs('officer.tasks.*') && !$officerHistory],
                ['Riwayat', 'Riwayat Tugas', 'history', route('officer.tasks.index', ['tab' => 'riwayat']), $officerHistory],
            ],
            Role::Admin => [
                ['Antrean', 'Antrean Pengaduan', 'list', route('admin.complaints.index'), request()->routeIs('admin.complaints.*') && !in_array($adminStatus, ['waiting', 'in_progress'], true)],
                ['Menunggu', 'Perlu Tindakan', 'history', route('admin.complaints.index', ['status' => 'waiting']), $adminStatus === 'waiting'],
                ['Diproses', 'Sedang Diproses', 'target', route('admin.complaints.index', ['status' => 'in_progress']), $adminStatus === 'in_progress'],
                ['Wilayah', 'Master Kecamatan', 'pin', route('admin.districts.index'), request()->routeIs('admin.districts.*')],
                ['Petugas', 'Master Petugas', 'wrench', route('admin.officers.index'), request()->routeIs('admin.officers.*')],
            ],
            Role::SuperAdmin => [
                ['Antrean', 'Antrean Pengaduan', 'list', route('admin.complaints.index'), request()->routeIs('admin.complaints.*') && !in_array($adminStatus, ['waiting', 'in_progress'], true)],
                ['Menunggu', 'Perlu Tindakan', 'history', route('admin.complaints.index', ['status' => 'waiting']), $adminStatus === 'waiting'],
                ['Diproses', 'Sedang Diproses', 'target', route('admin.complaints.index', ['status' => 'in_progress']), $adminStatus === 'in_progress'],
                ['Wilayah', 'Master Kecamatan', 'pin', route('admin.districts.index'), request()->routeIs('admin.districts.*')],
                ['Petugas', 'Master Petugas', 'wrench', route('admin.officers.index'), request()->routeIs('admin.officers.*')],
                ['Pengguna', 'Manajemen Pengguna', 'users', route('superadmin.users.index'), request()->routeIs('superadmin.users.*')],
            ],
        };
        $accountActive = request()->routeIs('account');
        $sidebarNote = match ($currentUser->role) {
            Role::Customer => ['Layanan Pelanggan', 'Pantau progres laporan gangguan air Anda secara langsung dari pengajuan hingga selesai.'],
            Role::FieldOfficer => ['Panduan Petugas', 'Pastikan lokasi sesuai dan catat tindakan penanganan segera setelah pekerjaan selesai.'],
            Role::Admin => ['Pusat Kendali', 'Verifikasi laporan masuk, tugaskan petugas, dan pastikan setiap penanganan tuntas.'],
            Role::SuperAdmin => ['Super Admin', 'Kelola seluruh akun pengguna, peran akses, serta awasi operasional pengaduan.'],
        };
    @endphp
    <aside class="sidebar">
        <div class="sidebar-brand">
            <x-brand />
            <p class="sidebar-tagline">Layanan Pengaduan Gangguan Air</p>
        </div>
        <p class="sidebar-section-label">Menu Utama</p>
        <nav class="sidebar-nav" aria-label="Navigasi utama">
            @foreach ($menu as [$label, $desktopLabel, $icon, $url, $active])
                <a class="sidebar-link" href="{{ $url }}" @if($active) aria-current="page" @endif>
                    <span class="sidebar-link-icon"><x-icon :name="$icon" :size="18" /></span>
                    <span>{{ $desktopLabel }}</span>
                </a>
            @endforeach
        </nav>
        <div class="sidebar-info" aria-hidden="true">
            <div class="sidebar-info-badge"><x-icon name="drop" :size="15" />{{ $sidebarNote[0] }}</div>
            <p>{{ $sidebarNote[1] }}</p>
        </div>
        <a class="sidebar-account" href="{{ route('account') }}" @if($accountActive) aria-current="page" @endif>
            <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}</span>
            <span class="account-details">
                <strong title="{{ $currentUser->name }}">{{ $currentUser->name }}</strong>
                <span>{{ $currentUser->role->label() }}</span>
            </span>
            <x-icon name="chevron" :size="16" class="account-arrow" />
        </a>
    </aside>
    <div class="workspace">
        <header class="app-header">
            <div class="header-left">
                <div class="header-mobile"><x-brand /></div>
                <span class="workspace-role"><span class="role-dot" aria-hidden="true"></span>{{ $currentUser->role->label() }}</span>
                <span class="header-divider" aria-hidden="true">/</span>
                <span class="header-page-title">@yield('title', 'Sistem Pengaduan')</span>
            </div>
            <div class="header-right">
                <a class="header-user-chip" href="{{ route('account') }}">
                    <span class="header-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}</span>
                    <span class="header-user-name">{{ $currentUser->name }}</span>
                </a>
                @unless ($accountActive)
                    <form class="desktop-logout" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button--quiet button--logout" type="submit"><x-icon name="logout" :size="17" />Keluar</button>
                    </form>
                @endunless
            </div>
        </header>
        <main id="konten" class="workspace-content @yield('content-class')" tabindex="-1">
            <x-flash />
            @yield('content')
        </main>
    </div>
    <nav class="bottom-nav" aria-label="Navigasi utama">
        <div class="bottom-nav-inner">
            @foreach ($menu as [$label, $desktopLabel, $icon, $url, $active])
                <a class="bottom-nav-item" href="{{ $url }}" @if($active) aria-current="page" @endif>
                    <span class="bottom-nav-icon"><x-icon :name="$icon" :size="21" /></span>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
            <a class="bottom-nav-item" href="{{ route('account') }}" @if($accountActive) aria-current="page" @endif>
                <span class="bottom-nav-icon"><x-icon name="user" :size="21" /></span>
                <span>Akun</span>
            </a>
        </div>
    </nav>
@endsection
