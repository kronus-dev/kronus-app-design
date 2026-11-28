{{-- Current user's avatar. As a link (default) it opens the profile. --}}
@props([
    'link' => true,
    'size' => 48,
])

@if ($link)
    <a
        href="{{ route('profile') }}"
        wire:navigate
        aria-label="Perfil de {{ $currentUser->name }}"
        {{ $attributes->class('flex flex-none items-center justify-center rounded-full border border-k-border-strong bg-k-surface-2 text-[15px] font-semibold text-k-text hover:bg-k-raised') }}
        style="width: {{ $size }}px; height: {{ $size }}px"
    >{{ $currentUser->initials() }}</a>
@else
    <span
        aria-hidden="true"
        {{ $attributes->class('flex flex-none items-center justify-center rounded-full border border-k-border-strong bg-k-surface-2 font-semibold text-k-text') }}
        style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.39) }}px"
    >{{ $currentUser->initials() }}</span>
@endif
