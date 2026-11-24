@extends('layouts.app')

@use(App\Modules\Complaints\Domain\ComplaintStage)
@use(App\Modules\Complaints\Domain\ComplaintStatus)

@section('title', 'Detail Tugas')
@section('content')
    @php
        $report = $complaint->assignment->report;
        $stage = $complaint->workflowState()->stage();
        $canEdit = in_array($stage, [ComplaintStage::InProgress, ComplaintStage::AwaitingReview], true);
    @endphp
    <a class="back-link" href="{{ route('officer.tasks.index', $complaint->status === ComplaintStatus::Completed ? ['tab' => 'riwayat'] : []) }}"><x-icon name="back" :size="18" />Tugas Saya</a>
    <header class="page-heading page-heading--actions">
        <div>
            <h1>{{ $complaint->location }}</h1>
            <p class="heading-location"><x-icon name="pin" :size="18" />{{ $complaint->district->name }}</p>
        </div>
        <div class="heading-actions">
            <x-status :status="$complaint->status" />
            @if ($canEdit)
                <a href="#handling-result" class="button button--primary">{{ $report ? 'Perbarui Hasil' : 'Isi Hasil Penanganan' }}</a>
            @endif
        </div>
    </header>
    <div class="detail-grid">
        <section class="section-panel" aria-labelledby="task-details">
            <h2 id="task-details">Detail Gangguan</h2>
            <x-device-location :coordinates="$complaint->coordinates()" />
            <dl class="details-list">
                <div><dt>Jenis gangguan</dt><dd>{{ $complaint->disturbance_type }}</dd></div>
                <div><dt>Deskripsi</dt><dd class="multiline">{{ $complaint->description }}</dd></div>
                <div><dt>Ditugaskan</dt><dd><x-time :value="$complaint->assignment->assigned_at" :with-time="true" /></dd></div>
            </dl>
        </section>
        <div>
            @if ($complaint->status === ComplaintStatus::Waiting)
                <div class="message message--notice" role="status">Form hasil tersedia setelah admin mengubah status menjadi Diproses.</div>
            @elseif ($canEdit)
                <section class="section-panel" aria-labelledby="handling-result">
                    <header class="section-heading">
                        <h2 id="handling-result" tabindex="-1">{{ $report ? 'Perbarui Hasil' : 'Isi Hasil Penanganan' }}</h2>
                        @if ($report)<p class="muted">Versi {{ $report->version }} menunggu pemeriksaan admin.</p>@endif
                    </header>
                    <livewire:handling-result-form :reference="$complaint->reference" />
                </section>
            @elseif ($report)
                <section class="section-panel" aria-labelledby="handling-result">
                    <header class="section-heading">
                        <h2 id="handling-result">Hasil Penanganan</h2>
                        <p class="muted">Diperiksa pada <x-time :value="$report->reviewed_at" :with-time="true" /></p>
                    </header>
                    <dl class="details-list">
                        <div><dt>Tindakan</dt><dd class="multiline">{{ $report->action_taken }}</dd></div>
                        <div><dt>Hasil</dt><dd class="multiline">{{ $report->result }}</dd></div>
                    </dl>
                </section>
            @endif
        </div>
    </div>
@endsection
