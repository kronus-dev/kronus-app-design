{{--
    Status pill. Uses flux:badge with the status colours from the enum
    (greys, yellow, orange, greens only).
--}}
@props(['status'])

<flux:badge
    {{ $attributes->class('!flex-none !rounded-full !border-0 !px-3 !py-1.5 !text-xs !font-semibold whitespace-nowrap') }}
    style="background: {{ $status->badgeBackground() }}; color: {{ $status->badgeForeground() }}"
>{{ $status->label() }}</flux:badge>
