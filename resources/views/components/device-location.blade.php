@props(['coordinates'])

@if ($coordinates)
    <div class="device-location">
        <span class="device-location-icon"><x-icon name="pin" :size="20" /></span>
        <div>
            <strong>Titik lokasi perangkat</strong>
            <span class="coordinate-text">{{ $coordinates->label() }}</span>
        </div>
        <a class="button button--secondary" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($coordinates->label()) }}"
            target="_blank" rel="noopener noreferrer">
            Buka di Peta <x-icon name="external" :size="16" />
        </a>
    </div>
@endif
