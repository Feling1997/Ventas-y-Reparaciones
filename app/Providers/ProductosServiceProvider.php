<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Productos\Application\ActualizarProducto;
use Ventas\Productos\Application\BuscarProductoFormularioPorId;
use Ventas\Productos\Application\BuscarProductoPorCodigoBarras;
use Ventas\Productos\Application\BuscarProductoPorCodigoOPLU;
use Ventas\Productos\Application\BuscarProductoPorId;
use Ventas\Productos\Application\BuscarProductosParaVenta;
use Ventas\Productos\Application\CalcularPrecioFinalProducto;
use Ventas\Productos\Application\CrearProducto;
use Ventas\Productos\Application\CrearProductoRetornandoId;
use Ventas\Productos\Application\EliminarProducto;
use Ventas\Productos\Application\EliminarProductoNoVendido;
use Ventas\Productos\Application\EliminarProductosNoVendidos;
use Ventas\Productos\Application\ListarProductos;
use Ventas\Productos\Application\ListarProductosParaExportar;
use Ventas\Productos\Application\ListarProductosPorStock;
use Ventas\Productos\Application\ListarProductosVista;
use Ventas\Productos\Application\ObtenerPrecioCostoStockProducto;
use Ventas\Productos\Application\ObtenerPreciosProducto;
use Ventas\Productos\Application\ObtenerProductoParaVenta;
use Ventas\Productos\Application\PuedeEliminarProducto;
use Ventas\Productos\Application\VerificarStockProducto;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;
use Ventas\Productos\Domain\Repositorios\ProductoRepository;
use Ventas\Productos\Domain\Repositorios\RecalculoPreciosMonedaRepository;
use Ventas\Productos\Infrastructure\LaravelRecalculoPreciosMonedaRepository;
use Ventas\Productos\Infrastructure\MySQLProductoRepository;

/**
 * Enlaces de Productos en el contenedor de Laravel (ARQ-006; antes RegistroProductos con el Container propio).
 */
final class ProductosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // ARQ-005: contrato de Catálogo para el recálculo de precios que pide Monedas.
        $this->app->bind(RecalculoPreciosMonedaRepository::class, fn ($app): RecalculoPreciosMonedaRepository => new LaravelRecalculoPreciosMonedaRepository($app->make(CalculadorCambioBaseMonetaria::class)));

        $this->app->singleton(ProductoRepository::class, fn ($app): ProductoRepository => new MySQLProductoRepository($app->make(PDO::class)));

        $this->app->bind(ListarProductos::class, fn ($app): ListarProductos => new ListarProductos($app->make(ProductoRepository::class)));

        $this->app->bind(BuscarProductoPorId::class, fn ($app): BuscarProductoPorId => new BuscarProductoPorId($app->make(ProductoRepository::class)));

        $this->app->bind(BuscarProductoFormularioPorId::class, fn ($app): BuscarProductoFormularioPorId => new BuscarProductoFormularioPorId($app->make(ProductoRepository::class)));

        $this->app->bind(ListarProductosVista::class, fn ($app): ListarProductosVista => new ListarProductosVista($app->make(ProductoRepository::class)));

        $this->app->bind(ListarProductosPorStock::class, fn ($app): ListarProductosPorStock => new ListarProductosPorStock($app->make(ProductoRepository::class)));

        $this->app->bind(BuscarProductosParaVenta::class, fn ($app): BuscarProductosParaVenta => new BuscarProductosParaVenta($app->make(ProductoRepository::class)));

        $this->app->bind(ObtenerProductoParaVenta::class, fn ($app): ObtenerProductoParaVenta => new ObtenerProductoParaVenta($app->make(ProductoRepository::class)));

        $this->app->bind(ObtenerPreciosProducto::class, fn ($app): ObtenerPreciosProducto => new ObtenerPreciosProducto($app->make(ProductoRepository::class)));

        $this->app->bind(BuscarProductoPorCodigoOPLU::class, fn ($app): BuscarProductoPorCodigoOPLU => new BuscarProductoPorCodigoOPLU($app->make(ProductoRepository::class)));

        $this->app->bind(BuscarProductoPorCodigoBarras::class, fn ($app): BuscarProductoPorCodigoBarras => new BuscarProductoPorCodigoBarras($app->make(ProductoRepository::class)));

        $this->app->bind(VerificarStockProducto::class, fn ($app): VerificarStockProducto => new VerificarStockProducto($app->make(ProductoRepository::class)));

        $this->app->bind(ObtenerPrecioCostoStockProducto::class, fn ($app): ObtenerPrecioCostoStockProducto => new ObtenerPrecioCostoStockProducto($app->make(ProductoRepository::class)));

        $this->app->bind(CalcularPrecioFinalProducto::class, fn ($app): CalcularPrecioFinalProducto => new CalcularPrecioFinalProducto($app->make(ProductoRepository::class)));

        $this->app->bind(CrearProducto::class, fn ($app): CrearProducto => new CrearProducto($app->make(ProductoRepository::class)));

        $this->app->bind(CrearProductoRetornandoId::class, fn ($app): CrearProductoRetornandoId => new CrearProductoRetornandoId($app->make(ProductoRepository::class)));

        $this->app->bind(ActualizarProducto::class, fn ($app): ActualizarProducto => new ActualizarProducto($app->make(ProductoRepository::class)));

        $this->app->bind(PuedeEliminarProducto::class, fn ($app): PuedeEliminarProducto => new PuedeEliminarProducto($app->make(ProductoRepository::class)));

        $this->app->bind(EliminarProducto::class, fn ($app): EliminarProducto => new EliminarProducto($app->make(ProductoRepository::class)));

        $this->app->bind(EliminarProductoNoVendido::class, fn ($app): EliminarProductoNoVendido => new EliminarProductoNoVendido($app->make(ProductoRepository::class)));

        $this->app->bind(ListarProductosParaExportar::class, fn ($app): ListarProductosParaExportar => new ListarProductosParaExportar($app->make(ProductoRepository::class)));

        $this->app->bind(EliminarProductosNoVendidos::class, fn ($app): EliminarProductosNoVendidos => new EliminarProductosNoVendidos($app->make(ProductoRepository::class)));
    }
}
