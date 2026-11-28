{{--
    The one card used for every order: reference + date, status badge, first
    material (+ N materiais), site, and the 4-step progress bar.
--}}
@props(['request'])

@php
    use App\Support\Format;

    $first = $request->items->first();
    $extra = $request->items->count() - 1;
@endphp

<a
    href="{{ route('orders.show', $request) }}"
    wire:navigate
    data-status="{{ $request->status->value }}"
    {{ $attributes->class('block rounded-[22px] border border-k-border bg-k-surface px-5 py-[22px] text-k-text hover:border-k-border-input') }}
>
    <div class="flex items-center justify-between gap-3">
        <span class="text-xs text-k-text-3">{{ $request->reference }} · {{ Format::shortDate($request->requested_at) }}</span>
        <x-k.status-badge :status="$request->status" />
    </div>

    <p class="mt-3 text-[19px] leading-[1.3] font-semibold break-words">
        {{ $first?->description ?? 'Sem materiais' }}@if ($extra > 0)<span class="font-medium text-k-text-3"> + {{ Format::materials($extra) }}</span>@endif
    </p>

    <p class="mt-1.5 flex items-center gap-2 text-[13px] text-k-text-3">
        <x-k.icon name="pin" :size="16" :stroke="1.8" class="flex-none" />
        <span class="truncate">{{ $request->site_name }}</span>
    </p>

    <x-k.status-progress :status="$request->status" class="mt-[18px]" />
</a>
