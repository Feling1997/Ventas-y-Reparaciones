<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\CuentasCorrientes\Application\AnularReciboCuentaCorriente;
use Ventas\CuentasCorrientes\Application\BuscarCuentaCorrientePorId;
use Ventas\CuentasCorrientes\Application\BuscarReciboCuentaCorriente;
use Ventas\CuentasCorrientes\Application\CancelarCuentaCorriente;
use Ventas\CuentasCorrientes\Application\ListarCuentasVencidas;
use Ventas\CuentasCorrientes\Application\ListarCuotasPendientes;
use Ventas\CuentasCorrientes\Application\ListarCuotasPendientesDetalle;
use Ventas\CuentasCorrientes\Application\ListarRecibosCuentaCorriente;
use Ventas\CuentasCorrientes\Application\ListarSaldosFavorClientes;
use Ventas\CuentasCorrientes\Application\MarcarAlertasLeidas;
use Ventas\CuentasCorrientes\Application\MarcarCuentaVencidaLeida;
use Ventas\CuentasCorrientes\Application\MarcarCuotaPagada;
use Ventas\CuentasCorrientes\Application\ObtenerCantidadVencidasNoLeidas;
use Ventas\CuentasCorrientes\Application\ObtenerResumenGeneralCuentaCorriente;
use Ventas\CuentasCorrientes\Application\RegistrarAnticipoCuentaCorriente;
use Ventas\CuentasCorrientes\Application\RegistrarPagoCuentaCorriente;
use Ventas\CuentasCorrientes\Domain\Repositorios\AplicarSaldoFavorRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\CrearCuentaCorrienteVentaRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\CuentaCorrienteRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\SaldoFavorClienteRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLAplicarSaldoFavorRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLCuentaCorrienteRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLCuentaCorrienteVentaRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\MonedaCuentaCorrienteVentaRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLSaldoFavorClienteRepository;

/**
 * Enlaces de CuentasCorrientes en el contenedor de Laravel (ARQ-006; antes RegistroCuentasCorrientes con el Container propio).
 */
final class CuentasCorrientesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CuentaCorrienteRepository::class, fn ($app): CuentaCorrienteRepository => new MySQLCuentaCorrienteRepository($app->make(PDO::class)));

        // ARQ-005: contrato de Cuentas corrientes para copiar la moneda de la venta.
        $this->app->bind(MonedaCuentaCorrienteVentaRepository::class, fn ($app): MonedaCuentaCorrienteVentaRepository => new MySQLCuentaCorrienteVentaRepository($app->make(PDO::class)));

        $this->app->singleton(SaldoFavorClienteRepository::class, fn ($app): SaldoFavorClienteRepository => new MySQLSaldoFavorClienteRepository($app->make(PDO::class)));

        $this->app->singleton(CrearCuentaCorrienteVentaRepository::class, fn ($app): CrearCuentaCorrienteVentaRepository => new MySQLCuentaCorrienteVentaRepository($app->make(PDO::class)));

        $this->app->singleton(AplicarSaldoFavorRepository::class, fn ($app): AplicarSaldoFavorRepository => new MySQLAplicarSaldoFavorRepository($app->make(PDO::class), $app->make(SaldoFavorClienteRepository::class)));

        $this->app->bind(ListarCuotasPendientesDetalle::class, fn ($app): ListarCuotasPendientesDetalle => new ListarCuotasPendientesDetalle($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(ListarCuentasVencidas::class, fn ($app): ListarCuentasVencidas => new ListarCuentasVencidas($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(ObtenerResumenGeneralCuentaCorriente::class, fn ($app): ObtenerResumenGeneralCuentaCorriente => new ObtenerResumenGeneralCuentaCorriente($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(ListarRecibosCuentaCorriente::class, fn ($app): ListarRecibosCuentaCorriente => new ListarRecibosCuentaCorriente($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(ListarSaldosFavorClientes::class, fn ($app): ListarSaldosFavorClientes => new ListarSaldosFavorClientes($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(BuscarCuentaCorrientePorId::class, fn ($app): BuscarCuentaCorrientePorId => new BuscarCuentaCorrientePorId($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(ListarCuotasPendientes::class, fn ($app): ListarCuotasPendientes => new ListarCuotasPendientes($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(BuscarReciboCuentaCorriente::class, fn ($app): BuscarReciboCuentaCorriente => new BuscarReciboCuentaCorriente($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(AnularReciboCuentaCorriente::class, fn ($app): AnularReciboCuentaCorriente => new AnularReciboCuentaCorriente($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(ObtenerCantidadVencidasNoLeidas::class, fn ($app): ObtenerCantidadVencidasNoLeidas => new ObtenerCantidadVencidasNoLeidas($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(MarcarCuotaPagada::class, fn ($app): MarcarCuotaPagada => new MarcarCuotaPagada($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(CancelarCuentaCorriente::class, fn ($app): CancelarCuentaCorriente => new CancelarCuentaCorriente($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(MarcarAlertasLeidas::class, fn ($app): MarcarAlertasLeidas => new MarcarAlertasLeidas($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(MarcarCuentaVencidaLeida::class, fn ($app): MarcarCuentaVencidaLeida => new MarcarCuentaVencidaLeida($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(RegistrarAnticipoCuentaCorriente::class, fn ($app): RegistrarAnticipoCuentaCorriente => new RegistrarAnticipoCuentaCorriente($app->make(CuentaCorrienteRepository::class)));

        $this->app->bind(RegistrarPagoCuentaCorriente::class, fn ($app): RegistrarPagoCuentaCorriente => new RegistrarPagoCuentaCorriente($app->make(CuentaCorrienteRepository::class)));
    }
}
