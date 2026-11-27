{{--
    Floating bottom bar: white pill, icon-only tabs; the active tab shows
    icon + label on a graphite pill. The active tab is only a bit wider (1.4
    shares vs 1) so the other tabs stay easy to hit with gloves, and never
    narrower than the longest label, so its size does not depend on the label.
    Includes the fade behind it.
--}}
@props(['active'])

@php
$tabs = [
    'inicio' => ['label' => 'Início', 'icon' => 'home', 'route' => 'home'],
    'pedidos' => ['label' => 'Pedidos', 'icon' => 'list', 'route' => 'orders.index'],
    'assiduidade' => ['label' => 'Assiduidade', 'icon' => 'calendar-check', 'route' => 'attendance'],
];
$longestLabel = collect($tabs)->pluck('label')->sortByDesc(fn ($label) => mb_strlen($label))->first();
@endphp

<div aria-hidden="true" class="k-bottom-fade pointer-events-none absolute inset-x-0 bottom-0 z-30 h-[170px]"></div>

<nav
    aria-label="Navegação principal"
    class="absolute inset-x-6 bottom-[max(24px,env(safe-area-inset-bottom))] z-40 flex gap-1.5 rounded-full bg-white p-1.5 shadow-[0_12px_32px_rgba(0,0,0,.55)]"
>
    @foreach ($tabs as $key => $tab)
        @if ($key === $active)
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                aria-current="page"
                class="flex h-14 min-w-max flex-[1.4_1_0%] items-center justify-center gap-2 rounded-full bg-k-nav-active px-2.5 text-[14px] font-bold text-white"
            >
                <x-k.icon :name="$tab['icon']" :size="20" class="flex-none" />
                {{-- Sized by the longest label (hidden copy) so the tab is the same width on every screen. --}}
                <span class="grid">
                    <span class="invisible col-start-1 row-start-1" aria-hidden="true">{{ $longestLabel }}</span>
                    <span class="col-start-1 row-start-1 text-center">{{ $tab['label'] }}</span>
                </span>
            </a>
        @else
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                aria-label="{{ $tab['label'] }}"
                class="flex h-14 min-w-[72px] flex-[1_1_0%] items-center justify-center rounded-full text-k-nav-icon hover:bg-black/5"
            >
                <x-k.icon :name="$tab['icon']" :size="24" />
            </a>
        @endif
    @endforeach
</nav>
