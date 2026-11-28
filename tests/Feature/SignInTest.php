<?php

use App\Livewire\SignIn;
use App\Support\SignInSession;
use Livewire\Livewire;

beforeEach(function () {
    session()->forget([SignInSession::SIGNED_IN, SignInSession::PHONE]);
});

it('sends people who have not signed in to the splash', function (string $route) {
    $this->get(route($route))->assertRedirect(route('signin'));
})->with(['home', 'orders.index', 'requests.create', 'attendance', 'profile']);

it('shows the Kronos splash asking for the mobile number', function () {
    $this->get(route('signin'))
        ->assertOk()
        ->assertSee('Kronos')
        ->assertSee('Por favor, insira o seu número de telemóvel')
        ->assertSee('Número de telemóvel')
        ->assertSee('Entrar')
        ->assertSee('Olá, <span class="text-k-mint">Aníbal</span>', false);
});

it('lets any mobile number in and goes to the home screen', function (string $typed, string $stored) {
    Livewire::test(SignIn::class)
        ->set('phone', $typed)
        ->call('signIn')
        ->assertReturned(['url' => route('home')]);

    expect(session(SignInSession::SIGNED_IN))->toBeTrue()
        ->and(session(SignInSession::PHONE))->toBe($stored);
})->with([
    ['912345678', '912345678'],
    ['912 345 678', '912345678'],
    ['+351 912 345 678', '912345678'],
    ['00351912345678', '912345678'],
]);

it('asks for a number when the field is empty or too short', function (string $typed, string $message) {
    Livewire::test(SignIn::class)
        ->set('phone', $typed)
        ->call('signIn')
        ->assertReturned(['error' => $message]);

    expect(session(SignInSession::SIGNED_IN))->toBeNull();
})->with([
    ['', 'Insira o seu número de telemóvel.'],
    ['12 34', 'O número tem de ter pelo menos 9 algarismos.'],
]);

it('continues to the screen that was asked for', function () {
    $this->get(route('orders.index'))->assertRedirect(route('signin'));

    Livewire::test(SignIn::class)
        ->set('phone', '912345678')
        ->call('signIn')
        ->assertReturned(['url' => route('orders.index')]);
});

it('greets the user on the next screen, once', function () {
    // As if flashed by the sign-in request that just ended.
    session([SignInSession::SIGNED_IN => true]);
    session()->flash(SignInSession::INTRO, true);
    session()->ageFlashData();

    $this->get(route('home'))->assertSee('k-intro', false);

    $this->get(route('home'))->assertDontSee('k-intro', false);
});

it('skips the splash when already signed in', function () {
    session([SignInSession::SIGNED_IN => true]);

    Livewire::test(SignIn::class)->assertRedirect(route('home'));
});

it('shows the number on the profile and signs out', function () {
    $this->withSession([SignInSession::SIGNED_IN => true, SignInSession::PHONE => '912345678'])
        ->get(route('profile'))
        ->assertSee('912 345 678')
        ->assertSee('Terminar sessão');

    $this->post(route('signout'))->assertRedirect(route('signin'));

    $this->get(route('home'))->assertRedirect(route('signin'));
});
