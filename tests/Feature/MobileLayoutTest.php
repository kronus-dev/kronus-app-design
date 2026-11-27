<?php

use Illuminate\Support\Facades\Blade;

it('renders the mobile layout with pinned header, scroll area and footer', function () {
    $html = Blade::render(<<<'BLADE'
        <x-layouts.mobile>
            <x-slot:header>Topo</x-slot:header>
            Conteúdo
            <x-slot:footer>Ações</x-slot:footer>
        </x-layouts.mobile>
    BLADE);

    expect($html)
        ->toContain('k-bar-top')
        ->toContain('Topo')
        ->toContain('no-scrollbar')
        ->toContain('Conteúdo')
        ->toContain('k-bar-bottom')
        ->toContain('Ações');
});

it('omits the pinned bars when no slots are given', function () {
    $html = Blade::render('<x-layouts.mobile>Só conteúdo</x-layouts.mobile>');

    expect($html)
        ->toContain('Só conteúdo')
        ->not->toContain('k-bar-top')
        ->not->toContain('k-bar-bottom');
});
