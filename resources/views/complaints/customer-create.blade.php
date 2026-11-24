@extends('layouts.app')

@section('title', 'Buat Pengaduan')
@section('content')
    <a class="back-link" href="{{ route('customer.complaints.index') }}"><x-icon name="back" :size="18" />Pengaduan Saya</a>
    <header class="page-hero">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Laporan Baru</span>
            <h1>Buat Pengaduan</h1>
            <p>Isi lokasi dan detail gangguan air yang Anda alami agar petugas lapangan dapat segera menanganinya.</p>
        </div>
    </header>
    <div class="form-layout-grid">
        <section class="section-panel" aria-label="Form pengaduan">
            <livewire:create-complaint-form />
        </section>
        <aside class="section-panel" aria-labelledby="form-tips">
            <h2 id="form-tips">Tips Pelaporan Cepat</h2>
            <dl class="details-list">
                <div>
                    <dt>1. Jelaskan Kondisi Air</dt>
                    <dd class="muted">Sebutkan apakah air mati total, aliran kecil, keruh, atau ada kebocoran pipa serta waktu mulai terjadi.</dd>
                </div>
                <div>
                    <dt>2. Lokasi Akurat</dt>
                    <dd class="muted">Pilih kecamatan yang tepat dan sertakan patokan jalan atau gunakan titik lokasi perangkat.</dd>
                </div>
                <div>
                    <dt>3. Pantau Progres</dt>
                    <dd class="muted">Setelah dikirim, Anda akan mendapatkan nomor referensi untuk memantau status penanganan secara langsung.</dd>
                </div>
            </dl>
        </aside>
    </div>
@endsection
