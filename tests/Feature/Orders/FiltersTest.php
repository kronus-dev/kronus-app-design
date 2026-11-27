<?php

use App\Enums\MaterialRequestStatus;
use App\Livewire\Orders\Index;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 12:00'); // Friday

    $make = function (MaterialRequestStatus $status, string $at, string $material) {
        $order = MaterialRequest::factory()->status($status)->create(['requested_at' => Carbon::parse($at)]);
        MaterialRequestItem::factory()->for($order)->create(['description' => $material]);
    };

    $make(MaterialRequestStatus::Requested, '2026-11-27 08:00', 'Hoje pedido');
    $make(MaterialRequestStatus::Processing, '2026-11-25 08:00', 'Semana processamento');
    $make(MaterialRequestStatus::Processing, '2026-11-03 08:00', 'Mes processamento');
    $make(MaterialRequestStatus::Delivered, '2026-10-20 08:00', 'Outubro entregue');
});

it('filters by several statuses', function () {
    Livewire::test(Index::class)
        ->call('openFilters')
        ->set('sheetStatuses', ['processing', 'delivered'])
        ->call('applyFilters')
        ->assertSet('statuses', ['processing', 'delivered'])
        ->assertSee('Semana processamento')
        ->assertSee('Mes processamento')
        ->assertSee('Outubro entregue')
        ->assertDontSee('Hoje pedido');
});

it('filters by period', function (string $period, array $visible, array $hidden) {
    $component = Livewire::test(Index::class)
        ->call('setSheetPeriod', $period)
        ->call('applyFilters');

    foreach ($visible as $text) {
        $component->assertSee($text);
    }
    foreach ($hidden as $text) {
        $component->assertDontSee($text);
    }
})->with([
    'hoje' => ['hoje', ['Hoje pedido'], ['Semana processamento', 'Mes processamento']],
    'semana' => ['semana', ['Hoje pedido', 'Semana processamento'], ['Mes processamento']],
    'mes' => ['mes', ['Hoje pedido', 'Mes processamento'], ['Outubro entregue']],
    'tudo' => ['tudo', ['Hoje pedido', 'Outubro entregue'], []],
]);

it('shows counts per status and the result count in the sheet', function () {
    Livewire::test(Index::class)
        ->call('openFilters')
        ->assertSee('Ver 4 pedidos')
        ->set('sheetStatuses', ['processing'])
        ->assertSee('Ver 2 pedidos')
        ->call('setSheetPeriod', 'semana')
        ->assertSee('Ver 1 pedido')
        ->assertViewHas('statusCounts', fn ($counts) => $counts['processing'] === 1 && $counts['requested'] === 1);
});

it('does not apply sheet changes until "Ver N pedidos"', function () {
    Livewire::test(Index::class)
        ->call('openFilters')
        ->set('sheetStatuses', ['delivered'])
        ->assertSet('statuses', [])
        ->assertSee('Hoje pedido');
});

it('clears the sheet with Limpar', function () {
    Livewire::withQueryParams(['estado' => ['processing'], 'periodo' => 'mes'])
        ->test(Index::class)
        ->call('openFilters')
        ->assertSet('sheetStatuses', ['processing'])
        ->assertSet('sheetPeriod', 'mes')
        ->call('clearSheet')
        ->assertSet('sheetStatuses', [])
        ->assertSet('sheetPeriod', 'tudo')
        ->call('applyFilters')
        ->assertSet('statuses', [])
        ->assertSet('period', 'tudo');
});

it('shows active filters as removable chips and a badge on the button', function () {
    Livewire::withQueryParams(['estado' => ['processing'], 'periodo' => 'semana'])
        ->test(Index::class)
        ->assertSee('Filtrar, 2 filtros ativos')
        ->assertSee('Remover filtro Em processamento')
        ->assertSee('Remover filtro Esta semana')
        ->assertSee('Semana processamento')
        ->assertDontSee('Mes processamento')
        ->call('removeStatus', 'processing')
        ->assertSet('statuses', [])
        ->assertSee('Hoje pedido')
        ->call('clearPeriod')
        ->assertSet('period', 'tudo')
        ->assertSee('Outubro entregue')
        ->assertDontSee('filtros ativos');
});

it('reads filters from the query string and ignores unknown values', function () {
    Livewire::withQueryParams(['estado' => ['delivered', 'draft', 'nope'], 'periodo' => 'ontem'])
        ->test(Index::class)
        ->assertSet('statuses', ['delivered'])
        ->assertSet('period', 'tudo')
        ->assertSee('Outubro entregue')
        ->assertDontSee('Hoje pedido');
});
