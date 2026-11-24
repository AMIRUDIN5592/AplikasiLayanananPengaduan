@extends('layouts.app')

@section('title', 'Detail Pengaduan')
@section('content')
    <a class="back-link" href="{{ route('customer.complaints.index') }}"><x-icon name="back" :size="18" />Pengaduan Saya</a>
    <header class="page-heading page-heading--actions">
        <div>
            <h1>{{ $complaint->disturbance_type }}</h1>
            <p class="reference">Nomor Pengaduan {{ $complaint->reference }}</p>
        </div>
        <x-status :status="$complaint->status" />
    </header>
    <div class="detail-grid">
        <section class="section-panel" aria-labelledby="complaint-detail">
            <h2 id="complaint-detail">Detail Pengaduan</h2>
            <dl class="details-list">
                <div><dt>Kecamatan</dt><dd>{{ $complaint->district->name }}</dd></div>
                <div>
                    <dt>Lokasi</dt>
                    <dd>{{ $complaint->location }}<x-device-location :coordinates="$complaint->coordinates()" /></dd>
                </div>
                <div><dt>Deskripsi</dt><dd class="multiline">{{ $complaint->description }}</dd></div>
            </dl>
        </section>
        <section class="section-panel" aria-labelledby="status-history">
            <h2 id="status-history">Riwayat Status</h2>
            <x-timeline :events="$complaint->events" />
        </section>
    </div>
@endsection
