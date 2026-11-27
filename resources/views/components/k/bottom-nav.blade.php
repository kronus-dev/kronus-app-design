{{--
    Floating bottom bar: white pill, icon-only tabs; the active tab expands to
    icon + label on a graphite pill. Includes the fade behind it.
--}}
@props(['active'])

@php
$tabs = [
    'inicio' => ['label' => 'Início', 'icon' => 'home', 'route' => 'home'],
    'pedidos' => ['label' => 'Pedidos', 'icon' => 'list', 'route' => 'orders.index'],
    'assiduidade' => ['label' => 'Assiduidade', 'icon' => 'calendar-check', 'route' => 'attendance'],
];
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
                class="flex h-14 min-w-0 flex-1 items-center justify-center gap-2.5 rounded-full bg-k-nav-active text-[15px] font-bold text-white"
            >
                <x-k.icon :name="$tab['icon']" />
                {{ $tab['label'] }}
            </a>
        @else
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                aria-label="{{ $tab['label'] }}"
                class="flex h-14 w-[72px] flex-none items-center justify-center rounded-full text-k-nav-icon hover:bg-black/5"
            >
                <x-k.icon :name="$tab['icon']" :size="24" />
            </a>
        @endif
    @endforeach
</nav>
