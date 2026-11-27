<?php

use App\Livewire\NewRequest\ItemForm;
use App\Livewire\NewRequest\MaterialsStep;
use App\Livewire\Orders\Show;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Site;
use App\Support\RequestDraft;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');

    $site = Site::factory()->create(['name' => 'Moradia Restelo']);
    $this->draft = MaterialRequest::factory()->draft()->create(['site_id' => $site->id, 'site_name' => 'Moradia Restelo']);
    session([RequestDraft::SESSION_KEY => $this->draft->id]);
});

it('says "Material adicionado" after adding a material', function () {
    Livewire::test(ItemForm::class)
        ->set('description', 'Areia')
        ->set('quantity', '3')
        ->set('unit', 'm3')
        ->call('save');

    expect(session('toast'))->toBe('Material adicionado');
});

it('says "Alterações guardadas" after editing a material', function () {
    $item = MaterialRequestItem::factory()->for($this->draft)->create();

    Livewire::test(ItemForm::class, ['item' => $item])
        ->set('quantity', '10')
        ->call('save');

    expect(session('toast'))->toBe('Alterações guardadas');
});

it('says "Foto removida" when removing a photo', function () {
    Livewire::test(ItemForm::class)
        ->call('removePhoto')
        ->assertDispatched('toast', message: 'Foto removida');
});

it('says "Material removido" after removing a material', function () {
    $item = MaterialRequestItem::factory()->for($this->draft)->create();

    Livewire::test(MaterialsStep::class)
        ->call('confirmRemove', $item->id)
        ->call('remove')
        ->assertDispatched('toast', message: 'Material removido');
});

it('says which status an order moved to (dev tools)', function () {
    config()->set('kronos.dev_tools', true);
    $this->draft->send('Ronnie');

    Livewire::test(Show::class, ['materialRequest' => $this->draft->refresh()])
        ->call('advanceStatus')
        ->assertDispatched('toast', message: 'Estado alterado para «Em processamento»');
});

it('shows a flashed toast after the next page load', function () {
    $this->withSession(['toast' => 'Material adicionado'])
        ->get(route('requests.materials'))
        ->assertSee('Material adicionado');
});
