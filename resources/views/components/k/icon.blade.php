{{-- Stroke icons matching the screen references (Lucide/Heroicons outline style). --}}
@props([
    'name',
    'size' => 22,
    'stroke' => 1.9,
])

@php
$paths = [
    'home' => '<path d="M3 11l9-7 9 7v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z"/>',
    'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    'calendar-check' => '<rect x="3" y="4" width="18" height="17" rx="3"/><path d="M3 9h18M8 2v4M16 2v4"/><path d="M9 15l2 2 4-4"/>',
    'box' => '<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>',
    'chevron-right' => '<path d="M9 6l6 6-6 6"/>',
    'chevron-left' => '<path d="M15 6l-6 6 6 6"/>',
    'chevron-down' => '<path d="M6 9l6 6 6-6"/>',
    'chevron-up' => '<path d="M6 15l6-6 6 6"/>',
    'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0119 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
    'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
    'pencil' => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
    'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    'filter' => '<path d="M4 6h16M7 12h10M10 18h4"/>',
    'sort' => '<path d="M7 4v16M3 16l4 4 4-4M17 20V4M13 8l4-4 4 4"/>',
    'check' => '<path d="M5 12l5 5 9-10"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
    'note' => '<path d="M5 4h14v16H5z"/><path d="M9 9h6M9 13h6M9 17h3"/>',
    'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
];
@endphp

<svg {{ $attributes->merge(['aria-hidden' => 'true']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round">{!! $paths[$name] !!}</svg>
