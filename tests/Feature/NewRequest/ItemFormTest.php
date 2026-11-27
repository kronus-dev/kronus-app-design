<?php

use App\Enums\MaterialUnit;
use App\Livewire\NewRequest\ItemForm;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Site;
use App\Support\RequestDraft;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');

    $this->site = Site::factory()->create(['name' => 'Moradia Restelo']);
    $this->draft = MaterialRequest::factory()->draft()->create(['site_id' => $this->site->id, 'site_name' => 'Moradia Restelo']);
    session([RequestDraft::SESSION_KEY => $this->draft->id]);
});

it('sends you to step 1 when there is no draft', function () {
    session()->forget(RequestDraft::SESSION_KEY);

    Livewire::test(ItemForm::class)->assertRedirect(route('requests.create'));
});

it('shows the add form with the next material number and site', function () {
    MaterialRequestItem::factory()->for($this->draft)->create(['position' => 1]);
    MaterialRequestItem::factory()->for($this->draft)->create(['position' => 2]);

    $this->get(route('requests.items.create'))
        ->assertOk()
        ->assertSee('Adicionar material')
        ->assertSee('Material 3 · Moradia Restelo')
        ->assertSeeInOrder(['Quantidade', 'Unidade', 'Tipo de material', 'Fotografia'])
        ->assertSee('Inclua marca, medida ou referência, se souber.')
        ->assertSee('Tirar foto')
        ->assertSee('capture="environment"', false)
        ->assertSee('Galeria')
        ->assertSee('Adicionar ao pedido')
        ->assertSee('sacos')
        ->assertSee('m²');
});

it('validates required fields with pt-PT messages', function () {
    Livewire::test(ItemForm::class)
        ->call('save')
        ->assertHasErrors(['description' => 'required', 'quantity' => 'required', 'unit' => 'required'])
        ->assertSee('Descreva o material.')
        ->assertSee('Indique a quantidade.')
        ->assertSee('Escolha a unidade.');
});

it('rejects zero and non-numeric quantities', function (string $quantity, string $message) {
    Livewire::test(ItemForm::class)
        ->set('description', 'Areia')
        ->set('unit', 'm3')
        ->set('quantity', $quantity)
        ->call('save')
        ->assertHasErrors('quantity')
        ->assertSee($message);
})->with([
    ['0', 'A quantidade tem de ser maior que zero.'],
    ['muito', 'A quantidade tem de ser um número.'],
]);

it('adds a material with a decimal comma and returns to step 2', function () {
    Livewire::test(ItemForm::class)
        ->set('description', '  Areia lavada 0/4  ')
        ->set('quantity', '2,5')
        ->set('unit', 'm3')
        ->set('notes', 'Igual à última')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('requests.materials'));

    $item = $this->draft->items()->sole();
    expect($item->description)->toBe('Areia lavada 0/4')
        ->and((float) $item->quantity)->toBe(2.5)
        ->and($item->unit)->toBe(MaterialUnit::CubicMetre)
        ->and($item->notes)->toBe('Igual à última')
        ->and($item->position)->toBe(1)
        ->and($item->photo_path)->toBeNull();
});

it('stores a resized photo on the public disk under the order folder', function () {
    Livewire::test(ItemForm::class)
        ->set('description', 'Bloco térmico')
        ->set('quantity', '400')
        ->set('unit', 'un')
        ->set('photo', UploadedFile::fake()->image('obra.png', 3000, 2000))
        ->call('save')
        ->assertHasNoErrors();

    $path = $this->draft->items()->sole()->photo_path;
    expect($path)->toStartWith("material-requests/{$this->draft->id}/")->toEndWith('.jpg');
    Storage::disk('public')->assertExists($path);

    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
    expect($width)->toBe(1600)->and($height)->toBe(1067);
});

it('accepts images only, up to 10 MB', function () {
    Livewire::test(ItemForm::class)
        ->set('photo', UploadedFile::fake()->create('lista.pdf', 100, 'application/pdf'))
        ->assertHasErrors(['photo' => 'image'])
        ->set('photo', UploadedFile::fake()->image('grande.jpg')->size(11000))
        ->assertHasErrors('photo');
});

it('edits a material, keeping position and replacing the photo', function () {
    Storage::disk('public')->put("material-requests/{$this->draft->id}/old.jpg", 'x');
    $item = MaterialRequestItem::factory()->for($this->draft)->create([
        'position' => 1,
        'description' => 'Cimento',
        'quantity' => 1200,
        'unit' => MaterialUnit::Kilogram,
        'photo_path' => "material-requests/{$this->draft->id}/old.jpg",
    ]);

    Livewire::test(ItemForm::class, ['item' => $item])
        ->assertSet('description', 'Cimento')
        ->assertSet('quantity', '1200')
        ->assertSet('unit', 'kg')
        ->assertSee('Guardar alterações')
        ->assertSee('Material 1 · Moradia Restelo')
        ->set('quantity', '1500')
        ->set('photo', UploadedFile::fake()->image('nova.jpg'))
        ->call('save')
        ->assertRedirect(route('requests.materials'));

    $item->refresh();
    expect((float) $item->quantity)->toBe(1500.0)
        ->and($item->position)->toBe(1)
        ->and($item->photo_path)->not->toBe("material-requests/{$this->draft->id}/old.jpg");
    Storage::disk('public')->assertMissing("material-requests/{$this->draft->id}/old.jpg");
    Storage::disk('public')->assertExists($item->photo_path);
});

it('removes an existing photo', function () {
    Storage::disk('public')->put('material-requests/x/old.jpg', 'x');
    $item = MaterialRequestItem::factory()->for($this->draft)->create(['photo_path' => 'material-requests/x/old.jpg']);

    Livewire::test(ItemForm::class, ['item' => $item])
        ->call('removePhoto')
        ->call('save');

    expect($item->refresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing('material-requests/x/old.jpg');
});

it('cannot edit a material from another order', function () {
    $other = MaterialRequestItem::factory()->create();

    $this->get(route('requests.items.edit', $other))->assertNotFound();
});
