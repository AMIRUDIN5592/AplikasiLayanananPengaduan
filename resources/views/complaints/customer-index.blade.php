@extends('layouts.app')

@section('title', 'Pengaduan Saya')
@section('content')
    <div
        x-data="complaintsDataTable({
            endpoint: @js(route('customer.complaints.data')),
            initialSearch: @js($initialSearch),
            initialStatus: @js($initialStatus),
            initialPayload: @js($initialPayload),
            defaultSortBy: 'created_at',
        })"
    >
        <header class="page-hero">
            <div class="page-hero-copy">
                <span class="hero-eyebrow">Halo, {{ auth()->user()->name }}</span>
                <h1>Pengaduan Saya</h1>
                <p>Lihat perkembangan laporan gangguan air yang Anda kirim dan pantau setiap tahap penanganannya.</p>
            </div>
            <div class="page-hero-actions">
                <a href="{{ route('customer.complaints.create') }}" class="button button--primary button--hero">
                    <x-icon name="plus" :size="19" />Buat Pengaduan
                </a>
            </div>
        </header>

        <section class="stats-grid" aria-label="Ringkasan pengaduan">
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': !status && search === '' }" @click="resetFilters()">
                <div class="stat-card-top">
                    <span class="stat-label">Total Laporan</span>
                    <span class="stat-icon stat-icon--neutral"><x-icon name="list" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.total">{{ $summary['total'] }}</strong>
                <span class="stat-hint">Semua pengaduan Anda</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'waiting' }" @click="filterByStatus('waiting')">
                <div class="stat-card-top">
                    <span class="stat-label">Menunggu</span>
                    <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.waiting">{{ $summary['waiting'] }}</strong>
                <span class="stat-hint">Dalam antrean pemeriksaan</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'in_progress' }" @click="filterByStatus('in_progress')">
                <div class="stat-card-top">
                    <span class="stat-label">Diproses</span>
                    <span class="stat-icon stat-icon--progress"><x-icon name="wrench" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.in_progress">{{ $summary['in_progress'] }}</strong>
                <span class="stat-hint">Sedang ditangani petugas</span>
            </button>
            <button type="button" class="stat-card stat-card--link stat-card--button" :class="{ 'stat-card--active': status === 'completed' }" @click="filterByStatus('completed')">
                <div class="stat-card-top">
                    <span class="stat-label">Selesai</span>
                    <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
                </div>
                <strong class="stat-value" x-text="summary.completed">{{ $summary['completed'] }}</strong>
                <span class="stat-hint">Penanganan telah tuntas</span>
            </button>
        </section>

        @if ($summary['total'] === 0)
            <x-empty-state title="Belum ada pengaduan" description="Laporkan gangguan air di lokasi Anda agar segera ditindaklanjuti oleh tim kami.">
                <a href="{{ route('customer.complaints.create') }}" class="button button--primary">
                    <x-icon name="plus" :size="18" />Buat Pengaduan Pertama
                </a>
            </x-empty-state>

            <section class="guide-section" aria-labelledby="guide-heading">
                <div class="guide-header">
                    <h2 id="guide-heading">Cara Kerja Pelaporan</h2>
                    <p>Tiga langkah mudah dari pengiriman laporan hingga gangguan selesai ditangani.</p>
                </div>
                <div class="steps-grid">
                    <article class="step-card">
                        <span class="step-number">01</span>
                        <span class="step-icon"><x-icon name="send" :size="20" /></span>
                        <h3>Kirim Detail &amp; Lokasi</h3>
                        <p>Jelaskan jenis gangguan air dan tentukan lokasi secara manual atau otomatis dari perangkat.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-number">02</span>
                        <span class="step-icon"><x-icon name="wrench" :size="20" /></span>
                        <h3>Penanganan Lapangan</h3>
                        <p>Laporan diteruskan kepada petugas lapangan di kecamatan terkait untuk segera diperiksa.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-number">03</span>
                        <span class="step-icon"><x-icon name="check-circle" :size="20" /></span>
                        <h3>Pantau Hingga Selesai</h3>
                        <p>Periksa pembaruan status dan riwayat penanganan langsung dari halaman Pengaduan Saya.</p>
                    </article>
                </div>
            </section>
        @else
            <div class="filter-panel">
                <div class="filter-bar" role="search" aria-label="Filter pengaduan saya">
                    <div class="filter-field">
                        <label for="dt-cust-search">Cari Gangguan / Lokasi / Nomor</label>
                        <input class="control" type="search" id="dt-cust-search" x-model="search" @input="onSearchInput()" placeholder="Ketik jenis gangguan atau lokasi…">
                    </div>
                    <div class="filter-field">
                        <label for="dt-cust-status">Status</label>
                        <select class="control" id="dt-cust-status" x-model="status" @change="applyFilter()">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $option)
                                <option value="{{ $option->value }}">{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="button" class="button button--secondary" x-show="hasActiveFilters" x-cloak @click="resetFilters()">Reset</button>
                    </div>
                </div>
            </div>

            <section aria-label="Daftar pengaduan" class="list-surface datatable-surface">
                <div class="surface-header datatable-header">
                    <div>
                        <h2>Daftar Pengaduan</h2>
                        <p class="muted" x-text="loading ? 'Memuat data dari server…' : `${recordsFiltered} dari ${recordsTotal} laporan`">{{ $initialPayload['recordsFiltered'] }} laporan</p>
                    </div>
                    <div class="datatable-length">
                        <label for="dt-cust-length">Tampilkan</label>
                        <select id="dt-cust-length" class="control control--compact" x-model.number="length" @change="changeLength()">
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
                                <th scope="col">
                                    <button type="button" class="sort-btn" @click="sort('disturbance_type')" :class="{ 'is-sorted': sortBy === 'disturbance_type' }">
                                        <span>Gangguan</span>
                                        <span class="sort-indicator" x-text="sortBy === 'disturbance_type' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                    </button>
                                </th>
                                <th scope="col">Kecamatan</th>
                                <th scope="col">Lokasi</th>
                                <th scope="col">
                                    <button type="button" class="sort-btn" @click="sort('status')" :class="{ 'is-sorted': sortBy === 'status' }">
                                        <span>Status</span>
                                        <span class="sort-indicator" x-text="sortBy === 'status' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                    </button>
                                </th>
                                <th scope="col">
                                    <button type="button" class="sort-btn" @click="sort('created_at')" :class="{ 'is-sorted': sortBy === 'created_at' }">
                                        <span>Tanggal</span>
                                        <span class="sort-indicator" x-text="sortBy === 'created_at' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅'"></span>
                                    </button>
                                </th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="!loading && rows.length === 0">
                                <tr>
                                    <td colspan="6" class="datatable-empty-cell">Tidak ada laporan yang cocok dengan filter Anda.</td>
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
                                    <td><span class="district-chip"><x-icon name="pin" :size="14" /><span x-text="row.district_name"></span></span></td>
                                    <td x-text="row.location"></td>
                                    <td>
                                        <span class="status" :class="'status--' + row.status">
                                            <span aria-hidden="true"></span>
                                            <span x-text="row.status_label"></span>
                                        </span>
                                    </td>
                                    <td class="table-date" x-text="row.created_at"></td>
                                    <td>
                                        <div class="table-actions">
                                            <a class="button button--secondary button--sm" :href="row.show_url">Detail</a>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="mobile-results" x-show="!error">
                    <template x-if="!loading && rows.length === 0">
                        <div class="datatable-empty">Tidak ada laporan yang cocok.</div>
                    </template>
                    <ul class="report-list">
                        <template x-for="row in rows" :key="'cm-' + row.id">
                            <li>
                                <a class="report-row" :href="row.show_url">
                                    <div class="report-row-main">
                                        <span class="report-row-title" x-text="row.disturbance_type"></span>
                                        <span class="report-row-meta"><x-icon name="pin" :size="15" /><span x-text="row.district_name"></span></span>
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
                        Menampilkan <strong x-text="rangeStart"></strong>–<strong x-text="rangeEnd"></strong> dari <strong x-text="recordsFiltered"></strong> laporan
                    </p>
                    <nav class="datatable-pagination" aria-label="Halaman pengaduan saya">
                        <button type="button" class="button button--secondary button--sm" :disabled="page <= 1 || loading" @click="goToPage(page - 1)">Sebelumnya</button>
                        <template x-for="num in pageNumbers" :key="num">
                            <button type="button" class="button button--sm" :class="num === page ? 'button--primary' : 'button--secondary'" :disabled="loading" @click="goToPage(num)" x-text="num"></button>
                        </template>
                        <button type="button" class="button button--secondary button--sm" :disabled="page >= totalPages || loading" @click="goToPage(page + 1)">Berikutnya</button>
                    </nav>
                </div>
            </section>
        @endif
    </div>
@endsection
