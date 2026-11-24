@extends('layouts.app')

@section('title', $history ? 'Riwayat Tugas' : 'Tugas Saya')
@section('content')
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Petugas Lapangan · {{ auth()->user()->name }}</span>
            <h1>{{ $history ? 'Riwayat Tugas' : 'Tugas Saya' }}</h1>
            <p>{{ $history ? 'Lihat kembali daftar tugas penanganan gangguan air yang telah selesai.' : 'Periksa lokasi gangguan dan laporkan hasil penanganan lapangan Anda.' }}</p>
        </div>
        <div class="page-hero-actions">
            <div class="segmented-tabs" role="tablist" aria-label="Tampilan tugas">
                <a href="{{ route('officer.tasks.index') }}" @class(['segmented-tab', 'is-active' => !$history])>Tugas Aktif</a>
                <a href="{{ route('officer.tasks.index', ['tab' => 'riwayat']) }}" @class(['segmented-tab', 'is-active' => $history])>Riwayat</a>
            </div>
        </div>
    </header>

    <section class="stats-grid" aria-label="Ringkasan tugas">
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Tugas Aktif</span>
                <span class="stat-icon stat-icon--neutral"><x-icon name="list" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['active'] }}</strong>
            <span class="stat-hint">Belum selesai ditangani</span>
        </article>
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Menunggu Mulai</span>
                <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['waiting'] }}</strong>
            <span class="stat-hint">Menunggu proses admin</span>
        </article>
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Sedang Diproses</span>
                <span class="stat-icon stat-icon--progress"><x-icon name="wrench" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['in_progress'] }}</strong>
            <span class="stat-hint">Siap dilaporkan hasilnya</span>
        </article>
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Tugas Selesai</span>
                <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['completed'] }}</strong>
            <span class="stat-hint">Penanganan tuntas</span>
        </article>
    </section>

    @if ($assignments->isEmpty())
        <x-empty-state :title="$history ? 'Belum ada tugas selesai' : 'Belum ada tugas aktif'" :description="$history ? 'Tugas yang sudah selesai akan tampil di sini.' : 'Tugas yang diberikan admin akan muncul di sini.'" />
    @else
        <section class="list-surface" aria-label="Daftar tugas">
            <div class="surface-header">
                <div>
                    <h2>{{ $history ? 'Daftar Tugas Selesai' : 'Daftar Tugas Aktif' }}</h2>
                    <p class="muted">{{ $assignments->total() }} tugas</p>
                </div>
            </div>
            <ul class="report-list">
                @foreach ($assignments as $assignment)
                    @php($complaint = $assignment->complaint)
                    <li>
                        <a class="report-row" href="{{ route('officer.tasks.show', $complaint->reference) }}">
                            <div class="report-row-main">
                                <span class="report-row-title">{{ $complaint->location }}</span>
                                <span class="report-row-meta"><x-icon name="pin" :size="16" />{{ $complaint->district->name }} · {{ $complaint->disturbance_type }}</span>
                            </div>
                            <div class="report-row-side">
                                <x-status :status="$complaint->status" />
                                <span class="report-row-date"><x-time :value="$assignment->assigned_at" /></span>
                            </div>
                            <x-icon class="report-row-arrow" name="chevron" :size="18" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
        {{ $assignments->links('components.pagination') }}
    @endif
@endsection
