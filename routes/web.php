<?php

use App\Http\Middleware\EnsureSignedIn;
use App\Livewire\Home;
use App\Livewire\NewRequest;
use App\Livewire\Orders;
use App\Livewire\SignIn;
use App\Support\SignInSession;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
| Kronos Obra. Sign-in is simulated (any mobile number, see App\Support\SignInSession);
| the user is App\Support\CurrentUser.
*/

Route::get('entrar', SignIn::class)->name('signin');
Route::post('sair', function (SignInSession $signIn) {
    $signIn->signOut();

    return redirect()->route('signin');
})->name('signout');

Route::middleware(EnsureSignedIn::class)->group(function () {
    Route::get('/', Home::class)->name('home');

    Route::get('pedidos', Orders\Index::class)->name('orders.index');
    Route::get('pedidos/novo', NewRequest\SiteStep::class)->name('requests.create');
    Route::get('pedidos/novo/materiais', NewRequest\MaterialsStep::class)->name('requests.materials');
    Route::get('pedidos/novo/materiais/adicionar', NewRequest\ItemForm::class)->name('requests.items.create');
    Route::get('pedidos/novo/materiais/{item}/editar', NewRequest\ItemForm::class)->name('requests.items.edit');
    Route::get('pedidos/{materialRequest}', Orders\Show::class)->whereNumber('materialRequest')->name('orders.show');

    Route::view('assiduidade', 'attendance')->name('attendance');
    Route::view('perfil', 'profile')->name('profile');
});

/*
| Starter kit account screens: kept in the codebase, not linked from the app,
| and switched off in production so the shared link has no sign-up page.
*/

if (! app()->isProduction()) {
    Route::view('dashboard', 'dashboard')
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    Route::middleware(['auth'])->group(function () {
        Route::redirect('settings', 'settings/profile');

        Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
        Volt::route('settings/password', 'settings.password')->name('settings.password');
        Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
    });

    require __DIR__.'/auth.php';
}
