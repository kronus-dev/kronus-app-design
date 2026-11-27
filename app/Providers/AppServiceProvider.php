<?php

namespace App\Providers;

use App\Support\CurrentUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One place to swap the simulated foreman for the authenticated user later.
        $this->app->scoped(CurrentUser::class, fn () => CurrentUser::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        View::composer('*', function ($view) {
            $view->with('currentUser', $this->app->make(CurrentUser::class));
        });
    }
}
