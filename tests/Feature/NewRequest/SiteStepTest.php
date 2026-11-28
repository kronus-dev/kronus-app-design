<?php

use App\Livewire\NewRequest\SiteStep;
use App\Models\MaterialRequest;
use App\Models\Site;
use App\Support\RequestDraft;
use Livewire\Livewire;

it('shows step 1 with the requester and active sites only', function () {
    Site::factory()->create(['name' => 'Moradia Restelo']);
    Site::factory()->create(['name' => 'Hotel Avenida']);
    Site::factory()->inactive()->create(['name' => 'Obra Fechada']);

    $this->get(route('requests.create'))
        ->assertOk()
        ->assertSee('Novo pedido de material')
        ->assertSee('Passo 1 de 2 · Obra')
        ->assertSee('Pedido por')
        ->assertSee('Aníbal')
        ->assertSee('Moradia Restelo')
        ->assertSee('Hotel Avenida')
        ->assertDontSee('Obra Fechada')
        ->assertSee('Seguinte: materiais');
});

it('prefills the address from the chosen site', function () {
    Site::factory()->create(['name' => 'A primeira']);
    $site = Site::factory()->create(['name' => 'B segunda', 'address' => 'Rua dos Jerónimos 12, 1400-211 Lisboa']);

    Livewire::test(SiteStep::class)
        ->set('siteId', $site->id)
        ->assertSet('deliveryAddress', 'Rua dos Jerónimos 12, 1400-211 Lisboa');
});

it('preselects the site of the last order, else the first site', function () {
    $first = Site::factory()->create(['name' => 'A primeira']);
    $used = Site::factory()->create(['name' => 'B usada']);

    Livewire::test(SiteStep::class)->assertSet('siteId', $first->id)->assertSet('deliveryAddress', $first->address);

    MaterialRequest::factory()->requested()->create(['site_id' => $used->id]);

    Livewire::test(SiteStep::class)->assertSet('siteId', $used->id)->assertSet('deliveryAddress', $used->address);
});

it('validates site and address in pt-PT', function () {
    Site::factory()->count(2)->create();

    Livewire::test(SiteStep::class)
        ->set('siteId', null)
        ->set('deliveryAddress', '   ')
        ->call('next')
        ->assertHasErrors(['siteId' => 'required', 'deliveryAddress' => 'required'])
        ->assertSee('Escolha a obra.')
        ->assertSee('Indique a morada de entrega.');

    expect(MaterialRequest::count())->toBe(0);
});

it('rejects an inactive site', function () {
    Site::factory()->count(2)->create();
    $closed = Site::factory()->inactive()->create();

    Livewire::test(SiteStep::class)
        ->set('siteId', $closed->id)
        ->set('deliveryAddress', 'Outro sítio')
        ->call('next')
        ->assertHasErrors(['siteId' => 'exists']);
});

it('saves a draft with an edited address and goes to step 2', function () {
    $site = Site::factory()->create(['name' => 'Hotel Avenida']);
    Site::factory()->create();

    Livewire::test(SiteStep::class)
        ->set('siteId', $site->id)
        ->set('deliveryAddress', '  Armazém, Rua Nova 1  ')
        ->call('next')
        ->assertRedirect(route('requests.materials'));

    $draft = app(RequestDraft::class)->current();
    expect($draft)->not->toBeNull()
        ->and($draft->isDraft())->toBeTrue()
        ->and($draft->site_id)->toBe($site->id)
        ->and($draft->site_name)->toBe('Hotel Avenida')
        ->and($draft->delivery_address)->toBe('Armazém, Rua Nova 1')
        ->and($draft->requested_by_name)->toBe('Aníbal Lourenço');
});

it('keeps the draft when coming back to step 1', function () {
    $sites = Site::factory()->count(2)->create();
    $draft = MaterialRequest::factory()->draft()->create([
        'site_id' => $sites[1]->id,
        'delivery_address' => 'Morada corrigida',
    ]);
    session([RequestDraft::SESSION_KEY => $draft->id]);

    Livewire::test(SiteStep::class)
        ->assertSet('siteId', $sites[1]->id)
        ->assertSet('deliveryAddress', 'Morada corrigida')
        ->set('siteId', $sites[0]->id)
        ->call('next');

    expect(MaterialRequest::count())->toBe(1)
        ->and($draft->refresh()->site_id)->toBe($sites[0]->id);
});
