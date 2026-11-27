@php use App\Support\Format; @endphp

<x-layouts.mobile content-class="px-6 pt-6 pb-10">
    <x-slot:header class="pb-4">
        <header class="flex items-center gap-3 px-4 pt-5">
            <a href="{{ route('orders.index') }}" wire:navigate aria-label="Voltar aos pedidos" class="flex size-[52px] flex-none items-center justify-center rounded-xl text-k-text hover:bg-k-surface">
                <x-k.icon name="chevron-left" :stroke="2" />
            </a>
            <div class="min-w-0">
                <h1 class="text-xl font-semibold">{{ $request->reference }}</h1>
                <p class="mt-0.5 text-[13px] text-k-text-3">Pedido a {{ Format::dateTime($request->requested_at) }}</p>
            </div>
        </header>
    </x-slot:header>

    <div class="flex flex-col gap-5">
        {{-- Status --}}
        <section class="rounded-[22px] border border-k-border bg-k-surface px-5 py-[22px]">
            <div class="flex items-center justify-between gap-3">
                <span class="text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">Estado</span>
                <x-k.status-badge :status="$request->status" />
            </div>
            <x-k.status-progress :status="$request->status" class="mt-[18px]" />
        </section>

        {{-- Site --}}
        <section class="flex flex-col gap-3 rounded-[22px] border border-k-border bg-k-surface px-5 py-5">
            <div class="flex items-start gap-3">
                <x-k.icon name="pin" :stroke="1.8" class="mt-0.5 flex-none text-k-text-3" />
                <div class="min-w-0">
                    <p class="text-[15px] font-semibold">{{ $request->site_name }}</p>
                    <p class="mt-0.5 text-[13px] text-k-text-3">{{ $request->delivery_address }}</p>
                </div>
            </div>
            <div class="flex items-center gap-3 border-t border-k-border pt-3 text-sm text-k-text-3">
                <x-k.icon name="user" :stroke="1.8" class="flex-none" />
                <span>Pedido por <strong class="font-semibold text-k-text">{{ $request->requested_by_name }}</strong></span>
            </div>
        </section>

        {{-- Materials --}}
        <section class="flex flex-col gap-3">
            <h2 class="mt-3 text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">{{ Format::materials($request->items->count()) }}</h2>

            @foreach ($request->items as $item)
                <article wire:key="item-{{ $item->id }}" class="flex flex-col gap-3 rounded-2xl border border-k-border bg-k-surface p-[18px]">
                    <div class="flex items-start gap-3.5">
                        <span class="flex size-8 flex-none items-center justify-center rounded-full bg-k-mint text-sm font-bold text-k-bg">{{ $item->position }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[15px] leading-[1.35] font-semibold break-words">{{ $item->description }}</p>
                            <p class="mt-2 text-sm font-semibold text-k-text">{{ $item->quantityLabel() }}</p>
                            @if ($item->notes)
                                <p class="mt-2 text-[13px] break-words text-k-text-3">{{ $item->notes }}</p>
                            @endif
                        </div>
                    </div>
                    @if ($item->photo_path)
                        <a href="{{ $item->photoUrl() }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-[14px] border border-k-border-input">
                            <img src="{{ $item->photoUrl() }}" alt="Foto de {{ $item->description }}" loading="lazy" class="h-[180px] w-full object-cover" />
                        </a>
                    @endif
                </article>
            @endforeach
        </section>

        {{-- Notes --}}
        @if ($request->notes)
            <section class="flex flex-col gap-3">
                <h2 class="mt-3 text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">Observações</h2>
                <p class="rounded-2xl border border-k-border bg-k-surface p-[18px] text-[15px] break-words whitespace-pre-line">{{ $request->notes }}</p>
            </section>
        @endif

        {{-- Status history --}}
        <section class="flex flex-col gap-3">
            <h2 class="mt-3 text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">Histórico</h2>
            <ol class="rounded-2xl border border-k-border bg-k-surface px-5 py-2">
                @foreach ($request->statusLogs->reverse() as $log)
                    <li wire:key="log-{{ $log->id }}" class="relative flex gap-4 py-3.5">
                        @unless ($loop->last)
                            <span aria-hidden="true" class="absolute top-8 bottom-[-6px] left-[6px] w-px bg-k-border-input"></span>
                        @endunless
                        <span aria-hidden="true" class="relative mt-1.5 size-[13px] flex-none rounded-full ring-4 ring-k-surface" style="background: {{ $log->to_status->badgeForeground() }}"></span>
                        <div class="min-w-0">
                            <p class="text-[15px] font-semibold">{{ $log->to_status->label() }}</p>
                            <p class="mt-0.5 text-[13px] text-k-text-3">{{ Format::dateTime($log->created_at) }} · {{ $log->changed_by_name }}</p>
                            @if ($log->note)
                                <p class="mt-1.5 text-sm break-words text-k-text-2">{{ $log->note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Dev only: status changes really come from the back office. --}}
        @if ($devTools)
            <section class="mt-3 flex flex-col gap-3 rounded-2xl border border-dashed border-k-border-input p-[18px]">
                <div>
                    <p class="text-[13px] font-semibold tracking-[0.06em] text-k-text-3 uppercase">Ferramentas de teste</p>
                    <p class="mt-1 text-[13px] text-k-text-3">Só em desenvolvimento. Simula o escritório a mudar o estado.</p>
                </div>
                @if ($next = $request->status->next())
                    <flux:button type="button" wire:click="advanceStatus" class="k-btn k-btn-outline k-btn-sm">
                        Avançar para «{{ $next->label() }}»
                    </flux:button>
                @else
                    <p class="text-sm text-k-text-2">O pedido já foi entregue.</p>
                @endif
            </section>
        @endif
    </div>
</x-layouts.mobile>
