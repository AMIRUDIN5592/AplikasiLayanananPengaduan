@extends('layouts.base')

@section('body-class', 'auth-body')
@section('body')
    <div class="auth-shell">
        <aside class="auth-showcase" aria-hidden="true">
            <div class="auth-showcase-inner">
                <x-brand />
                <div class="auth-showcase-copy">
                    <span class="auth-pill">Layanan Gangguan Air Terpadu</span>
                    <h2>Laporkan gangguan air lebih cepat dan transparan.</h2>
                    <p>Sampaikan keluhan lengkap dengan titik lokasi dan pantau setiap tahap penanganannya dalam satu dashboard.</p>
                </div>
                <ul class="auth-highlights">
                    <li>
                        <span class="auth-highlight-icon"><x-icon name="pin" :size="18" /></span>
                        <div>
                            <strong>Lokasi Akurat</strong>
                            <span>Ketik alamat manual atau gunakan titik lokasi perangkat.</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-highlight-icon"><x-icon name="clock" :size="18" /></span>
                        <div>
                            <strong>Pantau Status Langsung</strong>
                            <span>Riwayat perkembangan laporan tersusun rapi dan jelas.</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-highlight-icon"><x-icon name="shield" :size="18" /></span>
                        <div>
                            <strong>Penanganan Terkoordinasi</strong>
                            <span>Diteruskan langsung ke petugas lapangan di wilayah Anda.</span>
                        </div>
                    </li>
                </ul>
            </div>
        </aside>
        <div class="auth-stage">
            <header class="auth-header"><x-brand /></header>
            <main id="konten" class="auth-main" tabindex="-1">
                <div class="auth-panel">
                    <x-flash />
                    @yield('content')
                </div>
            </main>
            <footer class="auth-footer">Layanan Pengaduan Gangguan Air · LaporAir</footer>
        </div>
    </div>
@endsection
