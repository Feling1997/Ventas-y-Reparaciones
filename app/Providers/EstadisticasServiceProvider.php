<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Estadisticas\Application\ConsultarEstadisticas;
use Ventas\Estadisticas\Domain\Repositorios\EstadisticasRepository;
use Ventas\Estadisticas\Infrastructure\MySQLEstadisticasRepository;
use Ventas\Monedas\Application\FormateadorMoneda;

/**
 * Enlaces de Estadisticas en el contenedor de Laravel (ARQ-006; antes RegistroEstadisticas con el Container propio).
 */
final class EstadisticasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            EstadisticasRepository::class,
            fn ($app): EstadisticasRepository => new MySQLEstadisticasRepository(
                $app->make(PDO::class)
            )
        );
        $this->app->bind(
            ConsultarEstadisticas::class,
            fn ($app): ConsultarEstadisticas => new ConsultarEstadisticas(
                $app->make(EstadisticasRepository::class),
                $app->make(FormateadorMoneda::class)
            )
        );
    }
}
