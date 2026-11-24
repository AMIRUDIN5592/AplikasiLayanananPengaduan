@extends('layouts.app')

@section('title', 'Antrean Pengaduan')
@section('content')
    <div
        x-data="complaintsDataTable({
            endpoint: @js(route('admin.complaints.data')),
            initialSearch: @js($initialSearch),
            initialStatus: @js($initialStatus),
            initialDistrict: @js($initialDistrict),
            initialPayload: @js($initialPayload),
            defaultSortBy: 'created_at',
        })"
    >
        <header class="page-hero">
            <div class="page-hero-copy">
                <span class="hero-eyebrow">Panel Operasional Admin</span>
                <h1>Antrean Pengaduan</h1>
                <p>Verifikasi laporan masuk, tugaskan petugas lapangan, dan periksa hasil penanganan secara terpusat.</p>
            </div>
        </header>

        <section class="stats-grid" aria-label="Ringkasan antrean pengaduan">
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': !status && !district && search === '' }" @click="resetFilters()">
                <div class="stat-card-top">
                    <span class="stat-label">Total Pengaduan</span>
                    <span class="stat-icon stat-icon--neutral"><x-icon name="list" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.total">{{ $summary['total'] }}</strong>
                <span class="stat-hint">Semua laporan masuk</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'waiting' }" @click="filterByStatus('waiting')">
                <div class="stat-card-top">
                    <span class="stat-label">Perlu Tindakan</span>
                    <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.waiting">{{ $summary['waiting'] }}</strong>
                <span class="stat-hint">Menunggu verifikasi &amp; proses</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'in_progress' }" @click="filterByStatus('in_progress')">
                <div class="stat-card-top">
                    <span class="stat-label">Sedang Diproses</span>
                    <span class="stat-icon stat-icon--progress"><x-icon name="wrench" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.in_progress">{{ $summary['in_progress'] }}</strong>
                <span class="stat-hint">Dalam penanganan petugas</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'completed' }" @click="filterByStatus('completed')">
                <div class="stat-card-top">
                    <span class="stat-label">Selesai</span>
                    <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.completed">{{ $summary['completed'] }}</strong>
                <span class="stat-hint">Laporan telah ditutup</span>
            </button>
        </section>

        <div class="filter-panel">
            <div class="filter-bar filter-bar--users" role="search" aria-label="Filter pengaduan">
                <div class="filter-field">
                    <label for="dt-admin-search">Cari Gangguan / Referensi / Lokasi</label>
                    <input class="control" type="search" id="dt-admin-search" x-model="search" @input="onSearchInput()" placeholder="Ketik jenis gangguan, lokasi, atau nomor…">
                </div>
                <div class="filter-field">
                    <label for="dt-admin-status">Status</label>
                    <select class="control" id="dt-admin-status" x-model="status" @change="applyFilter()">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label for="dt-admin-district">Kecamatan</label>
                    @php
                        $districtOptions = $districts->map(fn ($item) => [
                            'value' => (string) $item->id,
                            'label' => $item->name . ($item->is_active ? '' : ' (nonaktif)'),
                            'sub' => $item->code,
                        ])->values()->all();
                    @endphp
                    <x-select2
                        id="dt-admin-district"
                        :options="$districtOptions"
                        :value="$initialDistrict"
                        placeholder="Semua kecamatan"
                        search-placeholder="Cari nama atau kode kecamatan…"
                        sync-expr="district"
                        @select2-change="district = $event.detail.value; applyFilter()"
                    />
                </div>
                <div class="filter-actions">
                    <button type="button" class="button button--secondary" x-show="hasActiveFilters" x-cloak @click="resetFilters()">Reset</button>
                </div>
            </div>
        </div>

        <section class="list-surface datatable-surface" aria-label="Daftar pengaduan">
            <div class="surface-header datatable-header">
                <div>
                    <h2>Daftar Antrean</h2>
                    <p class="muted" x-text="loading ? 'Memuat data dari server…' : `${recordsFiltered} dari ${recordsTotal} pengaduan`">{{ $initialPayload['recordsFiltered'] }} pengaduan</p>
                </div>
                <div class="datatable-length">
                    <label for="dt-admin-length">Tampilkan</label>
                    <select id="dt-admin-length" class="control control--compact" x-model.number="length" @change="changeLength()">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span>entri</span>
                </div>
            </div>

            <div class="datatable-progress" x-show="loading" x-cloak aria-hidden="true"></div>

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
                                <button type="button" class="sort-btn" @click="sort('disturbance_type')" :class="{ 'is-sorted': sortBy === 'disturbance_type' }">
                                    <span>Gangguan</span>
                                    <span class="sort-indicator" x-text="sortBy === 'disturbance_type' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">Kecamatan</th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('status')" :class="{ 'is-sorted': sortBy === 'status' }">
                                    <span>Status</span>
                                    <span class="sort-indicator" x-text="sortBy === 'status' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col">Tahap</th>
                            <th scope="col">Petugas</th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('created_at')" :class="{ 'is-sorted': sortBy === 'created_at' }">
                                    <span>Tanggal Masuk</span>
                                    <span class="sort-indicator" x-text="sortBy === 'created_at' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                </button>
                            </th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="!loading && rows.length === 0">
                            <tr>
                                <td colspan="7" class="datatable-empty-cell">
                                    Belum ada pengaduan yang sesuai dengan pencarian atau filter Anda.
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr>
                                <td>
                                    <a class="table-primary-link" :href="row.show_url">
                                        <span x-text="row.disturbance_type"></span>
                                        <span class="table-sub" x-text="row.reference"></span>
                                    </a>
                                </td>
                                <td>
                                    <a class="district-chip district-chip--link" :href="row.district_edit_url" title="Kelola master kecamatan">
                                        <x-icon name="pin" :size="14" />
                                        <span x-text="row.district_name"></span>
                                    </a>
                                </td>
                                <td>
                                    <span class="status" :class="'status--' + row.status">
                                        <span aria-hidden="true"></span>
                                        <span x-text="row.status_label"></span>
                                    </span>
                                </td>
                                <td x-text="row.stage_label"></td>
                                <td x-text="row.officer_name"></td>
                                <td class="table-date" x-text="row.created_at"></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--sm" :class="row.is_primary_action ? 'button--primary' : 'button--secondary'" :href="row.show_url" x-text="row.action_label"></a>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="mobile-results" x-show="!error">
                <template x-if="!loading && rows.length === 0">
                    <div class="datatable-empty">Belum ada pengaduan yang sesuai.</div>
                </template>
                <ul class="report-list">
                    <template x-for="row in rows" :key="'am-' + row.id">
                        <li>
                            <a class="report-row" :href="row.show_url">
                                <div class="report-row-main">
                                    <span class="report-row-title" x-text="row.disturbance_type"></span>
                                    <span class="report-row-meta"><x-icon name="pin" :size="15" /><span x-text="row.district_name"></span></span>
                                    <span class="report-row-meta" x-text="row.officer_name !== '—' ? `${row.stage_label} · ${row.officer_name}` : row.stage_label"></span>
                                </div>
                                <div class="report-row-side">
                                    <span class="status" :class="'status--' + row.status">
                                        <span aria-hidden="true"></span>
                                        <span x-text="row.status_label"></span>
                                    </span>
                                    <span class="report-row-date" x-text="row.created_at"></span>
                                </div>
                                <x-icon class="report-row-arrow" name="chevron" :size="18" />
                            </a>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="datatable-footer" x-show="!error">
                <p class="muted datatable-info">
                    Menampilkan <strong x-text="rangeStart"></strong>–<strong x-text="rangeEnd"></strong> dari <strong x-text="recordsFiltered"></strong> pengaduan
                    <span x-show="recordsFiltered !== recordsTotal" x-text="`(difilter dari ${recordsTotal} total)`"></span>
                </p>
                <nav class="datatable-pagination" aria-label="Halaman antrean pengaduan">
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
