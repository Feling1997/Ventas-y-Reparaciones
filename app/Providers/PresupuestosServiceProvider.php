<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Configuracion\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Presupuestos\Application\BuscarPresupuestoPorId;
use Ventas\Presupuestos\Application\CrearPresupuestoDesdeCarrito;
use Ventas\Presupuestos\Application\GenerarPdfPresupuesto;
use Ventas\Presupuestos\Application\ListarPresupuestosVista;
use Ventas\Presupuestos\Application\ObtenerArchivoPdfPresupuesto;
use Ventas\Presupuestos\Application\ObtenerDetallePresupuesto;
use Ventas\Presupuestos\Application\RenderizarTicketPresupuesto;
use Ventas\Presupuestos\Domain\Repositorios\ComprobantePresupuestoRepository;
use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;
use Ventas\Presupuestos\Infrastructure\HtmlPdfPresupuestoRepository;
use Ventas\Presupuestos\Infrastructure\MySQLPresupuestoRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

/**
 * Enlaces de Presupuestos en el contenedor de Laravel (ARQ-006; antes RegistroPresupuestos con el Container propio).
 */
final class PresupuestosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PresupuestoRepository::class, fn ($app): PresupuestoRepository => new MySQLPresupuestoRepository(
            $app->make(PDO::class),
            $app->make(CalculadoraImportesVenta::class)
        ));

        if (! $this->app->bound(ConfiguracionRepository::class)) {
            $this->app->register(ConfiguracionServiceProvider::class);
        }

        $this->app->singleton(ComprobantePresupuestoRepository::class, fn ($app): ComprobantePresupuestoRepository => new HtmlPdfPresupuestoRepository(
            $app->make(ConfiguracionRepository::class),
            new FormatoImpresionComprobante,
            $app->make(FormateadorMoneda::class)
        ));

        $this->app->bind(CrearPresupuestoDesdeCarrito::class, fn ($app): CrearPresupuestoDesdeCarrito => new CrearPresupuestoDesdeCarrito(
            $app->make(PresupuestoRepository::class),
            $app->make(CarritoVentaRepository::class),
            $app->make(ObtenerContextoMonedaPrincipal::class)
        ));

        $this->app->bind(BuscarPresupuestoPorId::class, fn ($app): BuscarPresupuestoPorId => new BuscarPresupuestoPorId($app->make(PresupuestoRepository::class)));

        $this->app->bind(ListarPresupuestosVista::class, fn ($app): ListarPresupuestosVista => new ListarPresupuestosVista(
            $app->make(PresupuestoRepository::class),
            $app->make(FormateadorMoneda::class)
        ));

        $this->app->bind(ObtenerDetallePresupuesto::class, fn ($app): ObtenerDetallePresupuesto => new ObtenerDetallePresupuesto($app->make(PresupuestoRepository::class)));

        $this->app->bind(RenderizarTicketPresupuesto::class, fn ($app): RenderizarTicketPresupuesto => new RenderizarTicketPresupuesto($app->make(PresupuestoRepository::class), $app->make(ComprobantePresupuestoRepository::class)));

        $this->app->bind(GenerarPdfPresupuesto::class, fn ($app): GenerarPdfPresupuesto => new GenerarPdfPresupuesto($app->make(PresupuestoRepository::class), $app->make(ComprobantePresupuestoRepository::class)));

        $this->app->bind(ObtenerArchivoPdfPresupuesto::class, fn ($app): ObtenerArchivoPdfPresupuesto => new ObtenerArchivoPdfPresupuesto($app->make(ComprobantePresupuestoRepository::class)));
    }
}
