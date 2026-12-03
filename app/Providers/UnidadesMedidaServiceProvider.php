<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\UnidadesMedida\Application\AsegurarUnidadMedidaDesdeFormulario;
use Ventas\UnidadesMedida\Application\BuscarUnidadMedidaPorAbreviatura;
use Ventas\UnidadesMedida\Application\BuscarUnidadMedidaPorId;
use Ventas\UnidadesMedida\Application\CrearUnidadMedidaSinDuplicar;
use Ventas\UnidadesMedida\Application\ListarUnidadesMedida;
use Ventas\UnidadesMedida\Domain\Repositorios\UnidadMedidaRepository;
use Ventas\UnidadesMedida\Infrastructure\MySQLUnidadMedidaRepository;

/**
 * Enlaces de UnidadesMedida en el contenedor de Laravel (ARQ-006; antes RegistroUnidadesMedida con el Container propio).
 */
final class UnidadesMedidaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(UnidadMedidaRepository::class, fn ($app): UnidadMedidaRepository => new MySQLUnidadMedidaRepository($app->make(PDO::class)));

        $this->app->bind(ListarUnidadesMedida::class, fn ($app): ListarUnidadesMedida => new ListarUnidadesMedida($app->make(UnidadMedidaRepository::class)));

        $this->app->bind(BuscarUnidadMedidaPorId::class, fn ($app): BuscarUnidadMedidaPorId => new BuscarUnidadMedidaPorId($app->make(UnidadMedidaRepository::class)));

        $this->app->bind(BuscarUnidadMedidaPorAbreviatura::class, fn ($app): BuscarUnidadMedidaPorAbreviatura => new BuscarUnidadMedidaPorAbreviatura($app->make(UnidadMedidaRepository::class)));

        $this->app->bind(CrearUnidadMedidaSinDuplicar::class, fn ($app): CrearUnidadMedidaSinDuplicar => new CrearUnidadMedidaSinDuplicar($app->make(UnidadMedidaRepository::class)));

        $this->app->bind(AsegurarUnidadMedidaDesdeFormulario::class, fn ($app): AsegurarUnidadMedidaDesdeFormulario => new AsegurarUnidadMedidaDesdeFormulario($app->make(UnidadMedidaRepository::class)));
    }
}
