<?php

use App\Enums\MaterialRequestStatus;
use App\Enums\MaterialUnit;
use App\Livewire\NewRequest\MaterialsStep;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Site;
use App\Support\RequestDraft;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');

    $site = Site::factory()->create(['name' => 'Moradia Restelo', 'address' => 'Rua dos Jerónimos 12, Lisboa']);
    $this->draft = MaterialRequest::factory()->draft()->create([
        'site_id' => $site->id,
        'site_name' => 'Moradia Restelo',
        'delivery_address' => 'Rua dos Jerónimos 12, Lisboa',
    ]);
    session([RequestDraft::SESSION_KEY => $this->draft->id]);
});

function addItem(MaterialRequest $draft, array $attributes = []): MaterialRequestItem
{
    return MaterialRequestItem::factory()->for($draft)->create($attributes + [
        'position' => ($draft->items()->max('position') ?? 0) + 1,
    ]);
}

it('sends you to step 1 without a draft', function () {
    session()->forget(RequestDraft::SESSION_KEY);

    Livewire::test(MaterialsStep::class)->assertRedirect(route('requests.create'));
});

it('shows the site summary and one card per material', function () {
    addItem($this->draft, ['description' => 'Cimento Portland CEM II 32,5', 'quantity' => 1200, 'unit' => MaterialUnit::Kilogram, 'photo_path' => 'x.jpg']);
    addItem($this->draft, ['description' => 'Cabo elétrico H07V-K 3G2,5 mm²', 'quantity' => 150, 'unit' => MaterialUnit::Metre]);

    $this->get(route('requests.materials'))
        ->assertOk()
        ->assertSee('Passo 2 de 2 · Materiais')
        ->assertSee('2 materiais')
        ->assertSee('Moradia Restelo')
        ->assertSee('Rua dos Jerónimos 12, Lisboa')
        ->assertSee('Alterar')
        ->assertSeeInOrder(['Cimento Portland CEM II 32,5', '1 foto', 'Cabo elétrico H07V-K 3G2,5 mm²', 'Sem foto'])
        ->assertSee('aria-label="Editar material 1"', false)
        ->assertSee('aria-label="Remover material 2"', false)
        ->assertSee('Observações do pedido')
        ->assertSee('Adicionar material')
        ->assertSee('Enviar pedido · 2 materiais');
});

it('disables sending with no materials', function () {
    Livewire::test(MaterialsStep::class)
        ->assertSee('Ainda não há materiais')
        ->assertSeeHtml('disabled')
        ->call('send')
        ->assertHasErrors('items');

    expect($this->draft->refresh()->isDraft())->toBeTrue();
});

it('removes a material after confirming and renumbers the rest', function () {
    Storage::disk('public')->put('material-requests/1/a.jpg', 'x');
    $first = addItem($this->draft, ['description' => 'Primeiro', 'photo_path' => 'material-requests/1/a.jpg']);
    $second = addItem($this->draft, ['description' => 'Segundo']);

    Livewire::test(MaterialsStep::class)
        ->call('confirmRemove', $first->id)
        ->assertSet('removingId', $first->id)
        ->assertSee('Remover material?')
        ->call('remove')
        ->assertSet('removingId', null)
        ->assertDontSee('Primeiro')
        ->assertSee('1 material');

    expect(MaterialRequestItem::find($first->id))->toBeNull()
        ->and($second->refresh()->position)->toBe(1);
    Storage::disk('public')->assertMissing('material-requests/1/a.jpg');
});

it('ignores removing a material from another order', function () {
    $foreign = MaterialRequestItem::factory()->create();

    Livewire::test(MaterialsStep::class)
        ->call('confirmRemove', $foreign->id)
        ->assertSet('removingId', null)
        ->call('remove');

    expect(MaterialRequestItem::find($foreign->id))->not->toBeNull();
});

it('keeps the order notes on the draft as you type', function () {
    Livewire::test(MaterialsStep::class)->set('notes', 'Entregar até às 10h, portão lateral.');

    expect($this->draft->refresh()->notes)->toBe('Entregar até às 10h, portão lateral.');

    Livewire::test(MaterialsStep::class)->assertSet('notes', 'Entregar até às 10h, portão lateral.');
});

it('sends the order, logs the status and returns to Pedidos with a toast', function () {
    addItem($this->draft, ['description' => 'Cimento']);
    addItem($this->draft, ['description' => 'Areia']);

    Livewire::test(MaterialsStep::class)
        ->set('notes', 'Portão lateral')
        ->call('send')
        ->assertHasNoErrors()
        ->assertRedirect(route('orders.index'));

    $order = $this->draft->refresh();
    expect($order->status)->toBe(MaterialRequestStatus::Requested)
        ->and($order->reference)->toMatch('/^REQ-\d{4}-\d{4}$/')
        ->and($order->requested_at)->not->toBeNull()
        ->and($order->notes)->toBe('Portão lateral')
        ->and($order->requested_by_name)->toBe('Aníbal Lourenço')
        ->and($order->statusLogs)->toHaveCount(1)
        ->and($order->statusLogs->first()->to_status)->toBe(MaterialRequestStatus::Requested)
        ->and(session(RequestDraft::SESSION_KEY))->toBeNull()
        ->and(session('toast'))->toBe('Pedido enviado');
});

it('starts a fresh draft after sending', function () {
    addItem($this->draft);
    Livewire::test(MaterialsStep::class)->call('send');

    Livewire::test(MaterialsStep::class)->assertRedirect(route('requests.create'));
});
