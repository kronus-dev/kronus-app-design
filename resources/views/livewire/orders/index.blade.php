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

            <flux:button
                type="button"
                wire:click="openFilters"
                aria-label="{{ $activeFilterCount ? 'Filtrar, '.$activeFilterCount.' '.($activeFilterCount === 1 ? 'filtro ativo' : 'filtros ativos') : 'Filtrar' }}"
                @class([
                    'k-icon-btn !relative !size-14 !rounded-[14px] !overflow-visible',
                    '!border-k-mint !bg-k-mint-soft !text-k-mint' => $activeFilterCount,
                    '!bg-k-surface' => ! $activeFilterCount,
                ])
            >
                <x-k.icon name="filter" :stroke="2" />
                @if ($activeFilterCount)
                    <span class="absolute -top-1.5 -right-1.5 flex h-[22px] min-w-[22px] items-center justify-center rounded-full bg-k-mint px-1 text-xs font-bold text-k-bg">{{ $activeFilterCount }}</span>
                @endif
            </flux:button>
        </div>

        @if ($activeFilterCount)
            <div class="no-scrollbar flex gap-2.5 overflow-x-auto px-6 pt-3.5">
                @foreach ($statuses as $value)
                    @php $chip = \App\Enums\MaterialRequestStatus::from($value); @endphp
                    <button
                        type="button"
                        wire:click="removeStatus('{{ $value }}')"
                        wire:key="chip-{{ $value }}"
                        aria-label="Remover filtro {{ $chip->label() }}"
                        class="flex h-11 flex-none items-center gap-2 rounded-full px-3.5 text-sm font-semibold whitespace-nowrap"
                        style="background: {{ $chip->badgeBackground() }}; color: {{ $chip->badgeForeground() }}"
                    >{{ $chip->label() }}<x-k.icon name="x" :size="14" :stroke="2.4" /></button>
                @endforeach
                @if ($period !== 'tudo')
                    <button
                        type="button"
                        wire:click="clearPeriod"
                        aria-label="Remover filtro {{ \App\Livewire\Orders\Index::PERIODS[$period] }}"
                        class="flex h-11 flex-none items-center gap-2 rounded-full bg-k-track px-3.5 text-sm font-semibold whitespace-nowrap text-k-text"
                    >{{ \App\Livewire\Orders\Index::PERIODS[$period] }}<x-k.icon name="x" :size="14" :stroke="2.4" /></button>
                @endif
            </div>
        @endif

        <div class="flex items-center justify-between gap-3 px-6 pt-3">
            <span data-k-count class="text-sm text-k-text-3"><strong class="text-k-text">{{ $total }}</strong> {{ $total === 1 ? 'pedido' : 'pedidos' }}</span>

            <flux:dropdown position="bottom" align="end" offset="8" data-k-sort>
                <flux:button type="button" aria-label="Ordenar por: {{ \App\Livewire\Orders\Index::SORTS[$sort] }}" class="k-sort-btn">
                    <x-k.icon name="sort" :size="18" :stroke="2" class="text-k-mint" />
                    {{-- Every label sits in the same grid cell (hidden ones set the width), so the button keeps one width whatever is selected. --}}
                    <span class="grid text-left">
                        @foreach (\App\Livewire\Orders\Index::SORTS as $label)
                            <span class="invisible col-start-1 row-start-1 font-semibold" aria-hidden="true">{{ $label }}</span>
                        @endforeach
                        <span class="col-start-1 row-start-1">{{ \App\Livewire\Orders\Index::SORTS[$sort] }}</span>
                    </span>
                    <x-k.icon name="chevron-down" :size="18" :stroke="2" class="k-sort-chevron text-k-text-3" />
                </flux:button>

                <flux:menu class="k-menu" aria-label="Ordenar por">
                    @foreach (\App\Livewire\Orders\Index::SORTS as $key => $label)
                        <flux:menu.item
                            wire:click="setSort('{{ $key }}')"
                            wire:key="sort-{{ $key }}"
                            @class(['k-selected' => $sort === $key])
                            aria-current="{{ $sort === $key ? 'true' : 'false' }}"
                        >
                            <span class="flex-1">{{ $label }}</span>
                            @if ($sort === $key)
                                <x-k.icon name="check" :size="20" :stroke="2.6" />
                            @endif
                        </flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>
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
        {{-- Dims the list (not the pinned top bar) while the Ordenar menu is open. --}}
        <div aria-hidden="true" class="k-list-scrim absolute inset-0 z-[45] bg-[rgba(5,6,8,.55)]"></div>

        <a
            href="{{ route('requests.create') }}"
            wire:navigate
            aria-label="Novo pedido"
            class="absolute right-6 bottom-[calc(max(24px,env(safe-area-inset-bottom))+92px)] z-40 flex size-[68px] items-center justify-center rounded-full bg-white text-k-bg shadow-[0_10px_28px_rgba(0,0,0,.5)] hover:bg-[#F1F2F4]"
        >
            <x-k.icon name="plus" :size="30" :stroke="2.4" />
        </a>
        <x-k.bottom-nav active="pedidos" />

        <flux:modal name="filters" variant="flyout" position="bottom" class="k-sheet" :closable="false">
            <div class="flex max-h-[inherit] flex-col">
                <div class="flex justify-center pt-3 pb-1" aria-hidden="true">
                    <span class="h-[5px] w-11 rounded-[3px] bg-[#3A404A]"></span>
                </div>
                <div class="flex items-center justify-between px-6 pt-2 pb-1">
                    <h2 class="text-xl font-semibold">Filtrar</h2>
                    <flux:modal.close>
                        <flux:button type="button" aria-label="Fechar" class="k-icon-btn !rounded-full !border-0 !bg-k-surface-2">
                            <x-k.icon name="x" :stroke="2" />
                        </flux:button>
                    </flux:modal.close>
                </div>

                <div class="no-scrollbar flex min-h-0 flex-col gap-[18px] overflow-y-auto px-6 pt-2 pb-5">
                    <fieldset>
                        <legend class="mb-1 text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">Estado</legend>
                        @foreach ($workflow as $status)
                            <label wire:key="sheet-status-{{ $status->value }}" class="flex h-14 cursor-pointer items-center gap-3.5 border-b border-k-border px-1 text-base">
                                <input type="checkbox" wire:model.live="sheetStatuses" value="{{ $status->value }}" class="peer sr-only" />
                                <span aria-hidden="true" class="flex size-[26px] flex-none items-center justify-center rounded-lg border-2 border-[#3A404A] text-transparent peer-checked:border-k-mint peer-checked:bg-k-mint peer-checked:text-k-bg peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-k-mint">
                                    <x-k.icon name="check" :size="16" :stroke="3" />
                                </span>
                                <span aria-hidden="true" class="size-2.5 flex-none rounded-full" style="background: {{ $status->badgeForeground() }}"></span>
                                <span class="flex-1">{{ $status->label() }}</span>
                                <span class="text-sm text-k-text-3">{{ $statusCounts[$status->value] ?? 0 }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    <div class="flex flex-col gap-2.5">
                        <span class="text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">Período</span>
                        <div class="flex flex-wrap gap-2.5">
                            {{-- Same border width and weight in both states, so selecting never resizes a pill. --}}
                            @foreach (\App\Livewire\Orders\Index::PERIODS as $key => $label)
                                <button
                                    type="button"
                                    wire:click="setSheetPeriod('{{ $key }}')"
                                    wire:key="period-{{ $key }}"
                                    data-k-period
                                    aria-pressed="{{ $sheetPeriod === $key ? 'true' : 'false' }}"
                                    @class([
                                        'flex h-12 flex-none items-center rounded-full border px-[18px] text-sm font-semibold',
                                        'border-k-text bg-k-text text-k-bg' => $sheetPeriod === $key,
                                        'border-k-border-strong text-k-text-2 hover:border-k-text-4' => $sheetPeriod !== $key,
                                    ])
                                >{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-[1fr_2fr] gap-3 border-t border-k-border px-6 pt-4 pb-[max(28px,env(safe-area-inset-bottom))]">
                    <flux:button type="button" wire:click="clearSheet" class="k-btn k-btn-outline k-btn-sm">Limpar</flux:button>
                    <flux:button type="button" wire:click="applyFilters" class="k-btn k-btn-primary k-btn-sm">Ver {{ \App\Support\Format::orders($sheetTotal) }}</flux:button>
                </div>
            </div>
        </flux:modal>
    </x-slot:overlay>
</x-layouts.mobile>
