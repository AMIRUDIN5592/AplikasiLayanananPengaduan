@props(['title', 'description' => null, 'icon' => 'inbox'])
<div class="empty-state">
    <span class="empty-icon" aria-hidden="true"><x-icon :name="$icon" :size="26" /></span>
    <h2>{{ $title }}</h2>
    @if ($description)<p>{{ $description }}</p>@endif
    @if ($slot->isNotEmpty())
        <div class="empty-actions">{{ $slot }}</div>
    @endif
</div>
