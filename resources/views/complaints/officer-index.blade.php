@extends('layouts.app')

@section('title', $history ? 'Riwayat Tugas' : 'Tugas Saya')
@section('content')
    <div
        x-data="complaintsDataTable({
            endpoint: @js(route('officer.tasks.data')),
            initialSearch: @js($initialSearch),
            initialTab: @js($initialTab),
            initialPayload: @js($initialPayload),
            defaultSortBy: 'assigned_at',
            useTabs: true,
        })"
    >
        <header class="page-hero">
            <div class="page-hero-copy">
                <span class="hero-eyebrow">Petugas Lapangan · {{ auth()->user()->name }}</span>
                <h1 x-text="tab === 'riwayat' ? 'Riwayat Tugas' : 'Tugas Saya'">{{ $history ? 'Riwayat Tugas' : 'Tugas Saya' }}</h1>
                <p x-text="tab === 'riwayat' ? 'Lihat kembali daftar tugas penanganan gangguan air yang telah selesai.' : 'Periksa lokasi gangguan dan laporkan hasil penanganan lapangan Anda.'">{{ $history ? 'Lihat kembali daftar tugas penanganan gangguan air yang telah selesai.' : 'Periksa lokasi gangguan dan laporkan hasil penanganan lapangan Anda.' }}</p>
            </div>
            <div class="page-hero-actions">
                <div class="segmented-tabs" role="tablist" aria-label="Tampilan tugas">
                    <button type="button" class="segmented-tab" :class="{ 'is-active': tab === 'aktif' }" @click="switchTab('aktif')">Tugas Aktif</button>
                    <button type="button" class="segmented-tab" :class="{ 'is-active': tab === 'riwayat' }" @click="switchTab('riwayat')">Riwayat</button>
                </div>
            </div>
        </header>

        <section class="stats-grid" aria-label="Ringkasan tugas">
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': tab === 'aktif' }" @click="switchTab('aktif')">
                <div class="stat-card-top">
                    <span class="stat-label">Tugas Aktif</span>
                    <span class="stat-icon stat-icon--neutral"><x-icon name="list" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.active">{{ $summary['active'] }}</strong>
                <span class="stat-hint">Belum selesai ditangani</span>
            </button>
            <article class="stat-card">
                <div class="stat-card-top">
                    <span class="stat-label">Menunggu Mulai</span>
                    <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.waiting">{{ $summary['waiting'] }}</strong>
                <span class="stat-hint">Siap dimulai oleh Anda</span>
            </article>
            <article class="stat-card">
                <div class="stat-card-top">
                    <span class="stat-label">Sedang Diproses</span>
                    <span class="stat-icon stat-icon--progress"><x-icon name="wrench" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.in_progress">{{ $summary['in_progress'] }}</strong>
                <span class="stat-hint">Siap dilaporkan hasilnya</span>
            </article>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': tab === 'riwayat' }" @click="switchTab('riwayat')">
                <div class="stat-card-top">
                    <span class="stat-label">Tugas Selesai</span>
                    <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.completed">{{ $summary['completed'] }}</strong>
                <span class="stat-hint">Penanganan tuntas</span>
            </button>
        </section>

        <div class="filter-panel">
            <div class="filter-bar" role="search" aria-label="Cari tugas">
                <div class="filter-field">
                    <label for="dt-officer-search">Cari Lokasi / Gangguan / Nomor</label>
                    <input class="control" type="search" id="dt-officer-search" x-model="search" @input="onSearchInput()" placeholder="Ketik alamat lokasi atau jenis gangguan…">
                </div>
                <div class="filter-actions">
                    <button type="button" class="button button--secondary" x-show="search.trim() !== ''" x-cloak @click="resetFilters()">Reset</button>
                </div>
            </div>
        </div>

        <section class="list-surface datatable-surface" aria-label="Daftar tugas">
            <div class="surface-header datatable-header">
                <div>
                    <h2 x-text="tab === 'riwayat' ? 'Daftar Tugas Selesai' : 'Daftar Tugas Aktif'">{{ $history ? 'Daftar Tugas Selesai' : 'Daftar Tugas Aktif' }}</h2>
                    <p class="muted" x-text="loading ? 'Memuat data dari server…' : `${recordsFiltered} dari ${recordsTotal} tugas`">{{ $initialPayload['recordsFiltered'] }} tugas</p>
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

            <div class="datatable-progress" x-show="loading" x-cloak aria-hidden="true"></div>

            <div class="desktop-results" x-show="!error" :class="{ 'is-loading': loading }">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Lokasi</th>
                            <th scope="col">Kecamatan</th>
                            <th scope="col">Jenis Gangguan</th>
                            <th scope="col">Status</th>
                            <th scope="col">
                                <button type="button" class="sort-btn" @click="sort('assigned_at')" :class="{ 'is-sorted': sortBy === 'assigned_at' }">
                                    <span>Ditugaskan</span>
                                    <span class="sort-indicator" x-text="sortDir === 'asc' ? '▲' : '▼'"></span>
                                </button>
                            </th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="!loading && rows.length === 0">
                            <tr>
                                <td colspan="6" class="datatable-empty-cell" x-text="tab === 'riwayat' ? 'Belum ada tugas yang selesai.' : 'Belum ada tugas aktif.'"></td>
                            </tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr>
                                <td>
                                    <a class="table-primary-link" :href="row.show_url">
                                        <span x-text="row.location"></span>
                                        <span class="table-sub" x-text="row.reference"></span>
                                    </a>
                                </td>
                                <td><span class="district-chip"><x-icon name="pin" :size="14" /><span x-text="row.district_name"></span></span></td>
                                <td x-text="row.disturbance_type"></td>
                                <td>
                                    <span class="status" :class="'status--' + row.status">
                                        <span aria-hidden="true"></span>
                                        <span x-text="row.status_label"></span>
                                    </span>
                                </td>
                                <td class="table-date" x-text="row.assigned_at"></td>
                                <td>
                                    <div class="table-actions">
                                        <a
                                            class="button button--sm"
                                            :class="row.status !== 'completed' ? 'button--primary' : 'button--secondary'"
                                            :href="row.show_url"
                                            x-text="row.status === 'waiting' ? 'Mulai Tugas' : (row.status === 'in_progress' ? 'Isi Hasil' : 'Detail')"
                                        ></a>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="mobile-results" x-show="!error">
                <template x-if="!loading && rows.length === 0">
                    <div class="datatable-empty" x-text="tab === 'riwayat' ? 'Belum ada tugas selesai.' : 'Belum ada tugas aktif.'"></div>
                </template>
                <ul class="report-list">
                    <template x-for="row in rows" :key="'om-' + row.id">
                        <li>
                            <a class="report-row" :href="row.show_url">
                                <div class="report-row-main">
                                    <span class="report-row-title" x-text="row.location"></span>
                                    <span class="report-row-meta"><x-icon name="pin" :size="15" /><span x-text="`${row.district_name} · ${row.disturbance_type}`"></span></span>
                                </div>
                                <div class="report-row-side">
                                    <span class="status" :class="'status--' + row.status">
                                        <span aria-hidden="true"></span>
                                        <span x-text="row.status_label"></span>
                                    </span>
                                    <span class="report-row-date" x-text="row.assigned_at"></span>
                                </div>
                                <x-icon class="report-row-arrow" name="chevron" :size="18" />
                            </a>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="datatable-footer" x-show="!error">
                <p class="muted datatable-info">
                    Menampilkan <strong x-text="rangeStart"></strong>–<strong x-text="rangeEnd"></strong> dari <strong x-text="recordsFiltered"></strong> tugas
                </p>
                <nav class="datatable-pagination" aria-label="Halaman daftar tugas">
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
