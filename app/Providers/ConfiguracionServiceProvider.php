<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Application\GuardarArchivoConfiguracion;
use Ventas\Configuracion\Application\GuardarConfiguracion;
use Ventas\Configuracion\Application\ObtenerConfiguracionAuth;
use Ventas\Configuracion\Application\ObtenerConfiguracionBalanza;
use Ventas\Configuracion\Application\ObtenerConfiguracionFiscal;
use Ventas\Configuracion\Application\ObtenerConfiguracionGeneral;
use Ventas\Configuracion\Application\ObtenerConfiguracionVenta;
use Ventas\Configuracion\Application\ObtenerGrupoConfiguracion;
use Ventas\Configuracion\Application\ObtenerMetadatosConfiguracion;
use Ventas\Configuracion\Application\ProcesarLogoTermicoConfiguracion;
use Ventas\Configuracion\Application\ProcesarLogoTicketTermicoConfiguracion;
use Ventas\Configuracion\Application\ProcesarLogoTicketTermicoHDConfiguracion;
use Ventas\Configuracion\Application\RestablecerGrupoConfiguracion;
use Ventas\Configuracion\Application\ValidarCambioStockGeneral;
use Ventas\Configuracion\Domain\Repositorios\ArchivoConfiguracionRepository;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Configuracion\Infrastructure\FilesystemArchivoConfiguracionRepository;
use Ventas\Configuracion\Infrastructure\MySQLConfiguracionRepository;
use Ventas\Stock\Domain\Repositorios\StockRepository;

/**
 * Enlaces de Configuracion en el contenedor de Laravel (ARQ-006; antes RegistroConfiguracion con el Container propio).
 */
final class ConfiguracionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConfiguracionRepository::class, fn ($app): ConfiguracionRepository => new MySQLConfiguracionRepository(
            $app->make(PDO::class),
            dirname(__DIR__, 2) . '/almacenamiento/configuracion_sistema.json',
            dirname(__DIR__, 2) . '/configuraciones/arca.php'
        ));

        $this->app->singleton(ArchivoConfiguracionRepository::class, fn ($app): ArchivoConfiguracionRepository => new FilesystemArchivoConfiguracionRepository(
            dirname(__DIR__, 2),
            $app->make(ConfiguracionRepository::class)
        ));

        $this->app->bind(ObtenerConfiguracionGeneral::class, fn ($app): ObtenerConfiguracionGeneral => new ObtenerConfiguracionGeneral($app->make(ConfiguracionRepository::class)));

        $this->app->bind(
            ConsultarStockGeneralHabilitado::class,
            fn ($app): ConsultarStockGeneralHabilitado => new ConsultarStockGeneralHabilitado(
                $app->make(ConfiguracionRepository::class)
            )
        );

        $this->app->bind(
            ValidarCambioStockGeneral::class,
            fn ($app): ValidarCambioStockGeneral => new ValidarCambioStockGeneral(
                $app->make(ConfiguracionRepository::class),
                $app->make(StockRepository::class)
            )
        );

        $this->app->bind(
            EstadoFuncionalidades::class,
            fn ($app): EstadoFuncionalidades => new EstadoFuncionalidades(
                $app->make(ConfiguracionRepository::class)
            )
        );

        $this->app->bind(ObtenerConfiguracionFiscal::class, fn ($app): ObtenerConfiguracionFiscal => new ObtenerConfiguracionFiscal($app->make(ConfiguracionRepository::class)));

        $this->app->bind(ObtenerConfiguracionVenta::class, fn ($app): ObtenerConfiguracionVenta => new ObtenerConfiguracionVenta($app->make(ConfiguracionRepository::class)));

        $this->app->bind(ObtenerConfiguracionBalanza::class, fn ($app): ObtenerConfiguracionBalanza => new ObtenerConfiguracionBalanza($app->make(ConfiguracionRepository::class)));

        $this->app->bind(ObtenerConfiguracionAuth::class, fn ($app): ObtenerConfiguracionAuth => new ObtenerConfiguracionAuth($app->make(ConfiguracionRepository::class)));

        $this->app->bind(GuardarConfiguracion::class, fn ($app): GuardarConfiguracion => new GuardarConfiguracion($app->make(ConfiguracionRepository::class)));

        $this->app->bind(RestablecerGrupoConfiguracion::class, fn ($app): RestablecerGrupoConfiguracion => new RestablecerGrupoConfiguracion($app->make(ConfiguracionRepository::class)));

        $this->app->bind(ObtenerGrupoConfiguracion::class, fn ($app): ObtenerGrupoConfiguracion => new ObtenerGrupoConfiguracion($app->make(ConfiguracionRepository::class)));

        $this->app->bind(ObtenerMetadatosConfiguracion::class, fn ($app): ObtenerMetadatosConfiguracion => new ObtenerMetadatosConfiguracion($app->make(ConfiguracionRepository::class)));

        $this->app->bind(GuardarArchivoConfiguracion::class, fn ($app): GuardarArchivoConfiguracion => new GuardarArchivoConfiguracion($app->make(ArchivoConfiguracionRepository::class)));

        $this->app->bind(ProcesarLogoTermicoConfiguracion::class, fn ($app): ProcesarLogoTermicoConfiguracion => new ProcesarLogoTermicoConfiguracion($app->make(ArchivoConfiguracionRepository::class)));

        $this->app->bind(ProcesarLogoTicketTermicoConfiguracion::class, fn ($app): ProcesarLogoTicketTermicoConfiguracion => new ProcesarLogoTicketTermicoConfiguracion($app->make(ArchivoConfiguracionRepository::class)));

        $this->app->bind(ProcesarLogoTicketTermicoHDConfiguracion::class, fn ($app): ProcesarLogoTicketTermicoHDConfiguracion => new ProcesarLogoTicketTermicoHDConfiguracion($app->make(ArchivoConfiguracionRepository::class)));
    }
}
