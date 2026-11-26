<?php

declare(strict_types=1);

namespace Ventas\Estadisticas\Infrastructure;

use PDO;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Estadisticas\Application\ConsultarEstadisticas;
use Ventas\Estadisticas\Domain\Repositorios\EstadisticasRepository;
use Ventas\Monedas\Application\FormateadorMoneda;

final class RegistroEstadisticas
{
    public static function registrar(Container $container): void
    {
        $container->singleton(
            EstadisticasRepository::class,
            fn (Container $container): EstadisticasRepository => new MySQLEstadisticasRepository(
                $container->get(PDO::class)
            )
        );
        $container->bind(
            ConsultarEstadisticas::class,
            fn (Container $container): ConsultarEstadisticas => new ConsultarEstadisticas(
                $container->get(EstadisticasRepository::class),
                $container->get(FormateadorMoneda::class)
            )
        );
    }
}
