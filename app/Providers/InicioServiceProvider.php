<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Inicio\Domain\Repositorios\ResumenInicioRepository;
use Ventas\Inicio\Infrastructure\ResumenInicioExistenteRepository;
use Ventas\Monedas\Application\FormateadorMoneda;

final class InicioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResumenInicioRepository::class, ResumenInicioExistenteRepository::class);
        $this->app->bind(FormateadorMoneda::class, fn ($app): FormateadorMoneda => $app->make(Container::class)->get(FormateadorMoneda::class));
    }
}
