<?php

use App\Livewire\Home;
use App\Livewire\NewRequest;
use App\Livewire\Orders;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
| Kronos Obra (no login yet: the user is simulated by App\Support\CurrentUser).
*/

Route::get('/', Home::class)->name('home');

// Built in later tasks (docs/kronos-obra/docs/tasks.md); placeholders until then.
Route::get('pedidos', Orders\Index::class)->name('orders.index');
Route::get('pedidos/novo', NewRequest\SiteStep::class)->name('requests.create');
Route::get('pedidos/novo/materiais', NewRequest\MaterialsStep::class)->name('requests.materials');
Route::get('pedidos/novo/materiais/adicionar', NewRequest\ItemForm::class)->name('requests.items.create');
Route::get('pedidos/novo/materiais/{item}/editar', NewRequest\ItemForm::class)->name('requests.items.edit');
Route::get('pedidos/{materialRequest}', fn () => view('under-construction'))->name('orders.show');

Route::view('assiduidade', 'attendance')->name('attendance');
Route::view('perfil', 'profile')->name('profile');

/*
| Starter kit account screens: kept in the codebase, not linked from the app.
*/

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
