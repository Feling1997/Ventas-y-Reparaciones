<?php

declare(strict_types=1);

namespace Ventas\Monedas\Infrastructure;

use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Application\ActualizarMoneda;
use Ventas\Monedas\Application\CambiarMonedaPrincipal;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\CrearMoneda;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ListarMonedas;
use Ventas\Monedas\Application\ListarMonedasActivas;
use Ventas\Monedas\Application\ObtenerCatalogoMonedas;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Repositorios\CatalogoMonedasRepository;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;

final class RegistroMonedas
{
    public static function registrar(Container $container): void
    {
        $container->singleton(
            CatalogoMonedasRepository::class,
            fn (): CatalogoMonedasRepository => new CatalogoMonedasIcuRepository
        );
        $container->bind(
            ObtenerCatalogoMonedas::class,
            fn (Container $container): ObtenerCatalogoMonedas => new ObtenerCatalogoMonedas(
                $container->get(CatalogoMonedasRepository::class)
            )
        );
        $container->singleton(
            CalculadorCambioBaseMonetaria::class,
            fn (): CalculadorCambioBaseMonetaria => new CalculadorCambioBaseMonetaria
        );
        $container->singleton(
            MonedaRepository::class,
            fn (Container $container): MonedaRepository => new EloquentMonedaRepository(
                $container->get(CalculadorCambioBaseMonetaria::class)
            )
        );
        $container->bind(
            ListarMonedas::class,
            fn (Container $container): ListarMonedas => new ListarMonedas(
                $container->get(MonedaRepository::class)
            )
        );
        $container->bind(
            ListarMonedasActivas::class,
            fn (Container $container): ListarMonedasActivas => new ListarMonedasActivas(
                $container->get(MonedaRepository::class)
            )
        );
        $container->bind(
            ConversorMonedas::class,
            fn (Container $container): ConversorMonedas => new ConversorMonedas(
                $container->get(MonedaRepository::class),
                $container->get(CalculadorCambioBaseMonetaria::class)
            )
        );
        $container->bind(
            FormateadorMoneda::class,
            fn (Container $container): FormateadorMoneda => new FormateadorMoneda(
                $container->get(MonedaRepository::class)
            )
        );
        $container->bind(
            ObtenerContextoMonedaPrincipal::class,
            fn (Container $container): ObtenerContextoMonedaPrincipal => new ObtenerContextoMonedaPrincipal(
                $container->get(MonedaRepository::class)
            )
        );
        $container->bind(
            CrearMoneda::class,
            fn (Container $container): CrearMoneda => new CrearMoneda(
                $container->get(MonedaRepository::class)
            )
        );
        $container->bind(
            ActualizarMoneda::class,
            fn (Container $container): ActualizarMoneda => new ActualizarMoneda(
                $container->get(MonedaRepository::class)
            )
        );
        $container->bind(
            CambiarMonedaPrincipal::class,
            fn (Container $container): CambiarMonedaPrincipal => new CambiarMonedaPrincipal(
                $container->get(MonedaRepository::class)
            )
        );
    }
}
