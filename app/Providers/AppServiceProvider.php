<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Expedition;
use App\Observers\ExpeditionObserver;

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
        Expedition::observe(ExpeditionObserver::class);
    }
}
