{{-- Pinned header of the Novo pedido steps: back link, title and 2-segment step bar. --}}
@props([
    'step',
    'label',
    'aside',
    'back',
    'backLabel' => 'Voltar',
])

<header class="flex items-center gap-3 px-4 pt-5 pb-3">
    <a href="{{ $back }}" wire:navigate aria-label="{{ $backLabel }}" class="flex size-[52px] flex-none items-center justify-center rounded-xl text-k-text hover:bg-k-surface">
        <x-k.icon name="chevron-left" :stroke="2" />
    </a>
    <h1 class="text-xl font-semibold">Novo pedido de material</h1>
</header>

<div class="px-6 pt-1">
    <div class="flex justify-between text-[13px]">
        <span class="font-semibold text-k-mint">Passo {{ $step }} de 2 · {{ $label }}</span>
        <span class="text-k-text-3">{{ $aside }}</span>
    </div>
    <div class="mt-2.5 grid grid-cols-2 gap-1.5" aria-hidden="true">
        <span class="h-1.5 rounded-[3px] bg-k-mint"></span>
        <span @class(['h-1.5 rounded-[3px]', 'bg-k-mint' => $step >= 2, 'bg-k-track' => $step < 2])></span>
    </div>
</div>
