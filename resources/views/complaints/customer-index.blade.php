@extends('layouts.app')

@section('title', 'Pengaduan Saya')
@section('content')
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
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Total Laporan</span>
                <span class="stat-icon stat-icon--neutral"><x-icon name="list" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['total'] }}</strong>
            <span class="stat-hint">Semua pengaduan Anda</span>
        </article>
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Menunggu</span>
                <span class="stat-icon stat-icon--waiting"><x-icon name="clock" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['waiting'] }}</strong>
            <span class="stat-hint">Dalam antrean pemeriksaan</span>
        </article>
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Diproses</span>
                <span class="stat-icon stat-icon--progress"><x-icon name="wrench" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['in_progress'] }}</strong>
            <span class="stat-hint">Sedang ditangani petugas</span>
        </article>
        <article class="stat-card">
            <div class="stat-card-top">
                <span class="stat-label">Selesai</span>
                <span class="stat-icon stat-icon--completed"><x-icon name="check-circle" :size="18" /></span>
            </div>
            <strong class="stat-value">{{ $summary['completed'] }}</strong>
            <span class="stat-hint">Penanganan telah tuntas</span>
        </article>
    </section>

    @if ($complaints->isEmpty())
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
                    <h3>Kirim Detail & Lokasi</h3>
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
        <section aria-label="Daftar pengaduan" class="list-surface">
            <div class="surface-header">
                <div>
                    <h2>Daftar Pengaduan</h2>
                    <p class="muted">Menampilkan {{ $complaints->count() }} dari {{ $complaints->total() }} laporan</p>
                </div>
            </div>
            <x-complaint-rows :complaints="$complaints" route-name="customer.complaints.show" />
        </section>
        {{ $complaints->links('components.pagination') }}
    @endif
@endsection
