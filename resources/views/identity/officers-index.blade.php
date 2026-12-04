@extends('layouts.app')

@section('title', 'Master Petugas')
@section('content')
    <div
        x-data="officersDataTable({
            endpoint: @js(route('admin.officers.data')),
            csrf: @js(csrf_token()),
            initialSearch: @js($initialSearch),
            initialDistrict: @js($initialDistrict),
            initialStatus: @js($initialStatus),
            summary: @js($summary),
        })"
    >
        <header class="page-hero">
            <div class="page-hero-copy">
                <span class="hero-eyebrow">Data Master Petugas</span>
                <h1>Master Petugas Lapangan</h1>
                <p>Kelola akun petugas lapangan beserta wilayah kecamatan tugasnya agar delegasi pengaduan selalu tepat sasaran.</p>
            </div>
            <div class="page-hero-actions">
                <a href="{{ route('admin.officers.create') }}" class="button button--primary button--hero">
                    <x-icon name="plus" :size="19" />Tambah Petugas
                </a>
            </div>
        </header>

        <section class="stats-grid" aria-label="Ringkasan petugas lapangan">
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': !status && !district && search === '' }" @click="resetFilters()">
                <div class="stat-card-top">
                    <span class="stat-label">Total Petugas</span>
                    <span class="stat-icon stat-icon--neutral"><x-icon name="wrench" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.total">{{ $summary['total'] }}</strong>
                <span class="stat-hint">Semua petugas lapangan</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'active' }" @click="filterByStatus('active')">
                <div class="stat-card-top">
                    <span class="stat-label">Petugas Aktif</span>
                    <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.active">{{ $summary['active'] }}</strong>
                <span class="stat-hint">Siap menerima penugasan</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'inactive' }" @click="filterByStatus('inactive')">
                <div class="stat-card-top">
                    <span class="stat-label">Nonaktif</span>
                    <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.inactive">{{ $summary['inactive'] }}</strong>
                <span class="stat-hint">Tidak tampil di delegasi</span>
            </button>
            <article class="stat-card">
                <div class="stat-card-top">
                    <span class="stat-label">Belum Ada Wilayah</span>
                    <span class="stat-icon stat-icon--progress"><x-icon name="pin" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.unassigned">{{ $summary['unassigned'] }}</strong>
                <span class="stat-hint">Perlu penetapan kecamatan</span>
            </article>
        </section>

        <template x-if="notice">
            <div class="message" :class="noticeType === 'success' ? 'message--success' : 'message--notice'" role="status">
                <span x-text="notice"></span>
            </div>
        </template>

        <div class="filter-panel">
            <div class="filter-bar filter-bar--users" role="search" aria-label="Filter petugas lapangan">
                <div class="filter-field">
                    <label for="dt-officer-search">Cari Nama atau Username</label>
                    <input class="control" type="search" id="dt-officer-search" x-model="search" @input="onSearchInput()" placeholder="Contoh: budi atau petugas1…">
                </div>
                <div class="filter-field">
                    <label for="dt-officer-district">Wilayah Kecamatan</label>
                    @php
                        $districtOptions = $districts->map(fn ($item) => [
                            'value' => (string) $item->id,
                            'label' => $item->name . ($item->is_active ? '' : ' (nonaktif)'),
                            'sub' => $item->code,
                        ])->values()->all();
                    @endphp
                    <x-select2
                        id="dt-officer-district"
                        :options="$districtOptions"
                        :value="$initialDistrict"
                        placeholder="Semua kecamatan"
                        search-placeholder="Cari nama atau kode kecamatan…"
                        sync-expr="district"
                        @select2-change="district = $event.detail.value; applyFilter()"
                    />
                </div>
                <div class="filter-field">
                    <label for="dt-officer-status">Status</label>
                    <select class="control" id="dt-officer-status" x-model="status" @change="applyFilter()">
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

        <section class="list-surface datatable-surface" aria-label="Daftar petugas lapangan">
            <div class="surface-header datatable-header">
                <div>
                    <h2>Daftar Petugas Lapangan</h2>
                    <p class="muted" x-text="loading ? 'Memuat data dari server…' : `${recordsFiltered} dari ${recordsTotal} petugas`">Memuat data…</p>
                </div>
                <div class="datatable-length">
                    <label for="dt-officer-length">Tampilkan</label>
                    <select id="dt-officer-length" class="control control--compact" x-model.number="length" @change="changeLength()">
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
                                    <span>Petugas</span>
                                    <span class="sort-indicator" x-text="sortBy === 'name' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">Wilayah Kecamatan</th>
                            <th scope="col">Tugas Aktif</th>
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
                                    Tidak ada petugas lapangan yang cocok dengan pencarian atau filter Anda.
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr>
                                <td>
                                    <div class="table-user">
                                        <span class="table-avatar" aria-hidden="true" x-text="row.initial"></span>
                                        <div>
                                            <div class="table-user-name" x-text="row.name"></div>
                                            <span class="table-sub" x-text="'@' + row.username"></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <template x-if="row.district_name">
                                        <a class="district-chip district-chip--link" :href="row.district_edit_url" title="Buka master kecamatan">
                                            <x-icon name="pin" :size="14" />
                                            <span x-text="row.district_name"></span>
                                        </a>
                                    </template>
                                    <template x-if="!row.district_name">
                                        <span class="status status--waiting"><span aria-hidden="true"></span>Belum ditetapkan</span>
                                    </template>
                                </td>
                                <td class="mono-value" x-text="row.active_tasks + ' tugas'"></td>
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
                    <div class="datatable-empty">Tidak ada petugas yang cocok.</div>
                </template>
                <ul class="report-list">
                    <template x-for="row in rows" :key="'om-' + row.id">
                        <li>
                            <a class="report-row" :href="row.edit_url">
                                <div class="report-row-main">
                                    <span class="report-row-title" x-text="row.name"></span>
                                    <span class="report-row-meta" x-text="'@' + row.username + ' · ' + (row.district_name || 'Belum ada wilayah')"></span>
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
                    Menampilkan <strong x-text="rangeStart"></strong>–<strong x-text="rangeEnd"></strong> dari <strong x-text="recordsFiltered"></strong> petugas
                    <span x-show="recordsFiltered !== recordsTotal" x-text="`(difilter dari ${recordsTotal} total)`"></span>
                </p>
                <nav class="datatable-pagination" aria-label="Halaman tabel petugas">
                    <button type="button" class="button button--secondary button--sm" :disabled="page <= 1 || loading" @click="goToPage(page - 1)">Sebelumnya</button>
                    <template x-for="num in pageNumbers" :key="num">
                        <button type="button" class="button button--sm" :class="num === page ? 'button--primary' : 'button--secondary'" :disabled="loading" @click="goToPage(num)" x-text="num"></button>
                    </template>
                    <button type="button" class="button button--secondary button--sm" :disabled="page >= totalPages || loading" @click="goToPage(page + 1)">Berikutnya</button>
                </nav>
            </div>
        </section>
    </div>
@endsection
