<x-layouts.mobile content-class="pb-[130px]">
    <header class="flex items-center justify-between px-6 pt-[max(24px,env(safe-area-inset-top))]">
        <div class="flex items-center gap-3.5">
            <div class="flex size-8 items-center justify-center rounded-[9px] bg-k-mint text-[15px] font-bold text-k-bg">K</div>
            <span class="text-base font-semibold">Kronos</span>
        </div>
        <x-k.avatar />
    </header>

    <section class="px-6 pt-8 pb-2">
        <p class="text-[13px] text-k-text-3">{{ $dateLine }} · {{ $currentUser->role }}</p>
        <h1 class="mt-1.5 text-[28px] font-bold tracking-[-0.02em]">{{ $greeting }}, {{ $currentUser->firstName() }}</h1>
    </section>

    <nav aria-label="Ações" class="flex flex-col gap-[18px] px-6 py-5">
        <a href="{{ route('requests.create') }}" wire:navigate class="flex items-center gap-[22px] rounded-[20px] border border-k-border bg-k-surface px-6 py-7 hover:border-k-border-input">
            <span class="flex size-16 flex-none items-center justify-center rounded-2xl bg-k-mint text-k-bg">
                <x-k.icon name="box" :size="28" :stroke="1.8" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[19px] font-semibold">Encomendar material</span>
                <span class="mt-1 block text-sm text-k-text-3">Requisitar material para a obra</span>
            </span>
            <x-k.icon name="chevron-right" class="flex-none text-k-text-3" :stroke="2" />
        </a>

        <a href="{{ route('attendance') }}" wire:navigate class="flex items-center gap-[22px] rounded-[20px] border border-k-border bg-k-surface px-6 py-7 hover:border-k-border-input">
            <span class="flex size-16 flex-none items-center justify-center rounded-2xl bg-k-sand text-k-bg">
                <x-k.icon name="calendar-check" :size="28" :stroke="1.8" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[19px] font-semibold">Assiduidade</span>
                <span class="mt-1 block text-sm text-k-text-3">Registar presenças da equipa</span>
            </span>
            <x-k.icon name="chevron-right" class="flex-none text-k-text-3" :stroke="2" />
        </a>
    </nav>

    <section class="px-6 pt-[18px]">
        <div class="mb-3 flex items-baseline justify-between">
            <h2 class="text-base font-semibold">Últimos pedidos</h2>
            <a href="{{ route('orders.index') }}" wire:navigate class="text-sm font-medium text-k-mint hover:text-[#E4F5EB]">Ver todos</a>
        </div>

        @if ($latestRequests->isEmpty())
            <p class="rounded-2xl border border-k-border bg-k-surface px-5 py-[18px] text-[15px] text-k-text-3">Ainda não fez nenhum pedido.</p>
        @else
            <div class="flex flex-col overflow-hidden rounded-2xl border border-k-border bg-k-surface">
                @foreach ($latestRequests as $request)
                    @php $first = $request->items->first(); @endphp
                    <a
                        href="{{ route('orders.show', $request) }}"
                        wire:navigate
                        wire:key="latest-{{ $request->id }}"
                        @class(['flex items-center gap-3 px-5 py-[18px] hover:bg-k-surface-2', 'border-b border-k-border' => ! $loop->last])
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[15px] font-medium">
                                {{ $first?->description }}@if ($first) · {{ $first->quantityLabel() }}@endif
                            </span>
                            <span class="mt-0.5 block truncate text-[13px] text-k-text-3">
                                {{ $request->site_name }} · {{ \App\Support\Format::shortDate($request->requested_at) }}
                            </span>
                        </span>
                        <x-k.status-badge :status="$request->status" />
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <x-slot:overlay>
        <x-k.bottom-nav active="inicio" />
    </x-slot:overlay>
</x-layouts.mobile>
