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
                                        <button type="button" class="button button--secondary button--sm" @click="openProgress(row)">
                                            <x-icon name="history" :size="15" />View Progress
                                        </button>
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
                        <li class="report-card-mobile">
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
                            <div class="report-mobile-actions">
                                <button type="button" class="button button--secondary button--sm" @click="openProgress(row)">
                                    <x-icon name="history" :size="15" />View Progress
                                </button>
                                <a class="button button--sm" :class="row.is_primary_action ? 'button--primary' : 'button--secondary'" :href="row.show_url" x-text="row.action_label"></a>
                            </div>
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

        <div
            class="progress-drawer-backdrop"
            x-show="progressOpen"
            x-cloak
            @click.self="closeProgress()"
            @keydown.escape.window="if (progressOpen) closeProgress()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="progress-drawer-title"
        >
            <aside class="progress-drawer">
                <header class="progress-drawer-header">
                    <div class="progress-drawer-head-top">
                        <span class="hero-eyebrow">Timeline Progress</span>
                        <button type="button" class="progress-drawer-close" @click="closeProgress()" aria-label="Tutup">&times;</button>
                    </div>
                    <h2 id="progress-drawer-title" x-text="progressData?.disturbance_type || 'Progress Pengaduan'"></h2>
                    <div class="progress-drawer-meta">
                        <span class="table-sub" x-text="progressData?.reference"></span>
                        <span class="status" :class="'status--' + (progressData?.status || 'waiting')">
                            <span aria-hidden="true"></span>
                            <span x-text="progressData?.status_label || ''"></span>
                        </span>
                    </div>
                    <div class="progress-meter" x-show="progressData">
                        <div class="progress-meter-labels">
                            <span x-text="progressData?.stage_label || 'Memuat…'"></span>
                            <strong x-text="(progressData?.progress_percent ?? 0) + '%'"></strong>
                        </div>
                        <div class="progress-meter-track">
                            <div class="progress-meter-fill" :style="`width: ${progressData?.progress_percent ?? 0}%`"></div>
                        </div>
                    </div>
                </header>

                <div class="progress-drawer-body">
                    <template x-if="progressLoading">
                        <div class="progress-loading">
                            <div class="datatable-progress"></div>
                            <p class="muted">Mengambil timeline lengkap dari server…</p>
                        </div>
                    </template>

                    <template x-if="progressError">
                        <div class="message message--notice" role="alert" x-text="progressError"></div>
                    </template>

                    <template x-if="!progressLoading && !progressError && progressData">
                        <div class="progress-sections">
                            <dl class="progress-info-grid">
                                <div class="progress-info-tile">
                                    <dt>Pelapor</dt>
                                    <dd x-text="progressData.customer_name || '—'"></dd>
                                </div>
                                <div class="progress-info-tile">
                                    <dt>Kecamatan</dt>
                                    <dd x-text="progressData.district_name || '—'"></dd>
                                </div>
                                <div class="progress-info-tile">
                                    <dt>Petugas Lapangan</dt>
                                    <dd x-text="progressData.officer ? progressData.officer.name : 'Belum ditugaskan'"></dd>
                                </div>
                                <div class="progress-info-tile">
                                    <dt>Lokasi</dt>
                                    <dd x-text="progressData.location || '—'"></dd>
                                </div>
                            </dl>

                            <section class="progress-block">
                                <h3>Tahapan Alur</h3>
                                <ol class="progress-milestones">
                                    <template x-for="m in progressData.milestones" :key="m.step">
                                        <li class="progress-milestone" :class="'is-' + m.state">
                                            <span class="progress-milestone-badge" x-text="m.state === 'done' ? '✓' : m.step"></span>
                                            <div>
                                                <strong x-text="m.title"></strong>
                                                <span x-text="m.description"></span>
                                            </div>
                                        </li>
                                    </template>
                                </ol>
                            </section>

                            <template x-if="progressData.report">
                                <section class="progress-block progress-report-card">
                                    <div class="progress-report-head">
                                        <h3>Hasil Penanganan Petugas</h3>
                                        <span class="self-tag" x-text="'Versi ' + progressData.report.version"></span>
                                    </div>
                                    <dl class="progress-report-dl">
                                        <div>
                                            <dt>Tindakan</dt>
                                            <dd class="multiline" x-text="progressData.report.action_taken"></dd>
                                        </div>
                                        <div>
                                            <dt>Hasil</dt>
                                            <dd class="multiline" x-text="progressData.report.result"></dd>
                                        </div>
                                    </dl>
                                </section>
                            </template>

                            <section class="progress-block">
                                <h3>Timeline Lengkap (<span x-text="progressData.events.length"></span> Aktivitas)</h3>
                                <ol class="rich-timeline">
                                    <template x-for="ev in progressData.events" :key="ev.id">
                                        <li class="rich-timeline-item" :class="{ 'is-latest': ev.is_latest }">
                                            <span class="rich-timeline-dot" aria-hidden="true"></span>
                                            <div class="rich-timeline-card">
                                                <div class="rich-timeline-top">
                                                    <strong x-text="ev.title"></strong>
                                                    <time x-text="ev.occurred_at"></time>
                                                </div>
                                                <div class="rich-timeline-meta">
                                                    <span>Oleh <strong x-text="ev.actor_name"></strong></span>
                                                    <template x-if="ev.from_status && ev.to_status">
                                                        <span class="rich-transition-pill" x-text="`${ev.from_status} → ${ev.to_status}`"></span>
                                                    </template>
                                                    <template x-if="!ev.from_status && ev.to_status">
                                                        <span class="rich-transition-pill" x-text="`Status: ${ev.to_status}`"></span>
                                                    </template>
                                                    <template x-if="ev.report_version">
                                                        <span class="self-tag" x-text="'Laporan v' + ev.report_version"></span>
                                                    </template>
                                                </div>
                                            </div>
                                        </li>
                                    </template>
                                </ol>
                            </section>
                        </div>
                    </template>
                </div>

                <footer class="progress-drawer-footer">
                    <button type="button" class="button button--secondary" @click="closeProgress()">Tutup</button>
                    <a class="button button--primary" :href="progressData?.show_url || '#'">Buka Detail &amp; Aksi</a>
                </footer>
            </aside>
        </div>
    </div>
@endsection
