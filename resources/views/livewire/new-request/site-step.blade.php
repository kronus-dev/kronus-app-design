<x-layouts.mobile content-class="px-6 pt-6 pb-7">
    <x-slot:header class="pb-4">
        <x-k.step-header :step="1" label="Obra" aside="Seguinte: Materiais" :back="route('home')" />
    </x-slot:header>

    <form id="site-step" wire:submit="next" class="flex flex-col gap-[22px]" novalidate>
        <p class="flex items-center gap-3 text-sm text-k-text-3">
            <x-k.avatar :link="false" :size="36" />
            <span>Pedido por <strong class="font-semibold text-k-text">{{ $currentUser->name }}</strong></span>
        </p>

        <flux:field>
            <flux:label for="site">Obra</flux:label>
            <flux:select id="site" wire:model.live="siteId">
                @foreach ($this->sites as $site)
                    <flux:select.option value="{{ $site->id }}" wire:key="site-{{ $site->id }}" data-address="{{ $site->address }}">{{ $site->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="siteId" />
        </flux:field>

        <flux:field>
            <flux:label for="address">Morada da obra</flux:label>
            <flux:input id="address" wire:model="deliveryAddress" autocomplete="street-address" />
            <flux:error name="deliveryAddress" />
            <flux:description>Preenchida a partir da obra. Pode corrigir se a entrega for noutro local.</flux:description>
        </flux:field>
    </form>

    <x-slot:footer>
        <flux:button type="submit" form="site-step" class="k-btn k-btn-primary">Seguinte: materiais</flux:button>
    </x-slot:footer>
</x-layouts.mobile>
