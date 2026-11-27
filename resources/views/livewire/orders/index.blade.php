<x-layouts.mobile content-class="px-6 pt-6 pb-[200px]">
    <x-slot:header class="pb-4">
        <header class="flex items-center justify-between px-6 pt-6 pb-1">
            <h1 class="text-2xl font-bold tracking-[-0.02em]">Pedidos</h1>
            <x-k.avatar />
        </header>

        <div class="flex gap-3 px-6 pt-4">
            <label class="flex h-14 min-w-0 flex-1 items-center gap-3 rounded-[14px] border border-k-border-input bg-k-surface px-[18px] focus-within:outline-2 focus-within:outline-k-mint">
                <x-k.icon name="search" :size="20" :stroke="2" class="flex-none text-k-text-3" />
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    aria-label="Pesquisar pedidos"
                    placeholder="Pesquisar material, obra ou nº"
                    class="min-w-0 flex-1 border-0 bg-transparent text-base text-k-text placeholder:text-k-text-3 focus:outline-none"
                />
            </label>
        </div>

        <div class="flex items-center justify-between gap-3 px-6 pt-3">
            <span class="text-sm text-k-text-3"><strong class="text-k-text">{{ $total }}</strong> {{ $total === 1 ? 'pedido' : 'pedidos' }}</span>
        </div>
    </x-slot:header>

    @if ($total === 0)
        <div class="mt-6 rounded-[22px] border border-dashed border-k-border-input px-6 py-10 text-center">
            <p class="text-[17px] font-semibold">Nenhum pedido encontrado</p>
            <p class="mt-1.5 text-sm text-k-text-3">
                {{ trim($search) !== '' ? 'Tente outra pesquisa.' : 'Os pedidos que enviar aparecem aqui.' }}
            </p>
        </div>
    @else
        <div class="flex flex-col gap-10">
            @foreach ($groups as $label => $orders)
                <section wire:key="group-{{ $label }}" class="flex flex-col gap-5">
                    <h2 class="mt-1 text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">{{ $label }}</h2>
                    @foreach ($orders as $order)
                        <x-k.order-card :request="$order" wire:key="order-{{ $order->id }}" />
                    @endforeach
                </section>
            @endforeach
        </div>
    @endif

    <x-slot:overlay>
        <a
            href="{{ route('requests.create') }}"
            wire:navigate
            aria-label="Novo pedido"
            class="absolute right-6 bottom-[calc(max(24px,env(safe-area-inset-bottom))+92px)] z-40 flex size-[68px] items-center justify-center rounded-full bg-white text-k-bg shadow-[0_10px_28px_rgba(0,0,0,.5)] hover:bg-[#F1F2F4]"
        >
            <x-k.icon name="plus" :size="30" :stroke="2.4" />
        </a>
        <x-k.bottom-nav active="pedidos" />
    </x-slot:overlay>
</x-layouts.mobile>
