<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ventas\Auth\Infrastructure\RegistroAuth;
use Ventas\Backups\Infrastructure\RegistroBackups;
use Ventas\Clientes\Infrastructure\RegistroClientes;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Application\ValidarCambioStockGeneral;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Configuracion\Infrastructure\RegistroConfiguracion;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\CuentasCorrientes\Infrastructure\RegistroCuentasCorrientes;
use Ventas\Estadisticas\Infrastructure\RegistroEstadisticas;
use Ventas\Exportaciones\Infrastructure\RegistroExportaciones;
use Ventas\Importacion\Infrastructure\RegistroImportacion;
use Ventas\ListasPrecios\Infrastructure\RegistroListasPrecios;
use Ventas\Monedas\Infrastructure\RegistroMonedas;
use Ventas\Presupuestos\Infrastructure\RegistroPresupuestos;
use Ventas\Productos\Infrastructure\RegistroProductos;
use Ventas\Stock\Infrastructure\RegistroStock;
use Ventas\Usuarios\Infrastructure\RegistroUsuarios;
use Ventas\Ventas\Infrastructure\RegistroVentas;

final class SistemaVentasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Container::class, function (): Container {
            $container = new Container;

            RegistroAuth::registrar($container);
            RegistroListasPrecios::registrar($container);
            RegistroMonedas::registrar($container);
            RegistroUsuarios::registrar($container);
            RegistroClientes::registrar($container);
            RegistroProductos::registrar($container);
            RegistroStock::registrar($container);
            RegistroVentas::registrar($container);
            RegistroConfiguracion::registrar($container);
            RegistroBackups::registrar($container);
            RegistroPresupuestos::registrar($container);
            RegistroCuentasCorrientes::registrar($container);
            RegistroImportacion::registrar($container);
            RegistroExportaciones::registrar($container);
            RegistroEstadisticas::registrar($container);

            return $container;
        });

        $this->app->bind(ConfiguracionRepository::class, function ($aplicacion): ConfiguracionRepository {
            return $aplicacion->make(Container::class)->get(ConfiguracionRepository::class);
        });
        $this->app->bind(EstadoFuncionalidades::class);
        $this->app->bind(ValidarCambioStockGeneral::class, function ($aplicacion): ValidarCambioStockGeneral {
            return $aplicacion->make(Container::class)->get(ValidarCambioStockGeneral::class);
        });
    }
}
