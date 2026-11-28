<?php

use App\Enums\MaterialRequestStatus;
use App\Livewire\Orders\Show;
use App\Models\MaterialRequest;
use Livewire\Livewire;

function requestedOrder(): MaterialRequest
{
    $order = MaterialRequest::factory()->draft()->create();
    $order->send('Aníbal');

    return $order->refresh();
}

it('lets developers advance the status and logs each change', function () {
    config()->set('kronos.dev_tools', true);
    $order = requestedOrder();

    Livewire::test(Show::class, ['materialRequest' => $order])
        ->assertSee('Ferramentas de teste')
        ->assertSee('Avançar para «Em processamento»')
        ->call('advanceStatus')
        ->assertSee('Avançar para «Processado»')
        ->call('advanceStatus')
        ->call('advanceStatus')
        ->assertSee('O pedido já foi entregue.')
        ->call('advanceStatus'); // no-op once delivered

    $order->refresh();
    expect($order->status)->toBe(MaterialRequestStatus::Delivered)
        ->and($order->statusLogs)->toHaveCount(4)
        ->and($order->statusLogs->pluck('to_status')->all())->toBe(MaterialRequestStatus::workflow())
        ->and($order->statusLogs->last()->changed_by_name)->toBe(Show::DEV_CHANGED_BY);
});

it('hides and blocks the dev action when dev tools are off', function () {
    config()->set('kronos.dev_tools', false);
    $order = requestedOrder();

    Livewire::test(Show::class, ['materialRequest' => $order])
        ->assertDontSee('Ferramentas de teste')
        ->call('advanceStatus')
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(MaterialRequestStatus::Requested);
});

it('advances an order from the command line', function () {
    $order = requestedOrder();

    $this->artisan('kronos:advance', ['reference' => $order->reference, '--note' => 'Fornecedor confirmado'])
        ->expectsOutput("{$order->reference}: Pedido → Em processamento")
        ->assertSuccessful();

    $log = $order->refresh()->statusLogs->last();
    expect($order->status)->toBe(MaterialRequestStatus::Processing)
        ->and($log->changed_by_name)->toBe('Escritório')
        ->and($log->note)->toBe('Fornecedor confirmado');
});

it('reports unknown or finished orders on the command line', function () {
    $this->artisan('kronos:advance', ['reference' => 'REQ-0000-0000'])->assertFailed();

    $delivered = MaterialRequest::factory()->delivered()->create();
    $this->artisan('kronos:advance', ['reference' => $delivered->reference])
        ->expectsOutput("{$delivered->reference} is already Entregue.")
        ->assertFailed();
});
