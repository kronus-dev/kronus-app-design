<?php

use App\Enums\MaterialRequestStatus;
use App\Livewire\Orders\Index;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 12:00'); // Friday

    $make = function (MaterialRequestStatus $status, string $at, string $site, string $material) {
        $order = MaterialRequest::factory()->status($status)->create(['requested_at' => Carbon::parse($at), 'site_name' => $site]);
        MaterialRequestItem::factory()->for($order)->create(['description' => $material]);
    };

    $make(MaterialRequestStatus::Delivered, '2026-11-02 08:00', 'Hotel Avenida', 'Material A');
    $make(MaterialRequestStatus::Requested, '2026-11-27 08:00', 'Moradia Restelo', 'Material D');
    $make(MaterialRequestStatus::Processing, '2026-11-18 08:00', 'Condomínio Parque Sul', 'Material B');
    $make(MaterialRequestStatus::Requested, '2026-11-25 08:00', 'Hotel Avenida', 'Material C');
});

it('sorts newest first by default, grouped by date', function () {
    Livewire::test(Index::class)
        ->assertSee('Mais recentes')
        ->assertSeeInOrder(['Esta semana', 'Material D', 'Material C', 'Semana passada', 'Material B', 'Mais antigos', 'Material A']);
});

it('sorts oldest first', function () {
    Livewire::test(Index::class)
        ->call('setSort', 'antigos')
        ->assertSet('sort', 'antigos')
        ->assertSeeInOrder(['Mais antigos', 'Material A', 'Semana passada', 'Material B', 'Esta semana', 'Material C', 'Material D']);
});

it('groups by status in workflow order', function () {
    Livewire::test(Index::class)
        ->call('setSort', 'estado')
        ->assertSeeInOrder(['Material D', 'Material C', 'Material B', 'Material A'])
        ->assertViewHas('groups', fn ($groups) => $groups->keys()->all() === ['Pedido', 'Em processamento', 'Entregue']);
});

it('groups by site A–Z', function () {
    Livewire::test(Index::class)
        ->call('setSort', 'obra')
        ->assertViewHas('groups', fn ($groups) => $groups->keys()->all() === ['Condomínio Parque Sul', 'Hotel Avenida', 'Moradia Restelo'])
        ->assertSeeInOrder(['Material B', 'Material C', 'Material A', 'Material D']);
});

it('marks the selected option and keeps the sort in the query string', function () {
    Livewire::withQueryParams(['ordem' => 'obra'])
        ->test(Index::class)
        ->assertSet('sort', 'obra')
        ->assertSee('Ordenar por: Por obra')
        ->assertSeeHtml('k-selected');
});

it('ignores unknown sort values', function () {
    Livewire::withQueryParams(['ordem' => 'aleatorio'])
        ->test(Index::class)
        ->assertSet('sort', 'recentes')
        ->call('setSort', 'nope')
        ->assertSet('sort', 'recentes');
});

it('sorts together with filters', function () {
    Livewire::withQueryParams(['estado' => ['requested'], 'ordem' => 'antigos'])
        ->test(Index::class)
        ->assertSeeInOrder(['Material C', 'Material D'])
        ->assertDontSee('Material A');
});
