@props(['events', 'internal' => false])
<ol class="timeline">
    @foreach ($events as $event)
        <li @class(['timeline-item', 'timeline-item--latest' => $loop->last])>
            <span class="timeline-dot" aria-hidden="true"></span>
            <div>
                <p class="timeline-title">{{ $internal ? $event->event_type->label() : $event->to_status->label() }}</p>
                <p class="muted timeline-meta">
                    <x-time :value="$event->occurred_at" :with-time="true" />
                    @if ($internal && $event->actor) <span aria-hidden="true"> · </span>{{ $event->actor->name }} @endif
                    @if ($internal && $event->report_version) <span aria-hidden="true"> · </span>Versi {{ $event->report_version }} @endif
                </p>
            </div>
        </li>
    @endforeach
</ol>
