<?php

use App\Enums\MaterialRequestStatus;
use App\Livewire\Orders\Index;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    // A Friday, so "this week" started on Monday 23 Nov.
    Carbon::setTestNow('2026-11-27 12:00');
});

function order(string $status, string $at, string $site, array $materials, ?string $reference = null): MaterialRequest
{
    $order = MaterialRequest::factory()->status(MaterialRequestStatus::from($status))->create([
        'site_name' => $site,
        'requested_at' => Carbon::parse($at),
        'reference' => $reference ?? 'REQ-2026-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
    ]);

    foreach ($materials as $index => $description) {
        MaterialRequestItem::factory()->for($order)->create(['position' => $index + 1, 'description' => $description]);
    }

    return $order;
}

it('lists sent orders grouped by date with the unified card', function () {
    order('requested', '2026-11-27 08:00', 'Moradia Restelo', ['Cimento Portland', 'Areia'], 'REQ-2026-0042');
    order('processing', '2026-11-24 10:00', 'Hotel Avenida', ['Cabo elétrico', 'Caixa', 'Fita']);
    order('processed', '2026-11-19 10:00', 'Condomínio Parque Sul', ['Varão A500 Ø12']);
    order('delivered', '2026-11-10 10:00', 'Hotel Avenida', ['Areia lavada 0/4']);
    MaterialRequestItem::factory()->for(MaterialRequest::factory()->draft())->create(['description' => 'Rascunho']);

    $this->get(route('orders.index'))
        ->assertOk()
        ->assertSee('4')
        ->assertSee('pedidos')
        ->assertSeeInOrder([
            'Esta semana', 'REQ-2026-0042 · 27 nov', 'Pedido', 'Cimento Portland', '+ 1 material', 'Moradia Restelo',
            'Cabo elétrico', '+ 2 materiais',
            'Semana passada', 'Varão A500 Ø12',
            'Mais antigos', 'Areia lavada 0/4',
        ])
        ->assertSee('Em proc.')
        ->assertDontSee('Rascunho');
});

it('colours the progress bar up to the current status', function () {
    order('processed', '2026-11-26 10:00', 'Obra', ['Varão']);

    $html = Livewire::test(Index::class)->html();
    preg_match('#<ol aria-label="Estado do pedido: Processado".*?</ol>#s', $html, $match);

    // Three segments in the "Processado" colour, the last one empty.
    expect($match)->not->toBeEmpty()
        ->and(substr_count($match[0], 'background: #F4C9A2'))->toBe(3)
        ->and(substr_count($match[0], 'background: #2A2F38'))->toBe(1);
});

it('searches by material, site or reference', function (string $term, array $visible, array $hidden) {
    order('requested', '2026-11-27 08:00', 'Moradia Restelo', ['Cimento Portland'], 'REQ-2026-0042');
    order('processing', '2026-11-26 08:00', 'Hotel Avenida', ['Cabo elétrico'], 'REQ-2026-0039');

    $component = Livewire::test(Index::class)->set('search', $term);

    foreach ($visible as $text) {
        $component->assertSee($text);
    }
    foreach ($hidden as $text) {
        $component->assertDontSee($text);
    }
})->with([
    'material' => ['cimento', ['Cimento Portland'], ['Cabo elétrico']],
    'site' => ['Avenida', ['Cabo elétrico'], ['Cimento Portland']],
    'reference' => ['0042', ['Cimento Portland'], ['Cabo elétrico']],
]);

it('keeps the search in the query string', function () {
    Livewire::withQueryParams(['q' => 'cabo'])
        ->test(Index::class)
        ->assertSet('search', 'cabo');
});

it('shows an empty state', function () {
    Livewire::test(Index::class)
        ->assertSee('Nenhum pedido encontrado')
        ->assertSee('Os pedidos que enviar aparecem aqui.');
});

it('has the floating new-order button and the Pedidos tab active', function () {
    $this->get(route('orders.index'))
        ->assertSee('aria-label="Novo pedido"', false)
        ->assertSee('href="'.route('requests.create').'"', false)
        ->assertSee('aria-label="Início"', false)
        ->assertSee('aria-label="Assiduidade"', false);
});

it('shows the toast after sending an order', function () {
    $this->withSession(['toast' => 'Pedido enviado'])
        ->get(route('orders.index'))
        ->assertSee('Pedido enviado');
});
