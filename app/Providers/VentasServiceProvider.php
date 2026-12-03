<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Configuracion\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\ListasPrecios\Domain\Repositorios\ListaPrecioRepository;
use Ventas\ListasPrecios\Infrastructure\MySQLListaPrecioRepository;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Productos\Application\BuscarProductoPorCodigoOPLU;
use Ventas\Productos\Application\ObtenerProductoParaVenta;
use Ventas\Productos\Domain\Repositorios\ProductoRepository;
use Ventas\Productos\Infrastructure\MySQLProductoRepository;
use Ventas\Stock\Application\BuscarStockPorId;
use Ventas\Stock\Domain\Repositorios\StockRepository;
use Ventas\Stock\Infrastructure\MySQLStockRepository;
use Ventas\Ventas\Application\BuscarVentaPorId;
use Ventas\Ventas\Application\ConfirmarVenta;
use Ventas\Ventas\Application\ConsultarVentas;
use Ventas\Ventas\Application\GenerarPdfComprobanteVenta;
use Ventas\Ventas\Application\ListarVentas;
use Ventas\Ventas\Application\ListarVentasPeriodo;
use Ventas\Ventas\Application\NuevaVenta\ActualizarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\AgregarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\AplicarListaPrecioCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\CalcularTotalCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\GuardarFormularioVenta;
use Ventas\Ventas\Application\NuevaVenta\GuardarMenuVentas;
use Ventas\Ventas\Application\NuevaVenta\InterpretarCodigoBalanzaVenta;
use Ventas\Ventas\Application\NuevaVenta\ListarClientesVenta;
use Ventas\Ventas\Application\NuevaVenta\ObtenerCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\ObtenerFormularioVenta;
use Ventas\Ventas\Application\NuevaVenta\ObtenerInicioVentas;
use Ventas\Ventas\Application\NuevaVenta\ObtenerPanelVentas;
use Ventas\Ventas\Application\NuevaVenta\ObtenerSaldosFavorClientes;
use Ventas\Ventas\Application\NuevaVenta\ObtenerUsuarioActual;
use Ventas\Ventas\Application\NuevaVenta\QuitarItemCarritoVenta;
use Ventas\Ventas\Application\NuevaVenta\VaciarCarritoVenta;
use Ventas\Ventas\Application\ObtenerArchivoPdfVenta;
use Ventas\Ventas\Application\ObtenerComprobanteVenta;
use Ventas\Ventas\Application\ObtenerDetallesVentas;
use Ventas\Ventas\Application\ObtenerDetalleVenta;
use Ventas\Ventas\Application\ObtenerEstadosFiscalesVentas;
use Ventas\Ventas\Application\ObtenerResumenVentasPeriodo;
use Ventas\Ventas\Application\ObtenerTiposComprobanteVenta;
use Ventas\Ventas\Application\RenderizarTicketVenta;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\ClienteVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\ConfiguracionVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\FormularioVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\MenuVentasRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\SaldoFavorClienteRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\UsuarioActualRepository;
use Ventas\Ventas\Domain\Repositorios\ComprobanteVentaRepository;
use Ventas\Ventas\Domain\Repositorios\TipoComprobanteVentaRepository;
use Ventas\Ventas\Domain\Repositorios\PagoVentaRepository;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraFinanciacionVenta;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;
use Ventas\Ventas\Infrastructure\HtmlPdfComprobanteVentaRepository;
use Ventas\Ventas\Infrastructure\MemoriaTipoComprobanteVentaRepository;
use Ventas\Ventas\Infrastructure\MySQLPagoVentaRepository;
use Ventas\Ventas\Infrastructure\MySQLVentaRepository;
use Ventas\Ventas\Infrastructure\NuevaVenta\ArchivoMenuVentasRepository;
use Ventas\Ventas\Infrastructure\NuevaVenta\ConfiguracionSistemaVentaRepository;
use Ventas\Ventas\Infrastructure\NuevaVenta\MySQLClienteVentaRepository;
use Ventas\Ventas\Infrastructure\NuevaVenta\MySQLSaldoFavorClienteRepository;
use Ventas\Ventas\Infrastructure\NuevaVenta\SesionCarritoVentaRepository;
use Ventas\Ventas\Infrastructure\NuevaVenta\SesionFormularioVentaRepository;
use Ventas\Ventas\Infrastructure\NuevaVenta\SesionUsuarioActualRepository;

