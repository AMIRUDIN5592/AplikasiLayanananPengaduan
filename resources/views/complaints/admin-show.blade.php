@extends('layouts.app')

@use(App\Modules\Complaints\Domain\ComplaintStage)

@section('title', 'Detail Pengaduan')
@section('content')
    <a class="back-link" href="{{ route('admin.complaints.index') }}"><x-icon name="back" :size="18" />Antrean Pengaduan</a>
    <header class="page-heading page-heading--actions">
        <div>
            <h1>{{ $complaint->disturbance_type }}</h1>
            <p class="reference">Nomor Pengaduan {{ $complaint->reference }}</p>
        </div>
        <x-status :status="$complaint->status" />
    </header>
    <div class="detail-grid">
        <div class="stack">
            <section class="section-panel" aria-labelledby="incoming-details">
                <h2 id="incoming-details">Detail Pengaduan</h2>
                <dl class="details-list">
                    <div><dt>Pelapor</dt><dd>{{ $complaint->customer->name }} <span class="muted">({{ $complaint->customer->username }})</span></dd></div>
                    <div><dt>Kecamatan</dt><dd>{{ $complaint->district->name }}</dd></div>
                    <div>
                <dt>Lokasi</dt>
                <dd>{{ $complaint->location }}<x-device-location :coordinates="$complaint->coordinates()" /></dd>
            </div>
                    <div><dt>Deskripsi</dt><dd class="multiline">{{ $complaint->description }}</dd></div>
                </dl>
            </section>
            @if ($report = $complaint->assignment?->report)
                <section class="section-panel" aria-labelledby="admin-result">
                    <header class="section-heading">
                        <h2 id="admin-result">Hasil Penanganan</h2>
                        <p class="muted">Versi {{ $report->version }} · <x-time :value="$report->updated_at" :with-time="true" /></p>
                    </header>
                    <dl class="details-list">
                        <div><dt>Tindakan</dt><dd class="multiline">{{ $report->action_taken }}</dd></div>
                        <div><dt>Hasil</dt><dd class="multiline">{{ $report->result }}</dd></div>
                    </dl>
                </section>
            @endif
        </div>
        <section class="section-panel next-action" aria-labelledby="next-action">
            <h2 id="next-action">{{ $stage->label() }}</h2>
            @if ($complaint->assignment)
                <dl class="details-list">
                    <div><dt>Petugas Lapangan</dt><dd>{{ $complaint->assignment->officer->name }}</dd></div>
                    <div><dt>Ditugaskan</dt><dd><x-time :value="$complaint->assignment->assigned_at" :with-time="true" /></dd></div>
                </dl>
            @endif
            @error('workflow')<div class="message message--notice" role="alert">{{ $message }}</div>@enderror
            @error('version')<div class="message message--notice" role="alert">{{ $message }}</div>@enderror
            @switch($stage)
                @case(ComplaintStage::New)
                    <form action="{{ route('admin.complaints.action', [$complaint->reference, 'verifikasi']) }}" method="POST">
                        @csrf
                        <button class="button button--primary" type="submit">Verifikasi</button>
                    </form>
                    @break
                @case(ComplaintStage::Verified)
                    @if ($officers->isEmpty())
                        <p class="muted">Belum ada akun petugas lapangan aktif.</p>
                    @else
                        <form class="form-flow" action="{{ route('admin.complaints.action', [$complaint->reference, 'tugaskan']) }}" method="POST">
                            @csrf
                            <x-field type="select" name="officer_id" label="Petugas Lapangan" required>
                                <option value="">Pilih petugas</option>
                                @foreach ($officers as $officer)
                                    <option value="{{ $officer->id }}" @selected((string)old('officer_id') === (string)$officer->id)>{{ $officer->name }} ({{ $officer->username }})</option>
                                @endforeach
                            </x-field>
                            <button class="button button--primary" type="submit">Tugaskan Petugas</button>
                        </form>
                    @endif
                    @break
                @case(ComplaintStage::Assigned)
                    @if ($complaint->assignment->officer->is_active)
                        <form action="{{ route('admin.complaints.action', [$complaint->reference, 'mulai']) }}" method="POST">
                            @csrf
                            <button class="button button--primary" type="submit">Mulai Proses</button>
                        </form>
                    @else
                        <p class="muted">Petugas yang ditugaskan sedang tidak aktif. Hubungi pengelola layanan.</p>
                    @endif
                    @break
                @case(ComplaintStage::InProgress)
                    <p class="muted">Menunggu laporan hasil penanganan dari petugas.</p>
                    @break
                @case(ComplaintStage::AwaitingReview)
                    <form class="form-flow" action="{{ route('admin.complaints.action', [$complaint->reference, 'periksa']) }}" method="POST">
                        @csrf
                        <input type="hidden" name="version" value="{{ $report->version }}">
                        <p class="muted">Baca tindakan dan hasil pekerjaan sebelum mencatat pemeriksaan.</p>
                        <button class="button button--primary" type="submit">Catat Pemeriksaan</button>
                    </form>
                    @break
                @case(ComplaintStage::Reviewed)
                    <details class="confirmation">
                        <summary class="button button--primary">Tandai Selesai</summary>
                        <p>Konfirmasi untuk menutup pengaduan ini dan menampilkan status Selesai kepada pelanggan.</p>
                        <form action="{{ route('admin.complaints.action', [$complaint->reference, 'selesaikan']) }}" method="POST">
                            @csrf
                            <button class="button button--secondary" type="submit">Konfirmasi Selesai</button>
                        </form>
                    </details>
                    @break
                @case(ComplaintStage::Completed)
                    <p class="muted">Selesai pada <x-time :value="$complaint->completed_at" :with-time="true" /></p>
                    @break
            @endswitch
        </section>
        <section class="section-panel admin-history" aria-labelledby="internal-history">
            <h2 id="internal-history">Riwayat Pengaduan</h2>
            <x-timeline :events="$complaint->events" :internal="true" />
        </section>
    </div>
@endsection
