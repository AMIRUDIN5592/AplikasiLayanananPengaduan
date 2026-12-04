@extends('layouts.app')

@use(App\Modules\Identity\Domain\Role)

@section('title', 'Manajemen Pengguna')
@section('content')
    <div
        x-data="usersDataTable({
            endpoint: @js(route('superadmin.users.data')),
            csrf: @js(csrf_token()),
            initialSearch: @js($initialSearch),
            initialRole: @js($initialRole),
            initialStatus: @js($initialStatus),
            summary: @js($summary),
        })"
    >
        <header class="page-hero">
            <div class="page-hero-copy">
                <span class="hero-eyebrow">Akses Super Admin</span>
                <h1>Manajemen Pengguna</h1>
                <p>Tambah akun baru, atur peran akses, reset password, dan kelola status aktif seluruh pengguna LaporAir.</p>
            </div>
            <div class="page-hero-actions">
                <a href="{{ route('superadmin.users.create') }}" class="button button--primary button--hero">
                    <x-icon name="plus" :size="19" />Tambah Pengguna
                </a>
            </div>
        </header>

        <section class="stats-grid" aria-label="Ringkasan pengguna">
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': !role && !status && search === '' }" @click="resetFilters()">
                <div class="stat-card-top">
                    <span class="stat-label">Total Pengguna</span>
                    <span class="stat-icon stat-icon--neutral"><x-icon name="users" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.total">{{ $summary['total'] }}</strong>
                <span class="stat-hint">Semua akun terdaftar</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': role === 'admin' || role === 'super_admin' }" @click="filterByRole('admin')">
                <div class="stat-card-top">
                    <span class="stat-label">Super Admin &amp; Admin</span>
                    <span class="stat-icon stat-icon--progress"><x-icon name="shield" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.admins">{{ $summary['admins'] }}</strong>
                <span class="stat-hint">Pengelola operasional</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': role === 'field_officer' }" @click="filterByRole('field_officer')">
                <div class="stat-card-top">
                    <span class="stat-label">Petugas Lapangan</span>
                    <span class="stat-icon stat-icon--waiting"><x-icon name="wrench" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.officers">{{ $summary['officers'] }}</strong>
                <span class="stat-hint">Tim penanganan lapangan</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': role === 'customer' }" @click="filterByRole('customer')">
                <div class="stat-card-top">
                    <span class="stat-label">Pelanggan</span>
                    <span class="stat-icon stat-icon--completed"><x-icon name="user" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.customers">{{ $summary['customers'] }}</strong>
                <span class="stat-hint">Pengguna layanan air</span>
            </button>
        </section>

        <template x-if="notice">
            <div class="message" :class="noticeType === 'success' ? 'message--success' : 'message--notice'" role="status">
                <span x-text="notice"></span>
            </div>
        </template>

        <div class="filter-panel">
            <div class="filter-bar filter-bar--users" role="search" aria-label="Filter pengguna server-side">
                <div class="filter-field">
                    <label for="dt-search">Cari Nama atau Username</label>
                    <input class="control" type="search" id="dt-search" x-model="search" @input="onSearchInput()" placeholder="Ketik nama atau username…">
                </div>
                <div class="filter-field">
                    <label for="dt-role">Peran</label>
                    <select class="control" id="dt-role" x-model="role" @change="applyFilter()">
                        <option value="">Semua peran</option>
                        @foreach ($roles as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label for="dt-status">Status</label>
                    <select class="control" id="dt-status" x-model="status" @change="applyFilter()">
                        <option value="">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="button" class="button button--secondary" x-show="hasActiveFilters" x-cloak @click="resetFilters()">Reset</button>
                </div>
            </div>
        </div>

        <section class="list-surface datatable-surface" aria-label="Daftar pengguna">
            <div class="surface-header datatable-header">
                <div>
                    <h2>Daftar Pengguna</h2>
                    <p class="muted" x-text="loading ? 'Memuat data dari server…' : `${recordsFiltered} dari ${recordsTotal} pengguna`">Memuat data…</p>
                </div>
                <div class="datatable-length">
                    <label for="dt-length">Tampilkan</label>
                    <select id="dt-length" class="control control--compact" x-model.number="length" @change="changeLength()">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span>entri</span>
                </div>
            </div>

            <div class="datatable-progress" x-show="loading" aria-hidden="true"></div>

            <template x-if="error">
                <div class="datatable-empty">
                    <p class="field-error" x-text="error"></p>
                    <button type="button" class="button button--secondary button--sm" @click="fetchData()">Coba Lagi</button>
                </div>
            </template>

            <div class="desktop-results" x-show="!error" :class="{ 'is-loading': loading }">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('name')" :class="{ 'is-sorted': sortBy === 'name' }">
                                    <span>Pengguna</span>
                                    <span class="sort-indicator" x-text="sortBy === 'name' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('role')" :class="{ 'is-sorted': sortBy === 'role' }">
                                    <span>Peran</span>
                                    <span class="sort-indicator" x-text="sortBy === 'role' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">Wilayah Kecamatan</th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('is_active')" :class="{ 'is-sorted': sortBy === 'is_active' }">
                                    <span>Status</span>
                                    <span class="sort-indicator" x-text="sortBy === 'is_active' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('created_at')" :class="{ 'is-sorted': sortBy === 'created_at' }">
                                    <span>Terdaftar</span>
                                    <span class="sort-indicator" x-text="sortBy === 'created_at' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="!loading && rows.length === 0">
                            <tr>
                                <td colspan="6" class="datatable-empty-cell">
                                    Tidak ada pengguna yang cocok dengan pencarian atau filter Anda.
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr>
                                <td>
                                    <div class="table-user">
                                        <span class="table-avatar" aria-hidden="true" x-text="row.initial"></span>
                                        <div>
                                            <div class="table-user-name">
                                                <span x-text="row.name"></span>
                                                <span class="self-tag" x-show="row.is_self">Anda</span>
                                            </div>
                                            <span class="table-sub" x-text="'@' + row.username"></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="role-badge" :class="'role-badge--' + row.role" x-text="row.role_label"></span>
                                </td>
                                <td>
                                    <template x-if="row.district_name">
                                        <a class="district-chip district-chip--link" :href="row.district_edit_url" title="Buka master kecamatan">
                                            <x-icon name="pin" :size="14" /><span x-text="row.district_name"></span>
                                        </a>
                                    </template>
                                    <template x-if="!row.district_name">
                                        <span class="muted">—</span>
                                    </template>
                                </td>
                                <td>
                                    <span class="status" :class="row.is_active ? 'status--completed' : 'status--inactive'">
                                        <span aria-hidden="true"></span>
                                        <span x-text="row.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                    </span>
                                </td>
                                <td class="table-date" x-text="row.created_at"></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--secondary button--sm" :href="row.edit_url">
                                            <x-icon name="edit" :size="15" />Ubah
                                        </a>
                                        <template x-if="!row.is_self">
                                            <button
                                                type="button"
                                                class="button button--sm"
                                                :class="row.is_active ? 'button--danger-outline' : 'button--secondary'"
                                                :disabled="togglingId === row.id"
                                                @click="toggleStatus(row)"
                                                x-text="togglingId === row.id ? 'Memproses…' : (row.is_active ? 'Nonaktifkan' : 'Aktifkan')"
                                            ></button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="mobile-results" x-show="!error">
                <template x-if="!loading && rows.length === 0">
                    <div class="datatable-empty">Tidak ada pengguna yang cocok.</div>
                </template>
                <ul class="report-list">
                    <template x-for="row in rows" :key="'m-' + row.id">
                        <li>
                            <a class="report-row" :href="row.edit_url">
                                <div class="report-row-main">
                                    <span class="report-row-title" x-text="row.name"></span>
                                    <span class="report-row-meta" x-text="'@' + row.username + ' · ' + row.role_label + (row.district_name ? ' · ' + row.district_name : '')"></span>
                                </div>
                                <div class="report-row-side">
                                    <span class="status" :class="row.is_active ? 'status--completed' : 'status--inactive'">
                                        <span aria-hidden="true"></span>
                                        <span x-text="row.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                    </span>
                                </div>
                                <x-icon class="report-row-arrow" name="chevron" :size="18" />
                            </a>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="datatable-footer" x-show="!error">
                <p class="muted datatable-info">
                    Menampilkan <strong x-text="rangeStart"></strong>–<strong x-text="rangeEnd"></strong> dari <strong x-text="recordsFiltered"></strong> pengguna
                    <span x-show="recordsFiltered !== recordsTotal" x-text="`(difilter dari ${recordsTotal} total)`"></span>
                </p>
                <nav class="datatable-pagination" aria-label="Halaman tabel pengguna">
                    <button type="button" class="button button--secondary button--sm" :disabled="page <= 1 || loading" @click="goToPage(page - 1)">Sebelumnya</button>
                    <template x-for="num in pageNumbers" :key="num">
                        <button
                            type="button"
                            class="button button--sm"
                            :class="num === page ? 'button--primary' : 'button--secondary'"
                            :disabled="loading"
                            @click="goToPage(num)"
                            x-text="num"
                        ></button>
                    </template>
                    <button type="button" class="button button--secondary button--sm" :disabled="page >= totalPages || loading" @click="goToPage(page + 1)">Berikutnya</button>
                </nav>
            </div>
        </section>
    </div>
@endsection
