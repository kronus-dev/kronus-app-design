<?php

use App\Livewire\Home;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

it('greets the simulated foreman with the pt-PT date', function () {
    Carbon::setTestNow('2026-11-27 09:15');

    $this->get('/')
        ->assertOk()
        ->assertSee('Sexta, 27 de novembro · Encarregado')
        ->assertSee('Bom dia, Ronnie')
        ->assertSee('Kronos');
});

it('uses the time of day for the greeting', function (string $time, string $greeting) {
    Carbon::setTestNow("2026-11-27 {$time}");

    Livewire::test(Home::class)->assertSee("{$greeting}, Ronnie");
})->with([
    ['08:00', 'Bom dia'],
    ['15:30', 'Boa tarde'],
    ['22:10', 'Boa noite'],
]);

it('shows the two big actions and links them', function () {
    Livewire::test(Home::class)
        ->assertSee('Encomendar material')
        ->assertSee('Requisitar material para a obra')
        ->assertSee('Assiduidade')
        ->assertSee('Registar presenças da equipa')
        ->assertSeeHtml('href="'.route('requests.create').'"')
        ->assertSeeHtml('href="'.route('attendance').'"');
});

it('lists the two most recent sent orders, not drafts', function () {
    $old = MaterialRequest::factory()->delivered()->create(['requested_at' => now()->subDays(9)]);
    MaterialRequestItem::factory()->for($old)->create(['description' => 'Areia antiga']);

    $recent = MaterialRequest::factory()->requested()->create(['requested_at' => now()->subHour()]);
    MaterialRequestItem::factory()->for($recent)->create(['description' => 'Cimento novo']);

    $middle = MaterialRequest::factory()->processing()->create(['requested_at' => now()->subDays(2)]);
    MaterialRequestItem::factory()->for($middle)->create(['description' => 'Cabo do meio']);

    $draft = MaterialRequest::factory()->draft()->create();
    MaterialRequestItem::factory()->for($draft)->create(['description' => 'Rascunho escondido']);

    Livewire::test(Home::class)
        ->assertSeeInOrder(['Cimento novo', 'Cabo do meio'])
        ->assertSee('Em processamento')
        ->assertDontSee('Areia antiga')
        ->assertDontSee('Rascunho escondido');
});

it('shows an empty state without orders', function () {
    Livewire::test(Home::class)->assertSee('Ainda não fez nenhum pedido.');
});

it('marks Início as the active tab in the bottom bar', function () {
    $this->get('/')
        ->assertSee('aria-current="page"', false)
        ->assertSee('aria-label="Pedidos"', false)
        ->assertSee('aria-label="Assiduidade"', false)
        ->assertSee('aria-label="Perfil de Ronnie"', false);
});

it('shows the Assiduidade placeholder with its tab active', function () {
    $this->get(route('attendance'))
        ->assertOk()
        ->assertSee('Em breve')
        ->assertSee('aria-label="Início"', false)
        ->assertSee('aria-label="Pedidos"', false);
});

it('shows the profile placeholder for the current user', function () {
    config()->set('kronos.current_user.name', 'Marta');
    app()->forgetScopedInstances();

    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('Marta')
        ->assertSee('Encarregado');
});
