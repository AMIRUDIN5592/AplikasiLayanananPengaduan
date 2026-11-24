@props(['name', 'size' => 20])
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>
    @switch($name)
        @case('drop') <path d="M12 2.5c-2.6 3.7-7 7.9-7 12a7 7 0 0 0 14 0c0-4.1-4.4-8.3-7-12Z"/><path d="M8.5 15a3.5 3.5 0 0 0 3.5 3.5"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('chevron') <path d="m9 6 6 6-6 6"/> @break
        @case('back') <path d="m12 19-7-7 7-7M5 12h14"/> @break
        @case('logout') <path d="M10 17l5-5-5-5m5 5H3m10-8h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/> @break
        @case('list') <rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 9h6m-6 5h6"/> @break
        @case('pin') <path d="M19 10c0 4.5-7 10-7 10s-7-5.5-7-10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/> @break
        @case('target') <circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2.5"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/> @break
        @case('edit') <path d="m14 6 4 4m-9 9H5v-4L16 4a2.8 2.8 0 0 1 4 4Z"/> @break
        @case('external') <path d="M13 5h6v6m0-6-9 9m8-1v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/> @break
        @case('user') <circle cx="12" cy="8" r="3.25"/><path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1"/> @break
        @case('history') <path d="M3 12a9 9 0 1 1 2.6 6.4M3 7v5h5m4-5v5l3 2"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('calendar') <rect x="4" y="6" width="16" height="14" rx="2"/><path d="M8 4v4m8-4v4M4 10h16"/> @break
        @case('filter') <path d="M4 7h16M7 12h10m-7 5h4"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('check-circle') <circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/> @break
        @case('wrench') <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.1-3.1a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9l-3.1 3.1Z"/> @break
        @case('send') <path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4 20-7Z"/> @break
        @case('shield') <path d="M12 3 4 7v5c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V7l-8-4Z"/><path d="m9 12 2 2 4-4"/> @break
        @case('inbox') <path d="M4 13V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7"/><path d="M4 13h4.5l1.5 3h4l1.5-3H20v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-5Z"/> @break
        @case('arrow-right') <path d="M5 12h14m-6-6 6 6-6 6"/> @break
        @case('users') <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/> @break
    @endswitch
</svg>
