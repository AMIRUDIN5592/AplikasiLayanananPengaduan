@props(['complaints', 'routeName', 'variant' => 'customer'])
<ul class="report-list">
    @foreach ($complaints as $complaint)
        <li>
            <a class="report-row" href="{{ route($routeName, $complaint->reference) }}">
                <div class="report-row-main">
                    <span class="report-row-title">{{ $complaint->disturbance_type }}</span>
                    <span class="report-row-meta"><x-icon name="pin" :size="16" />{{ $complaint->district->name }}</span>
                    @if ($variant === 'admin')
                        <span class="report-row-meta">{{ $complaint->workflowState()->stage()->label() }} @if ($complaint->assignment) · {{ $complaint->assignment->officer->name }} @endif</span>
                    @endif
                </div>
                <div class="report-row-side">
                    <x-status :status="$complaint->status" />
                    <span class="report-row-date"><x-time :value="$complaint->created_at" /></span>
                </div>
                <x-icon class="report-row-arrow" name="chevron" :size="18" />
            </a>
        </li>
    @endforeach
</ul>
