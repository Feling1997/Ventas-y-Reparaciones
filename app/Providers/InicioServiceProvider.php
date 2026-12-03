<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ventas\Inicio\Domain\Repositorios\ResumenInicioRepository;
use Ventas\Inicio\Infrastructure\ResumenInicioExistenteRepository;

final class InicioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResumenInicioRepository::class, ResumenInicioExistenteRepository::class);
    }
}
