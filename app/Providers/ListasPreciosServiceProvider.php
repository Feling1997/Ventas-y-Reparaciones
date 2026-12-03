<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\ListasPrecios\Application\ActualizarListaPrecio;
use Ventas\ListasPrecios\Application\BuscarListaPrecioPorId;
use Ventas\ListasPrecios\Application\CrearListaPrecio;
use Ventas\ListasPrecios\Application\EliminarListaPrecio;
use Ventas\ListasPrecios\Application\EsListaBase;
use Ventas\ListasPrecios\Application\EsListaCosto;
use Ventas\ListasPrecios\Application\EsListaPublico;
use Ventas\ListasPrecios\Application\GuardarPrecioProducto;
use Ventas\ListasPrecios\Application\GuardarPrecioProductoOrigen;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Application\ListarProductosParaExportar;
use Ventas\ListasPrecios\Application\ObtenerHistorialPrecios;
use Ventas\ListasPrecios\Application\ObtenerListaPrecioPredeterminada;
use Ventas\ListasPrecios\Application\ObtenerPrecioProducto;
use Ventas\ListasPrecios\Application\ObtenerPrecioProductoCargado;
use Ventas\ListasPrecios\Application\ObtenerPrecioProductoCompleto;
use Ventas\ListasPrecios\Domain\Repositorios\ListaPrecioRepository;
use Ventas\ListasPrecios\Infrastructure\MySQLListaPrecioRepository;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;

/**
 * Enlaces de ListasPrecios en el contenedor de Laravel (ARQ-006; antes RegistroListasPrecios con el Container propio).
 */
final class ListasPreciosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ListaPrecioRepository::class, fn ($app): ListaPrecioRepository => new MySQLListaPrecioRepository($app->make(PDO::class)));

        $this->app->bind(ListarListasPrecios::class, fn ($app): ListarListasPrecios => new ListarListasPrecios($app->make(ListaPrecioRepository::class)));

        $this->app->bind(BuscarListaPrecioPorId::class, fn ($app): BuscarListaPrecioPorId => new BuscarListaPrecioPorId($app->make(ListaPrecioRepository::class)));

        $this->app->bind(ObtenerListaPrecioPredeterminada::class, fn ($app): ObtenerListaPrecioPredeterminada => new ObtenerListaPrecioPredeterminada($app->make(ListaPrecioRepository::class)));

        $this->app->bind(EsListaCosto::class, fn (): EsListaCosto => new EsListaCosto());

        $this->app->bind(EsListaPublico::class, fn (): EsListaPublico => new EsListaPublico());

        $this->app->bind(EsListaBase::class, fn ($app): EsListaBase => new EsListaBase($app->make(ListaPrecioRepository::class)));

        $this->app->bind(CrearListaPrecio::class, fn ($app): CrearListaPrecio => new CrearListaPrecio($app->make(ListaPrecioRepository::class)));

        $this->app->bind(ActualizarListaPrecio::class, fn ($app): ActualizarListaPrecio => new ActualizarListaPrecio($app->make(ListaPrecioRepository::class)));

        $this->app->bind(EliminarListaPrecio::class, fn ($app): EliminarListaPrecio => new EliminarListaPrecio($app->make(ListaPrecioRepository::class)));

        $this->app->bind(ObtenerPrecioProducto::class, fn ($app): ObtenerPrecioProducto => new ObtenerPrecioProducto($app->make(ListaPrecioRepository::class)));

        $this->app->bind(ObtenerPrecioProductoCargado::class, fn ($app): ObtenerPrecioProductoCargado => new ObtenerPrecioProductoCargado($app->make(ListaPrecioRepository::class)));

        $this->app->bind(ObtenerPrecioProductoCompleto::class, fn ($app): ObtenerPrecioProductoCompleto => new ObtenerPrecioProductoCompleto($app->make(ListaPrecioRepository::class)));

        $this->app->bind(GuardarPrecioProducto::class, fn ($app): GuardarPrecioProducto => new GuardarPrecioProducto(
            $app->make(ListaPrecioRepository::class),
            $app->make(ObtenerContextoMonedaPrincipal::class)
        ));

        $this->app->bind(GuardarPrecioProductoOrigen::class, fn ($app): GuardarPrecioProductoOrigen => new GuardarPrecioProductoOrigen(
            $app->make(ListaPrecioRepository::class),
            $app->make(ObtenerContextoMonedaPrincipal::class)
        ));

        $this->app->bind(ListarProductosParaExportar::class, fn ($app): ListarProductosParaExportar => new ListarProductosParaExportar($app->make(ListaPrecioRepository::class)));

        $this->app->bind(ObtenerHistorialPrecios::class, fn ($app): ObtenerHistorialPrecios => new ObtenerHistorialPrecios($app->make(ListaPrecioRepository::class)));
    }
}
