<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin views: is this the read-only demo viewer? (masks customer details, shows a banner)
        View::composer(['layouts.admin', 'admin.*'], function ($view) {
            $view->with('isDemo', (bool) auth()->user()?->is_demo);
        });
    }
}