/**
 * Enlaces de Ventas en el contenedor de Laravel (ARQ-006; antes RegistroVentas con el Container propio).
 */
final class VentasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CalculadoraImportesVenta::class, fn (): CalculadoraImportesVenta => new CalculadoraImportesVenta);

        // ARQ-005: contrato de Ventas para que Cuentas corrientes registre los pagos de cuotas.
        $this->app->bind(PagoVentaRepository::class, fn ($app): PagoVentaRepository => new MySQLPagoVentaRepository($app->make(PDO::class)));

        $this->app->singleton(VentaRepository::class, fn ($app): VentaRepository => new MySQLVentaRepository(
            $app->make(PDO::class),
            calculadoraImportes: $app->make(CalculadoraImportesVenta::class)
        ));

        if (! $this->app->bound(ListaPrecioRepository::class)) {
            $this->app->singleton(ListaPrecioRepository::class, fn ($app): ListaPrecioRepository => new MySQLListaPrecioRepository($app->make(PDO::class)));
        }

        if (! $this->app->bound(ProductoRepository::class)) {
            $this->app->singleton(ProductoRepository::class, fn ($app): ProductoRepository => new MySQLProductoRepository($app->make(PDO::class)));
        }

        if (! $this->app->bound(StockRepository::class)) {
            $this->app->singleton(StockRepository::class, fn ($app): StockRepository => new MySQLStockRepository($app->make(PDO::class)));
        }

        if (! $this->app->bound(ObtenerProductoParaVenta::class)) {
            $this->app->bind(ObtenerProductoParaVenta::class, fn ($app): ObtenerProductoParaVenta => new ObtenerProductoParaVenta($app->make(ProductoRepository::class)));
        }

        if (! $this->app->bound(BuscarProductoPorCodigoOPLU::class)) {
            $this->app->bind(BuscarProductoPorCodigoOPLU::class, fn ($app): BuscarProductoPorCodigoOPLU => new BuscarProductoPorCodigoOPLU($app->make(ProductoRepository::class)));
        }

        if (! $this->app->bound(BuscarStockPorId::class)) {
            $this->app->bind(BuscarStockPorId::class, fn ($app): BuscarStockPorId => new BuscarStockPorId($app->make(StockRepository::class)));
        }

        if (! $this->app->bound(ConfiguracionVentaRepository::class)) {
            $this->app->singleton(ConfiguracionVentaRepository::class, fn ($app): ConfiguracionVentaRepository => new ConfiguracionSistemaVentaRepository($app->make(ConfiguracionRepository::class)));
        }

        $this->app->singleton(CarritoVentaRepository::class, fn (): CarritoVentaRepository => new SesionCarritoVentaRepository);

        $this->app->singleton(FormularioVentaRepository::class, fn (): FormularioVentaRepository => new SesionFormularioVentaRepository);

        $this->app->singleton(UsuarioActualRepository::class, fn (): UsuarioActualRepository => new SesionUsuarioActualRepository);

        $this->app->singleton(MenuVentasRepository::class, fn (): MenuVentasRepository => new ArchivoMenuVentasRepository);

        $this->app->singleton(ClienteVentaRepository::class, fn ($app): ClienteVentaRepository => new MySQLClienteVentaRepository($app->make(PDO::class)));

        $this->app->singleton(SaldoFavorClienteRepository::class, fn ($app): SaldoFavorClienteRepository => new MySQLSaldoFavorClienteRepository($app->make(PDO::class)));

        $this->app->singleton(ComprobanteVentaRepository::class, fn ($app): ComprobanteVentaRepository => new HtmlPdfComprobanteVentaRepository(
            $app->make(ConfiguracionVentaRepository::class),
            new FormatoImpresionComprobante,
            $app->make(FormateadorMoneda::class),
            $app->make(CalculadoraImportesVenta::class)
        ));

        $this->app->singleton(TipoComprobanteVentaRepository::class, fn (): TipoComprobanteVentaRepository => new MemoriaTipoComprobanteVentaRepository);

        $this->app->bind(ListarVentas::class, fn ($app): ListarVentas => new ListarVentas($app->make(VentaRepository::class)));

        $this->app->bind(ListarVentasPeriodo::class, fn ($app): ListarVentasPeriodo => new ListarVentasPeriodo($app->make(VentaRepository::class)));

        $this->app->bind(ConsultarVentas::class, fn ($app): ConsultarVentas => new ConsultarVentas($app->make(VentaRepository::class), $app->make(FormateadorMoneda::class)));

        $this->app->bind(BuscarVentaPorId::class, fn ($app): BuscarVentaPorId => new BuscarVentaPorId($app->make(VentaRepository::class)));

        $this->app->bind(ObtenerDetalleVenta::class, fn ($app): ObtenerDetalleVenta => new ObtenerDetalleVenta($app->make(VentaRepository::class)));

        $this->app->bind(ObtenerComprobanteVenta::class, fn ($app): ObtenerComprobanteVenta => new ObtenerComprobanteVenta($app->make(VentaRepository::class), $app->make(FormateadorMoneda::class)));

        $this->app->bind(ObtenerResumenVentasPeriodo::class, fn ($app): ObtenerResumenVentasPeriodo => new ObtenerResumenVentasPeriodo($app->make(VentaRepository::class)));

        $this->app->bind(ObtenerEstadosFiscalesVentas::class, fn ($app): ObtenerEstadosFiscalesVentas => new ObtenerEstadosFiscalesVentas($app->make(VentaRepository::class)));

        $this->app->bind(ObtenerDetallesVentas::class, fn ($app): ObtenerDetallesVentas => new ObtenerDetallesVentas($app->make(VentaRepository::class)));

        $this->app->bind(RenderizarTicketVenta::class, fn ($app): RenderizarTicketVenta => new RenderizarTicketVenta($app->make(VentaRepository::class), $app->make(ComprobanteVentaRepository::class)));

        $this->app->bind(GenerarPdfComprobanteVenta::class, fn ($app): GenerarPdfComprobanteVenta => new GenerarPdfComprobanteVenta($app->make(VentaRepository::class), $app->make(ComprobanteVentaRepository::class)));

        $this->app->bind(ObtenerArchivoPdfVenta::class, fn ($app): ObtenerArchivoPdfVenta => new ObtenerArchivoPdfVenta($app->make(ComprobanteVentaRepository::class)));

        $this->app->bind(ObtenerTiposComprobanteVenta::class, fn ($app): ObtenerTiposComprobanteVenta => new ObtenerTiposComprobanteVenta($app->make(TipoComprobanteVentaRepository::class)));

        $this->app->bind(ObtenerCarritoVenta::class, fn ($app): ObtenerCarritoVenta => new ObtenerCarritoVenta($app->make(CarritoVentaRepository::class)));

        $this->app->bind(ObtenerUsuarioActual::class, fn ($app): ObtenerUsuarioActual => new ObtenerUsuarioActual($app->make(UsuarioActualRepository::class)));

        $this->app->bind(ObtenerInicioVentas::class, fn ($app): ObtenerInicioVentas => new ObtenerInicioVentas($app->make(UsuarioActualRepository::class), $app->make(ConfiguracionVentaRepository::class)));

        $this->app->bind(ObtenerPanelVentas::class, fn ($app): ObtenerPanelVentas => new ObtenerPanelVentas($app->make(UsuarioActualRepository::class)));

        $this->app->bind(GuardarMenuVentas::class, fn ($app): GuardarMenuVentas => new GuardarMenuVentas($app->make(UsuarioActualRepository::class), $app->make(MenuVentasRepository::class)));

        $this->app->bind(InterpretarCodigoBalanzaVenta::class, fn ($app): InterpretarCodigoBalanzaVenta => new InterpretarCodigoBalanzaVenta($app->make(ProductoRepository::class), $app->make(ConfiguracionVentaRepository::class)));

        $this->app->bind(CalcularTotalCarritoVenta::class, fn ($app): CalcularTotalCarritoVenta => new CalcularTotalCarritoVenta($app->make(CalculadoraImportesVenta::class)));

        $this->app->bind(ObtenerFormularioVenta::class, fn ($app): ObtenerFormularioVenta => new ObtenerFormularioVenta($app->make(FormularioVentaRepository::class), $app->make(ListaPrecioRepository::class)));

        $this->app->bind(GuardarFormularioVenta::class, fn ($app): GuardarFormularioVenta => new GuardarFormularioVenta($app->make(FormularioVentaRepository::class)));

        $this->app->bind(ListarClientesVenta::class, fn ($app): ListarClientesVenta => new ListarClientesVenta($app->make(ClienteVentaRepository::class)));

        $this->app->bind(ObtenerSaldosFavorClientes::class, fn ($app): ObtenerSaldosFavorClientes => new ObtenerSaldosFavorClientes($app->make(SaldoFavorClienteRepository::class)));

        $this->app->bind(AplicarListaPrecioCarritoVenta::class, fn ($app): AplicarListaPrecioCarritoVenta => new AplicarListaPrecioCarritoVenta($app->make(CarritoVentaRepository::class), $app->make(ProductoRepository::class), $app->make(CalculadoraImportesVenta::class)));

        $this->app->bind(AgregarItemCarritoVenta::class, fn ($app): AgregarItemCarritoVenta => new AgregarItemCarritoVenta($app->make(CarritoVentaRepository::class), $app->make(ProductoRepository::class), $app->make(ObtenerProductoParaVenta::class), $app->make(BuscarStockPorId::class), $app->make(ConfiguracionVentaRepository::class), $app->make(CalculadoraImportesVenta::class)));

        $this->app->bind(ActualizarItemCarritoVenta::class, fn ($app): ActualizarItemCarritoVenta => new ActualizarItemCarritoVenta($app->make(CarritoVentaRepository::class), $app->make(ObtenerProductoParaVenta::class), $app->make(BuscarStockPorId::class), $app->make(ConfiguracionVentaRepository::class), $app->make(CalculadoraImportesVenta::class)));

        $this->app->bind(QuitarItemCarritoVenta::class, fn ($app): QuitarItemCarritoVenta => new QuitarItemCarritoVenta($app->make(CarritoVentaRepository::class)));

        $this->app->bind(VaciarCarritoVenta::class, fn ($app): VaciarCarritoVenta => new VaciarCarritoVenta($app->make(CarritoVentaRepository::class)));

        $this->app->bind(CalculadoraFinanciacionVenta::class, fn ($app): CalculadoraFinanciacionVenta => new CalculadoraFinanciacionVenta($app->make(CalculadoraImportesVenta::class)));

        $this->app->bind(ConfirmarVenta::class, fn ($app): ConfirmarVenta => new ConfirmarVenta($app->make(VentaRepository::class), $app->make(CarritoVentaRepository::class), $app->make(FormularioVentaRepository::class), $app->make(ConfiguracionVentaRepository::class), $app->make(CalculadoraFinanciacionVenta::class), $app->make(CalculadoraImportesVenta::class), $app->make(ObtenerContextoMonedaPrincipal::class)));
    }
}
