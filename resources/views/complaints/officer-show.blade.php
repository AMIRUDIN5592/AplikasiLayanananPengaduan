@extends('layouts.app')

@use(App\Modules\Complaints\Domain\ComplaintStage)
@use(App\Modules\Complaints\Domain\ComplaintStatus)

@section('title', 'Detail Tugas')
@section('content')
    @php
        $report = $complaint->assignment->report;
        $stage = $complaint->workflowState()->stage();
        $canEdit = in_array($stage, [ComplaintStage::InProgress, ComplaintStage::AwaitingReview], true);
        $canComplete = in_array($stage, [ComplaintStage::AwaitingReview, ComplaintStage::Reviewed], true);

        $stepRank = match ($stage) {
            ComplaintStage::Assigned => 1,
            ComplaintStage::InProgress => 2,
            ComplaintStage::AwaitingReview, ComplaintStage::Reviewed => 3,
            ComplaintStage::Completed => 4,
            default => 1,
        };
        $officerSteps = [
            [1, 'Mulai Penanganan', 'Ubah status ke Diproses'],
            [2, 'Isi Hasil Penanganan', 'Catat tindakan & hasil lapangan'],
            [3, 'Selesaikan Tugas', 'Tandai pengaduan Selesai'],
        ];
    @endphp

    <a class="back-link" href="{{ route('officer.tasks.index', $complaint->status === ComplaintStatus::Completed ? ['tab' => 'riwayat'] : []) }}">
        <x-icon name="back" :size="18" />{{ $complaint->status === ComplaintStatus::Completed ? 'Riwayat Tugas' : 'Tugas Saya' }}
    </a>

    <header class="page-hero page-hero--compact">
        <div class="page-hero-copy">
            <span class="hero-eyebrow">Detail Tugas Lapangan</span>
            <h1>{{ $complaint->location }}</h1>
            <p class="heading-location"><x-icon name="pin" :size="17" />{{ $complaint->district->name }}</p>
        </div>
        <div class="page-hero-actions">
            <x-status :status="$complaint->status" />
            @if ($canEdit)
                <a href="#handling-result" class="button button--primary">{{ $report ? 'Perbarui Hasil' : 'Isi Hasil Penanganan' }}</a>
            @endif
        </div>
    </header>

    <ol class="workflow-stepper" aria-label="Tahapan penanganan tugas">
        @foreach ($officerSteps as [$rank, $title, $desc])
            @php
                $isDone = $stepRank > $rank;
                $isCurrent = $stepRank === $rank;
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
                    <strong>{{ $title }}</strong>
                    <span class="workflow-step-desc">{{ $desc }}</span>
                </div>
            </li>
        @endforeach
    </ol>

    <div class="detail-grid">
        <section class="section-panel" aria-labelledby="task-details">
            <h2 id="task-details">Detail Gangguan</h2>
            <dl class="detail-meta-grid">
                <div class="detail-meta-tile">
                    <dt>Jenis Gangguan</dt>
                    <dd>{{ $complaint->disturbance_type }}</dd>
                </div>
                <div class="detail-meta-tile">
                    <dt>Kecamatan</dt>
                    <dd>{{ $complaint->district->name }}</dd>
                </div>
                <div class="detail-meta-tile">
                    <dt>Ditugaskan</dt>
                    <dd><x-time :value="$complaint->assignment->assigned_at" :with-time="true" /></dd>
                </div>
                <div class="detail-meta-tile">
                    <dt>Nomor Pengaduan</dt>
                    <dd class="mono-value">{{ $complaint->reference }}</dd>
                </div>
            </dl>
            <x-device-location :coordinates="$complaint->coordinates()" />
            <div class="detail-description-box">
                <span class="detail-box-label">Deskripsi Gangguan</span>
                <p class="multiline">{{ $complaint->description }}</p>
            </div>
        </section>

        <div class="stack">
            @error('workflow')<div class="message message--notice" role="alert">{{ $message }}</div>@enderror

            @if ($stage === ComplaintStage::Assigned)
                <section class="section-panel next-action" aria-labelledby="start-task">
                    <h2 id="start-task">Mulai Penanganan</h2>
                    <p class="muted" style="margin-bottom: 16px; line-height: 1.55;">
                        Tugas ini sudah didelegasikan kepada Anda. Mulai penanganan untuk mengubah status menjadi <strong>Diproses</strong> dan membuka formulir laporan hasil.
                    </p>
                    <form action="{{ route('officer.tasks.action', [$complaint->reference, 'mulai']) }}" method="POST">
                        @csrf
                        <button class="button button--primary button--full" type="submit">Mulai Penanganan</button>
                    </form>
                </section>
            @elseif ($canEdit)
                <section class="section-panel" aria-labelledby="handling-result">
                    <header class="section-heading">
                        <h2 id="handling-result" tabindex="-1">{{ $report ? 'Perbarui Hasil' : 'Isi Hasil Penanganan' }}</h2>
                        @if ($report)<p class="muted">Versi {{ $report->version }} tersimpan · Anda dapat memperbarui laporan atau langsung menandai tugas selesai.</p>@endif
                    </header>
                    <livewire:handling-result-form :reference="$complaint->reference" />
                </section>
            @elseif ($report)
                <section class="section-panel" aria-labelledby="handling-result">
                    <header class="section-heading">
                        <h2 id="handling-result">Hasil Penanganan</h2>
                        @if ($report->reviewed_at)
                            <p class="muted">Diperiksa pada <x-time :value="$report->reviewed_at" :with-time="true" /></p>
                        @elseif ($complaint->completed_at)
                            <p class="muted">Selesai pada <x-time :value="$complaint->completed_at" :with-time="true" /></p>
                        @endif
                    </header>
                    <dl class="details-list">
                        <div><dt>Tindakan</dt><dd class="multiline">{{ $report->action_taken }}</dd></div>
                        <div><dt>Hasil</dt><dd class="multiline">{{ $report->result }}</dd></div>
                    </dl>
                </section>
            @endif

            @if ($canComplete)
                <section class="section-panel next-action" aria-labelledby="complete-task">
                    <h2 id="complete-task">Selesaikan Tugas</h2>
                    <details class="confirmation" open>
                        <summary class="button button--primary button--full">Tandai Selesai</summary>
                        <p>Konfirmasi jika penanganan di lapangan sudah tuntas untuk mengubah status pengaduan menjadi <strong>Selesai</strong>.</p>
                        <form action="{{ route('officer.tasks.action', [$complaint->reference, 'selesaikan']) }}" method="POST">
                            @csrf
                            <button class="button button--secondary button--full" type="submit">Konfirmasi Selesai</button>
                        </form>
                    </details>
                </section>
            @endif
        </div>
    </div>
@endsection
