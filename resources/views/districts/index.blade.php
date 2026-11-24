@extends('layouts.app')

@section('title', 'Master Kecamatan')
@section('content')
    <div
        x-data="districtsDataTable({
            endpoint: @js(route('admin.districts.data')),
            csrf: @js(csrf_token()),
            initialSearch: @js($initialSearch),
            initialStatus: @js($initialStatus),
            summary: @js($summary),
        })"
    >
        <header class="page-hero">
            <div class="page-hero-copy">
                <span class="hero-eyebrow">Data Master Wilayah</span>
                <h1>Master Kecamatan</h1>
                <p>Kelola daftar kecamatan layanan air yang tersedia saat pelanggan membuat pengaduan baru.</p>
            </div>
            <div class="page-hero-actions">
                <a href="{{ route('admin.districts.create') }}" class="button button--primary button--hero">
                    <x-icon name="plus" :size="19" />Tambah Kecamatan
                </a>
            </div>
        </header>

        <section class="stats-grid stats-grid--three" aria-label="Ringkasan kecamatan">
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': !status && search === '' }" @click="resetFilters()">
                <div class="stat-card-top">
                    <span class="stat-label">Total Kecamatan</span>
                    <span class="stat-icon stat-icon--neutral"><x-icon name="pin" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.total">{{ $summary['total'] }}</strong>
                <span class="stat-hint">Semua wilayah terdaftar</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'active' }" @click="filterByStatus('active')">
                <div class="stat-card-top">
                    <span class="stat-label">Kecamatan Aktif</span>
                    <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.active">{{ $summary['active'] }}</strong>
                <span class="stat-hint">Tampil di form pengaduan</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'inactive' }" @click="filterByStatus('inactive')">
                <div class="stat-card-top">
                    <span class="stat-label">Nonaktif</span>
                    <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.inactive">{{ $summary['inactive'] }}</strong>
                <span class="stat-hint">Disembunyikan dari laporan baru</span>
            </button>
        </section>

        <template x-if="notice">
            <div class="message" :class="noticeType === 'success' ? 'message--success' : 'message--notice'" role="status">
                <span x-text="notice"></span>
            </div>
        </template>

        <div class="filter-panel">
            <div class="filter-bar" role="search" aria-label="Filter kecamatan">
                <div class="filter-field">
                    <label for="dt-district-search">Cari Kode atau Nama Kecamatan</label>
                    <input class="control" type="search" id="dt-district-search" x-model="search" @input="onSearchInput()" placeholder="Contoh: KEC-001 atau Sukajadi…">
                </div>
                <div class="filter-field">
                    <label for="dt-district-status">Status</label>
                    <select class="control" id="dt-district-status" x-model="status" @change="applyFilter()">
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

        <section class="list-surface datatable-surface" aria-label="Daftar kecamatan">
            <div class="surface-header datatable-header">
                <div>
                    <h2>Daftar Kecamatan</h2>
                    <p class="muted" x-text="loading ? 'Memuat data dari server…' : `${recordsFiltered} dari ${recordsTotal} kecamatan`">Memuat data…</p>
                </div>
                <div class="datatable-length">
                    <label for="dt-district-length">Tampilkan</label>
                    <select id="dt-district-length" class="control control--compact" x-model.number="length" @change="changeLength()">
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
                                <button type="button" class="sort-btn" @click="sort('code')" :class="{ 'is-sorted': sortBy === 'code' }">
                                    <span>Kode</span>
                                    <span class="sort-indicator" x-text="sortBy === 'code' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('name')" :class="{ 'is-sorted': sortBy === 'name' }">
                                    <span>Nama Kecamatan</span>
                                    <span class="sort-indicator" x-text="sortBy === 'name' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('is_active')" :class="{ 'is-sorted': sortBy === 'is_active' }">
                                    <span>Status</span>
                                    <span class="sort-indicator" x-text="sortBy === 'is_active' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('created_at')" :class="{ 'is-sorted': sortBy === 'created_at' }">
                                    <span>Ditambahkan</span>
                                    <span class="sort-indicator" x-text="sortBy === 'created_at' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="!loading && rows.length === 0">
                            <tr>
                                <td colspan="5" class="datatable-empty-cell">
                                    Tidak ada kecamatan yang cocok dengan pencarian atau filter Anda.
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr>
                                <td><span class="district-chip" x-text="row.code"></span></td>
                                <td>
                                    <a class="table-primary-link" :href="row.complaints_url" title="Lihat pengaduan di kecamatan ini">
                                        <span x-text="row.name"></span>
                                    </a>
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
                                        <button
                                            type="button"
                                            class="button button--sm"
                                            :class="row.is_active ? 'button--danger-outline' : 'button--secondary'"
                                            :disabled="togglingId === row.id"
                                            @click="toggleStatus(row)"
                                            x-text="togglingId === row.id ? 'Memproses…' : (row.is_active ? 'Nonaktifkan' : 'Aktifkan')"
                                        ></button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="mobile-results" x-show="!error">
                <template x-if="!loading && rows.length === 0">
                    <div class="datatable-empty">Tidak ada kecamatan yang cocok.</div>
                </template>
                <ul class="report-list">
                    <template x-for="row in rows" :key="'dm-' + row.id">
                        <li>
                            <a class="report-row" :href="row.edit_url">
                                <div class="report-row-main">
                                    <span class="report-row-title" x-text="row.name"></span>
                                    <span class="report-row-meta" x-text="row.code"></span>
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
                    Menampilkan <strong x-text="rangeStart"></strong>–<strong x-text="rangeEnd"></strong> dari <strong x-text="recordsFiltered"></strong> kecamatan
                    <span x-show="recordsFiltered !== recordsTotal" x-text="`(difilter dari ${recordsTotal} total)`"></span>
                </p>
                <nav class="datatable-pagination" aria-label="Halaman tabel kecamatan">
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
