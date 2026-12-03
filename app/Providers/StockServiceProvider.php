<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;
use Ventas\Stock\Application\ActualizarStock;
use Ventas\Stock\Application\AlertasStockBajo;
use Ventas\Stock\Application\BuscarStockPorId;
use Ventas\Stock\Application\ContarProductosAsociadosStock;
use Ventas\Stock\Application\CrearStock;
use Ventas\Stock\Application\CrearStockRetornandoId;
use Ventas\Stock\Application\EliminarStock;
use Ventas\Stock\Application\EstaAsociadoAProductosStock;
use Ventas\Stock\Application\ListarFaltantes;
use Ventas\Stock\Application\ListarStock;
use Ventas\Stock\Application\ListarStockGeneral;
use Ventas\Stock\Application\MarcarAlertaLeida;
use Ventas\Stock\Application\ObtenerStockActivo;
use Ventas\Stock\Application\ObtenerStockPorProducto;
use Ventas\Stock\Application\ResumenAlertasStockBajo;
use Ventas\Stock\Application\SumarCantidadStock;
use Ventas\Stock\Domain\Repositorios\DescuentoStockVentaRepository;
use Ventas\Stock\Domain\Repositorios\StockRepository;
use Ventas\Stock\Infrastructure\MySQLDescuentoStockVentaRepository;
use Ventas\Stock\Infrastructure\MySQLStockRepository;

/**
 * Enlaces de Stock en el contenedor de Laravel (ARQ-006; antes RegistroStock con el Container propio).
 */
final class StockServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // ARQ-005: contrato de Catálogo para descontar stock desde Ventas.
        $this->app->bind(DescuentoStockVentaRepository::class, fn ($app): DescuentoStockVentaRepository => new MySQLDescuentoStockVentaRepository($app->make(PDO::class)));

        $this->app->singleton(StockRepository::class, fn ($app): StockRepository => new MySQLStockRepository(
            $app->make(PDO::class),
            $app->make(CalculadorCambioBaseMonetaria::class)
        ));

        $this->app->bind(ListarStock::class, fn ($app): ListarStock => new ListarStock($app->make(StockRepository::class)));

        $this->app->bind(ListarStockGeneral::class, fn ($app): ListarStockGeneral => new ListarStockGeneral($app->make(StockRepository::class)));

        $this->app->bind(BuscarStockPorId::class, fn ($app): BuscarStockPorId => new BuscarStockPorId($app->make(StockRepository::class)));

        $this->app->bind(CrearStock::class, fn ($app): CrearStock => new CrearStock($app->make(StockRepository::class)));

        $this->app->bind(CrearStockRetornandoId::class, fn ($app): CrearStockRetornandoId => new CrearStockRetornandoId($app->make(StockRepository::class)));

        $this->app->bind(ActualizarStock::class, fn ($app): ActualizarStock => new ActualizarStock($app->make(StockRepository::class)));

        $this->app->bind(SumarCantidadStock::class, fn ($app): SumarCantidadStock => new SumarCantidadStock($app->make(StockRepository::class)));

        $this->app->bind(ContarProductosAsociadosStock::class, fn ($app): ContarProductosAsociadosStock => new ContarProductosAsociadosStock($app->make(StockRepository::class)));

        $this->app->bind(EstaAsociadoAProductosStock::class, fn ($app): EstaAsociadoAProductosStock => new EstaAsociadoAProductosStock($app->make(StockRepository::class)));

        $this->app->bind(EliminarStock::class, fn ($app): EliminarStock => new EliminarStock($app->make(StockRepository::class)));

        $this->app->bind(AlertasStockBajo::class, fn ($app): AlertasStockBajo => new AlertasStockBajo($app->make(StockRepository::class)));

        $this->app->bind(ResumenAlertasStockBajo::class, fn ($app): ResumenAlertasStockBajo => new ResumenAlertasStockBajo($app->make(StockRepository::class)));

        $this->app->bind(MarcarAlertaLeida::class, fn ($app): MarcarAlertaLeida => new MarcarAlertaLeida($app->make(StockRepository::class)));

        $this->app->bind(ListarFaltantes::class, fn ($app): ListarFaltantes => new ListarFaltantes($app->make(StockRepository::class)));

        $this->app->bind(ObtenerStockActivo::class, fn ($app): ObtenerStockActivo => new ObtenerStockActivo($app->make(StockRepository::class)));

        $this->app->bind(ObtenerStockPorProducto::class, fn ($app): ObtenerStockPorProducto => new ObtenerStockPorProducto($app->make(StockRepository::class)));
    }
}
