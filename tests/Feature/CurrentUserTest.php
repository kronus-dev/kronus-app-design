<?php

use App\Support\CurrentUser;
use Illuminate\Support\Facades\Blade;

it('simulates the foreman from config', function () {
    $user = app(CurrentUser::class);

    expect($user->name)->toBe('Aníbal Lourenço')
        ->and($user->role)->toBe('Encarregado')
        ->and($user->initials())->toBe('AL')
        ->and($user->id)->toBeNull();
});

it('can be swapped through config', function () {
    config()->set('kronos.current_user', ['id' => 7, 'name' => 'Marta Silva', 'role' => 'Encarregada']);
    app()->forgetScopedInstances();

    $user = app(CurrentUser::class);

    expect($user->name)->toBe('Marta Silva')
        ->and($user->firstName())->toBe('Marta')
        ->and($user->initials())->toBe('MS')
        ->and($user->id)->toBe(7);
});

it('is shared with every view', function () {
    expect(Blade::render('{{ $currentUser->name }} · {{ $currentUser->role }}'))
        ->toBe('Aníbal Lourenço · Encarregado');
});

it('uses one initial for a single name', function () {
    config()->set('kronos.current_user.name', 'Marta');
    app()->forgetScopedInstances();

    expect(app(CurrentUser::class)->initials())->toBe('M');
});
