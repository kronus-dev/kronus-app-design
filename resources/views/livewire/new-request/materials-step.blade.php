<x-layouts.mobile content-class="px-6 pt-5 pb-7">
    <x-slot:header class="pb-4">
        <x-k.step-header :step="2" label="Materiais" :aside="$countLabel" :back="route('requests.create')" back-label="Voltar ao passo 1" />
    </x-slot:header>

    <div data-k-materials class="flex flex-col gap-[18px]">
        <a href="{{ route('requests.create') }}" wire:navigate class="flex items-center gap-3.5 rounded-[14px] border border-k-border bg-k-surface-sunk px-[18px] py-4 hover:border-k-border-input">
            <x-k.icon name="pin" class="flex-none text-k-text-3" :stroke="1.8" />
            <span class="min-w-0 flex-1">
                <span data-k-site-name class="block truncate text-[15px] font-semibold">{{ $draft->site_name }}</span>
                <span data-k-site-address class="mt-0.5 block truncate text-[13px] text-k-text-3">{{ $draft->delivery_address }}</span>
            </span>
            <span class="text-sm font-medium text-k-mint">Alterar</span>
        </a>

        @forelse ($draft->items as $item)
            <article wire:key="item-{{ $item->id }}" data-k-key="item-{{ $item->id }}" class="flex items-start gap-3.5 rounded-2xl border border-k-border bg-k-surface p-[18px]">
                <span class="flex size-8 flex-none items-center justify-center rounded-full bg-k-mint text-sm font-bold text-k-bg">{{ $item->position }}</span>
                <div class="min-w-0 flex-1">
                    <p class="text-[15px] leading-[1.35] font-semibold break-words">{{ $item->description }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                        <span class="font-semibold text-k-text">{{ $item->quantityLabel() }}</span>
                        @if ($item->photo_path)
                            <span class="flex items-center gap-1.5 text-k-text-3"><x-k.icon name="image" :size="16" :stroke="1.8" />1 foto</span>
                        @else
                            <span class="text-k-text-3">Sem foto</span>
                        @endif
                    </div>
                    @if ($item->notes)
                        <p class="mt-2 text-[13px] text-k-text-3 break-words">{{ $item->notes }}</p>
                    @endif
                </div>
                <div class="flex flex-col gap-2">
                    <flux:button :href="route('requests.items.edit', $item)" wire:navigate aria-label="Editar material {{ $item->position }}" class="k-icon-btn">
                        <x-k.icon name="pencil" :size="20" :stroke="1.8" />
                    </flux:button>
                    <flux:button type="button" wire:click="confirmRemove({{ $item->id }})" aria-label="Remover material {{ $item->position }}" class="k-icon-btn !text-k-danger-soft">
                        <x-k.icon name="trash" :size="20" :stroke="1.8" />
                    </flux:button>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-k-border-input px-5 py-8 text-center">
                <p class="text-[15px] font-medium">Ainda não há materiais</p>
                <p class="mt-1 text-sm text-k-text-3">Adicione o primeiro material para poder enviar o pedido.</p>
            </div>
        @endforelse

        @error('items')
            <p class="text-[13px] font-medium text-k-danger-soft">{{ $message }}</p>
        @enderror

        <flux:field>
            <flux:label for="notes">Observações do pedido <span class="k-optional">(opcional)</span></flux:label>
            <flux:textarea id="notes" wire:model.blur="notes" rows="3" placeholder="Ex.: entregar até às 10h, portão lateral" />
            <flux:error name="notes" />
        </flux:field>
    </div>

    <x-slot:footer class="flex flex-col gap-3">
        <flux:button :href="route('requests.items.create')" wire:navigate class="k-btn k-btn-dashed">
            <x-k.icon name="plus" :size="24" :stroke="2.4" />Adicionar material
        </flux:button>
        <flux:button type="button" wire:click="send" data-k-send class="k-btn k-btn-primary" :disabled="$count === 0">
            Enviar pedido · {{ $countLabel }}
        </flux:button>
    </x-slot:footer>

    <x-slot:overlay>
        <flux:modal name="confirm-remove" class="k-dialog" :closable="false">
            <div class="flex flex-col gap-2">
                <h2 class="text-xl font-semibold">Remover material?</h2>
                <p data-k-remove-text class="text-[15px] text-k-text-3">
                    @if ($removing)
                        «{{ \Illuminate\Support\Str::limit($removing->description, 80) }}» sai deste pedido.
                    @endif
                </p>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <flux:modal.close>
                    <flux:button type="button" class="k-btn k-btn-outline k-btn-sm">Cancelar</flux:button>
                </flux:modal.close>
                <flux:button type="button" wire:click="remove" class="k-btn k-btn-sm !bg-k-danger-soft !text-k-bg">Remover</flux:button>
            </div>
        </flux:modal>
    </x-slot:overlay>
</x-layouts.mobile>
