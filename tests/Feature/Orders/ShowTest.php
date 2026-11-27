<?php

use App\Enums\MaterialRequestStatus;
use App\Enums\MaterialUnit;
use App\Livewire\Orders\Show;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-11-27 12:00');
});

function sentOrder(): MaterialRequest
{
    $order = MaterialRequest::factory()->draft()->create([
        'site_name' => 'Moradia Restelo',
        'delivery_address' => 'Rua dos Jerónimos 12, Lisboa',
        'notes' => 'Entregar até às 10h.',
    ]);
    MaterialRequestItem::factory()->for($order)->create([
        'position' => 1, 'description' => 'Cimento Portland', 'quantity' => 1200,
        'unit' => MaterialUnit::Kilogram, 'photo_path' => 'material-requests/1/foto.jpg', 'notes' => 'Sacos de 25 kg',
    ]);
    MaterialRequestItem::factory()->for($order)->create([
        'position' => 2, 'description' => 'Areia lavada', 'quantity' => 3, 'unit' => MaterialUnit::CubicMetre,
    ]);

    Carbon::setTestNow('2026-11-27 08:15');
    $order->send('Ronnie');
    Carbon::setTestNow('2026-11-27 11:40');
    $order->advanceStatus('Escritório', 'Fornecedor confirmado');
    Carbon::setTestNow('2026-11-27 12:00');

    return $order->refresh();
}

it('shows the order with materials, photos, notes and status history', function () {
    $order = sentOrder();

    $this->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($order->reference)
        ->assertSee('Pedido a 27 nov, 08:15')
        ->assertSee('Em processamento')
        ->assertSee('Estado do pedido: Em processamento')
        ->assertSee('Moradia Restelo')
        ->assertSee('Rua dos Jerónimos 12, Lisboa')
        ->assertSee('Pedido por')
        ->assertSee('Ronnie')
        ->assertSee('2 materiais')
        ->assertSeeInOrder(['Cimento Portland', '1'.\App\Support\Format::THOUSANDS.'200 kg', 'Sacos de 25 kg', 'Areia lavada', '3 m³'])
        ->assertSee('/storage/material-requests/1/foto.jpg', false)
        ->assertSee('Entregar até às 10h.')
        ->assertSee('Histórico')
        // Newest first.
        ->assertSeeInOrder(['Em processamento', '27 nov, 11:40 · Escritório', 'Fornecedor confirmado', 'Pedido', '27 nov, 08:15 · Ronnie']);
});

it('is reachable from the order card', function () {
    $order = sentOrder();

    $this->get(route('orders.index'))->assertSee(route('orders.show', $order), false);
});

it('does not show drafts', function () {
    $draft = MaterialRequest::factory()->draft()->create();

    $this->get(route('orders.show', $draft))->assertNotFound();
});

it('returns 404 for unknown orders', function () {
    $this->get('/pedidos/999')->assertNotFound();
});

it('renders as a Livewire component', function () {
    $order = sentOrder();

    Livewire::test(Show::class, ['materialRequest' => $order])
        ->assertSet('requestId', $order->id)
        ->assertSee(MaterialRequestStatus::Processing->label());
});
