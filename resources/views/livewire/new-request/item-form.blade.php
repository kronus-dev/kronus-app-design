<x-layouts.mobile content-class="px-6 pt-6 pb-7">
    <x-slot:header class="pb-4">
        <header class="flex items-center gap-3 px-4 pt-5 pb-1">
            <a href="{{ route('requests.materials') }}" wire:navigate aria-label="Fechar sem guardar" class="flex size-[52px] flex-none items-center justify-center rounded-xl text-k-text hover:bg-k-surface">
                <x-k.icon name="x" :stroke="2" />
            </a>
            <div class="min-w-0">
                <h1 class="text-xl font-semibold">{{ $title }}</h1>
                <p class="mt-0.5 truncate text-[13px] text-k-text-3">{{ $subtitle }}</p>
            </div>
        </header>
    </x-slot:header>

    <form id="item-form" wire:submit="save" class="flex flex-col gap-6" novalidate>
        <flux:field>
            <flux:label for="description">Tipo de material</flux:label>
            <flux:textarea id="description" wire:model="description" rows="3" placeholder="Ex.: cimento Portland CEM II 32,5 em sacos de 25 kg" />
            <flux:error name="description" />
            <flux:description>Inclua marca, medida ou referência, se souber.</flux:description>
        </flux:field>

        <div class="grid grid-cols-2 gap-3">
            <flux:field>
                <flux:label for="quantity">Quantidade</flux:label>
                <flux:input id="quantity" wire:model="quantity" inputmode="decimal" autocomplete="off" placeholder="0" class:input="!text-lg !font-semibold" />
                <flux:error name="quantity" />
            </flux:field>

            <flux:field>
                <flux:label for="unit">Unidade</flux:label>
                <flux:select id="unit" wire:model="unit">
                    <flux:select.option value="" disabled>Escolher</flux:select.option>
                    @foreach ($units as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="unit" />
            </flux:field>
        </div>

        <div class="flex flex-col gap-1.5">
            <span class="text-[13px] font-medium text-k-text-2">Fotografia <span class="font-normal text-k-text-4">(opcional)</span></span>

            @if ($photoPreviewUrl)
                <div class="relative overflow-hidden rounded-[14px] border border-k-border-input bg-k-surface">
                    <img src="{{ $photoPreviewUrl }}" alt="Foto do material" class="h-[200px] w-full object-cover" />
                    <flux:button
                        type="button"
                        wire:click="removePhoto"
                        aria-label="Remover foto"
                        class="k-icon-btn !absolute top-3 right-3 !bg-k-bg/85 !text-k-danger-soft"
                    ><x-k.icon name="trash" :size="20" :stroke="1.8" /></flux:button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex h-[104px] cursor-pointer flex-col items-center justify-center gap-2 rounded-[14px] border border-dashed border-[#3A404A] bg-k-surface text-[15px] font-medium hover:border-k-text-4 focus-within:outline-2 focus-within:outline-k-mint">
                        <x-k.icon name="camera" :size="28" :stroke="1.8" />
                        Tirar foto
                        <input type="file" wire:model="photo" accept="image/*" capture="environment" class="sr-only" />
                    </label>
                    <label class="flex h-[104px] cursor-pointer flex-col items-center justify-center gap-2 rounded-[14px] border border-dashed border-[#3A404A] bg-k-surface text-[15px] font-medium hover:border-k-text-4 focus-within:outline-2 focus-within:outline-k-mint">
                        <x-k.icon name="image" :size="28" :stroke="1.8" />
                        Galeria
                        <input type="file" wire:model="photo" accept="image/*" class="sr-only" />
                    </label>
                </div>
            @endif

            <div wire:loading wire:target="photo" class="text-[13px] text-k-text-3">A carregar a foto…</div>
            <flux:error name="photo" />
            <span class="text-xs text-k-text-3">Uma foto ajuda a evitar enganos na encomenda.</span>
        </div>

        <flux:field>
            <flux:label for="notes">Nota sobre este material <span class="k-optional">(opcional)</span></flux:label>
            <flux:textarea id="notes" wire:model="notes" rows="2" placeholder="Ex.: igual ao da última entrega" />
            <flux:error name="notes" />
        </flux:field>
    </form>

    <x-slot:footer class="grid grid-cols-[1fr_2fr] gap-3">
        <flux:button :href="route('requests.materials')" wire:navigate class="k-btn k-btn-outline">Cancelar</flux:button>
        <flux:button type="submit" form="item-form" class="k-btn k-btn-primary" wire:loading.attr="disabled" wire:target="photo,save">
            {{ $itemId ? 'Guardar alterações' : 'Adicionar ao pedido' }}
        </flux:button>
    </x-slot:footer>
</x-layouts.mobile>
