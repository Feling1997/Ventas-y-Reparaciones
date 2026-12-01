<?php

namespace App\Providers;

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
        // El sistema está en castellano: los mensajes de validación salen de lang/es (campos obligatorios en rojo).
        app()->setLocale('es');
    }
}
