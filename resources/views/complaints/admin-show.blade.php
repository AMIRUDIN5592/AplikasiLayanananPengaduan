@extends('layouts.app')

@use(App\Modules\Complaints\Domain\ComplaintStage)

@section('title', 'Detail Pengaduan')
@section('content')
    <a class="back-link" href="{{ route('admin.complaints.index') }}"><x-icon name="back" :size="18" />Antrean Pengaduan</a>
    <header class="page-hero page-hero--compact">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Detail Pengaduan</span>
            <h1>{{ $complaint->disturbance_type }}</h1>
            <p class="reference">Nomor Pengaduan {{ $complaint->reference }}</p>
        </div>
        <div class="page-hero-actions">
            <x-status :status="$complaint->status" />
        </div>
    </header>
    @php
        $stageRank = match ($stage) {
            ComplaintStage::New => 1,
            ComplaintStage::Verified => 2,
            ComplaintStage::Assigned => 3,
            ComplaintStage::InProgress => 4,
            ComplaintStage::AwaitingReview => 5,
            ComplaintStage::Reviewed => 6,
            ComplaintStage::Completed => 7,
        };
        $workflowSteps = [
            [1, 'Verifikasi', 'Periksa laporan masuk'],
            [2, 'Penugasan', 'Tentukan petugas lapangan'],
            [3, 'Status Diproses', 'Mulai penanganan'],
            [5, 'Periksa Hasil', 'Review laporan petugas'],
            [6, 'Status Selesai', 'Tutup pengaduan'],
        ];
    @endphp
    <ol class="workflow-stepper" aria-label="Tahapan penanganan pengaduan">
        @foreach ($workflowSteps as [$stepRank, $stepTitle, $stepDesc])
            @php
                $isDone = $stageRank > $stepRank || ($stageRank === 7);
                $isCurrent = !$isDone && ($stageRank === $stepRank || ($stepRank === 3 && $stageRank === 4));
            @endphp
            <li @class(['workflow-step', 'is-done' => $isDone, 'is-current' => $isCurrent])>
                <span class="workflow-step-dot" aria-hidden="true">
                    @if ($isDone)
                        <x-icon name="check" :size="14" />
                    @else
                        {{ $loop->iteration }}
                    @endif
                </span>
                <div class="workflow-step-body">
                    <strong>{{ $stepTitle }}</strong>
                    <span class="workflow-step-desc">{{ $stepDesc }}</span>
                </div>
            </li>
        @endforeach
    </ol>
    <div class="detail-grid">
        <div class="stack">
            <section class="section-panel" aria-labelledby="incoming-details">
                <h2 id="incoming-details">Detail Pengaduan</h2>
                <dl class="detail-meta-grid">
                    <div class="detail-meta-tile">
                        <dt>Pelapor</dt>
                        <dd>{{ $complaint->customer->name }} <span class="muted">({{ '@' . $complaint->customer->username }})</span></dd>
                    </div>
                    <div class="detail-meta-tile">
                        <dt>Kecamatan</dt>
                        <dd>
                            <a class="district-link" href="{{ route('admin.districts.edit', $complaint->district_id) }}" title="Kelola master kecamatan">
                                <x-icon name="pin" :size="15" />
                                <span>{{ $complaint->district->name }}</span>
                            </a>
                        </dd>
                    </div>
                    <div class="detail-meta-tile">
                        <dt>Tanggal Masuk</dt>
                        <dd><x-time :value="$complaint->created_at" :with-time="true" /></dd>
                    </div>
                    <div class="detail-meta-tile">
                        <dt>Lokasi</dt>
                        <dd>{{ $complaint->location }}</dd>
                    </div>
                </dl>
                <x-device-location :coordinates="$complaint->coordinates()" />
                <div class="detail-description-box">
                    <span class="detail-box-label">Deskripsi Gangguan</span>
                    <p class="multiline">{{ $complaint->description }}</p>
                </div>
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
                    <form class="form-flow" action="{{ route('admin.complaints.action', [$complaint->reference, 'verifikasi']) }}" method="POST">
                        @csrf
                        <p class="muted">Periksa detail pengaduan lalu verifikasi agar dapat ditugaskan ke petugas lapangan.</p>
                        <button class="button button--primary button--full" type="submit">Verifikasi Laporan</button>
                    </form>
                    @break
                @case(ComplaintStage::Verified)
                    @if ($officers->isEmpty())
                        <p class="muted">Belum ada akun petugas lapangan aktif untuk wilayah <strong>{{ $complaint->district->name }}</strong>.</p>
                        <p style="margin-top: 12px;">
                            <a class="button button--secondary button--full" href="{{ route('admin.officers.index', ['district' => $complaint->district_id]) }}">Tambah / Kelola Petugas</a>
                        </p>
                    @else
                        <form class="form-flow" action="{{ route('admin.complaints.action', [$complaint->reference, 'tugaskan']) }}" method="POST">
                            @csrf
                            @php
                                $officerOptions = $officers->map(fn ($officer) => [
                                    'value' => (string) $officer->id,
                                    'label' => $officer->name,
                                    'sub' => '@' . $officer->username . ' · ' . $complaint->district->name,
                                ])->values()->all();
                            @endphp
                            <p class="muted">Menampilkan petugas lapangan aktif khusus wilayah <strong>{{ $complaint->district->name }}</strong>.</p>
                            <div class="field">
                                <label for="officer_id">Petugas Lapangan</label>
                                <x-select2
                                    id="officer_id"
                                    name="officer_id"
                                    :options="$officerOptions"
                                    :value="old('officer_id', '')"
                                    placeholder="Pilih petugas lapangan"
                                    search-placeholder="Cari nama atau username petugas…"
                                    :invalid="$errors->has('officer_id')"
                                />
                                @error('officer_id')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <button class="button button--primary button--full" type="submit">Simpan Penugasan</button>
                        </form>
                    @endif
                    @break
                @case(ComplaintStage::Assigned)
                    @if ($complaint->assignment->officer->is_active)
                        <form class="form-flow" action="{{ route('admin.complaints.action', [$complaint->reference, 'mulai']) }}" method="POST">
                            @csrf
                            <p class="muted">Tugas telah didelegasikan. Petugas lapangan dapat langsung memulai penanganan, atau Anda dapat mengubah statusnya menjadi <strong>Diproses</strong> di sini.</p>
                            <button class="button button--primary button--full" type="submit">Ubah Status ke Diproses</button>
                        </form>
                    @else
                        <p class="muted">Petugas yang ditugaskan sedang tidak aktif. Hubungi pengelola layanan.</p>
                    @endif
                    @break
                @case(ComplaintStage::InProgress)
                    <p class="muted">Status saat ini <strong>Diproses</strong>. Menunggu laporan tindakan dan hasil penanganan dari petugas lapangan.</p>
                    @break
                @case(ComplaintStage::AwaitingReview)
                    <form class="form-flow" action="{{ route('admin.complaints.action', [$complaint->reference, 'periksa']) }}" method="POST">
                        @csrf
                        <input type="hidden" name="version" value="{{ $report->version }}">
                        <p class="muted">Baca tindakan dan hasil pekerjaan petugas sebelum mencatat pemeriksaan.</p>
                        <button class="button button--primary button--full" type="submit">Catat Pemeriksaan</button>
                    </form>
                    @break
                @case(ComplaintStage::Reviewed)
                    <details class="confirmation" open>
                        <summary class="button button--primary button--full">Ubah Status ke Selesai</summary>
                        <p>Konfirmasi untuk menutup pengaduan ini dan menampilkan status <strong>Selesai</strong> kepada pelanggan.</p>
                        <form action="{{ route('admin.complaints.action', [$complaint->reference, 'selesaikan']) }}" method="POST">
                            @csrf
                            <button class="button button--secondary button--full" type="submit">Konfirmasi Selesai</button>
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
