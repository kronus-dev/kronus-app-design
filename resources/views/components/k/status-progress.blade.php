{{-- 4-step progress bar (Pedido → Entregue), coloured up to the current status in its colour. --}}
@props(['status'])

@php
    $step = $status->step();
    $colour = $status->badgeForeground();
@endphp

<ol aria-label="Estado do pedido: {{ $status->label() }}" {{ $attributes->class('grid grid-cols-4 gap-1.5') }}>
    @foreach (\App\Enums\MaterialRequestStatus::workflow() as $item)
        @php $done = $item->step() <= $step; @endphp
        <li class="flex min-w-0 flex-col gap-1.5">
            <span class="h-1.5 rounded-[3px]" style="background: {{ $done ? $colour : '#2A2F38' }}"></span>
            <span @class(['truncate text-xs', 'font-semibold text-k-text' => $done, 'font-medium text-k-text-3' => ! $done])>{{ $item->shortLabel() }}</span>
        </li>
    @endforeach
</ol>
