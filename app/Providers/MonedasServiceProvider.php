<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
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
use Ventas\Monedas\Infrastructure\CatalogoMonedasIcuRepository;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

/**
 * Enlaces de Monedas en el contenedor de Laravel (ARQ-006; antes RegistroMonedas con el Container propio).
 */
final class MonedasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            CatalogoMonedasRepository::class,
            fn (): CatalogoMonedasRepository => new CatalogoMonedasIcuRepository
        );
        $this->app->bind(
            ObtenerCatalogoMonedas::class,
            fn ($app): ObtenerCatalogoMonedas => new ObtenerCatalogoMonedas(
                $app->make(CatalogoMonedasRepository::class)
            )
        );
        $this->app->singleton(
            CalculadorCambioBaseMonetaria::class,
            fn (): CalculadorCambioBaseMonetaria => new CalculadorCambioBaseMonetaria
        );
        $this->app->singleton(
            MonedaRepository::class,
            fn ($app): MonedaRepository => new EloquentMonedaRepository(
                $app->make(CalculadorCambioBaseMonetaria::class)
            )
        );
        $this->app->bind(
            ListarMonedas::class,
            fn ($app): ListarMonedas => new ListarMonedas(
                $app->make(MonedaRepository::class)
            )
        );
        $this->app->bind(
            ListarMonedasActivas::class,
            fn ($app): ListarMonedasActivas => new ListarMonedasActivas(
                $app->make(MonedaRepository::class)
            )
        );
        $this->app->bind(
            ConversorMonedas::class,
            fn ($app): ConversorMonedas => new ConversorMonedas(
                $app->make(MonedaRepository::class),
                $app->make(CalculadorCambioBaseMonetaria::class)
            )
        );
        $this->app->bind(
            FormateadorMoneda::class,
            fn ($app): FormateadorMoneda => new FormateadorMoneda(
                $app->make(MonedaRepository::class)
            )
        );
        $this->app->bind(
            ObtenerContextoMonedaPrincipal::class,
            fn ($app): ObtenerContextoMonedaPrincipal => new ObtenerContextoMonedaPrincipal(
                $app->make(MonedaRepository::class)
            )
        );
        $this->app->bind(
            CrearMoneda::class,
            fn ($app): CrearMoneda => new CrearMoneda(
                $app->make(MonedaRepository::class)
            )
        );
        $this->app->bind(
            ActualizarMoneda::class,
            fn ($app): ActualizarMoneda => new ActualizarMoneda(
                $app->make(MonedaRepository::class)
            )
        );
        $this->app->bind(
            CambiarMonedaPrincipal::class,
            fn ($app): CambiarMonedaPrincipal => new CambiarMonedaPrincipal(
                $app->make(MonedaRepository::class)
            )
        );
    }
}
