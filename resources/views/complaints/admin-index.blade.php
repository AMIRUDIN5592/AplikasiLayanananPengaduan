@extends('layouts.app')

@section('title', 'Antrean Pengaduan')
@section('content')
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Panel Operasional Admin</span>
            <h1>Antrean Pengaduan</h1>
            <p>Verifikasi laporan masuk, tugaskan petugas lapangan, dan periksa hasil penanganan secara terpusat.</p>
        </div>
    </header>

    <section class="stats-grid" aria-label="Ringkasan antrean pengaduan">
        <a href="{{ route('admin.complaints.index') }}" @class(['stat-card stat-card--link', 'stat-card--active' => !$status && !$districtId])>
            <div class="stat-card-top">
                <span class="stat-label">Total Pengaduan</span>
                <span class="stat-icon stat-icon--neutral"><x-icon name="list" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['total'] }}</strong>
            <span class="stat-hint">Semua laporan masuk</span>
        </a>
        <a href="{{ route('admin.complaints.index', ['status' => 'waiting']) }}" @class(['stat-card stat-card--link', 'stat-card--active' => $status?->value === 'waiting'])>
            <div class="stat-card-top">
                <span class="stat-label">Perlu Tindakan</span>
                <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['waiting'] }}</strong>
            <span class="stat-hint">Menunggu verifikasi & proses</span>
        </a>
        <a href="{{ route('admin.complaints.index', ['status' => 'in_progress']) }}" @class(['stat-card stat-card--link', 'stat-card--active' => $status?->value === 'in_progress'])>
            <div class="stat-card-top">
                <span class="stat-label">Sedang Diproses</span>
                <span class="stat-icon stat-icon--progress"><x-icon name="wrench" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['in_progress'] }}</strong>
            <span class="stat-hint">Dalam penanganan petugas</span>
        </a>
        <a href="{{ route('admin.complaints.index', ['status' => 'completed']) }}" @class(['stat-card stat-card--link', 'stat-card--active' => $status?->value === 'completed'])>
            <div class="stat-card-top">
                <span class="stat-label">Selesai</span>
                <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['completed'] }}</strong>
            <span class="stat-hint">Laporan telah ditutup</span>
        </a>
    </section>

    <div class="filter-panel">
        <form class="filter-bar" action="{{ route('admin.complaints.index') }}" method="GET" aria-label="Filter pengaduan">
            <div class="filter-field">
                <label for="status">Status</label>
                <select class="control" name="status" id="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $option)
                        <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="district">Kecamatan</label>
                <select class="control" name="district" id="district">
                    <option value="">Semua kecamatan</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}" @selected($districtId === $district->id)>{{ $district->name }}{{ $district->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button class="button button--primary" type="submit"><x-icon name="filter" :size="18" />Terapkan Filter</button>
                @if ($status || $districtId)<a class="button button--quiet" href="{{ route('admin.complaints.index') }}">Hapus Filter</a>@endif
            </div>
        </form>
    </div>

    @if ($complaints->isEmpty())
        <x-empty-state title="Belum ada pengaduan" :description="$status || $districtId ? 'Ubah atau hapus filter untuk menampilkan pengaduan lain.' : 'Pengaduan baru dari pelanggan akan muncul di sini.'">
            @if ($status || $districtId)
                <a class="button button--secondary" href="{{ route('admin.complaints.index') }}">Tampilkan Semua Pengaduan</a>
            @endif
        </x-empty-state>
    @else
        <section class="list-surface" aria-label="Daftar pengaduan">
            <div class="surface-header">
                <div>
                    <h2>Daftar Antrean</h2>
                    <p class="muted">{{ $complaints->total() }} pengaduan ditemukan</p>
                </div>
            </div>
            <div class="desktop-results">
                <table class="data-table">
                    <thead>
                        <tr><th scope="col">Gangguan</th><th scope="col">Kecamatan</th><th scope="col">Status</th><th scope="col">Tahap</th><th scope="col">Petugas</th><th scope="col">Tanggal Masuk</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($complaints as $complaint)
                            <tr>
                                <td>
                                    <a class="table-primary-link" href="{{ route('admin.complaints.show', $complaint->reference) }}">
                                        <span>{{ $complaint->disturbance_type }}</span>
                                        <span class="table-sub">{{ $complaint->reference }}</span>
                                    </a>
                                </td>
                                <td><span class="district-chip"><x-icon name="pin" :size="14" />{{ $complaint->district->name }}</span></td>
                                <td><x-status :status="$complaint->status" /></td>
                                <td>{{ $complaint->workflowState()->stage()->label() }}</td>
                                <td>{{ $complaint->assignment?->officer?->name ?? '—' }}</td>
                                <td class="table-date"><x-time :value="$complaint->created_at" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mobile-results"><x-complaint-rows :complaints="$complaints" route-name="admin.complaints.show" variant="admin" /></div>
        </section>
        {{ $complaints->links('components.pagination') }}
    @endif
@endsection
