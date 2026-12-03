<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Exportaciones\Application\GenerarCsvBalanzaSystel;
use Ventas\Exportaciones\Application\GenerarReporteExportacion;
use Ventas\Exportaciones\Application\PrepararPresentacionMonetariaReporte;
use Ventas\Exportaciones\Domain\Repositorios\ReporteExportacionRepository;
use Ventas\Exportaciones\Domain\Servicios\GeneradorArchivoExcel;
use Ventas\Exportaciones\Infrastructure\MySQLReporteExportacionRepository;
use Ventas\Exportaciones\Infrastructure\OoxmlGeneradorArchivoExcel;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;

/**
 * Enlaces de Exportaciones en el contenedor de Laravel (ARQ-006; antes RegistroExportaciones con el Container propio).
 */
final class ExportacionesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            ReporteExportacionRepository::class,
            fn ($app): ReporteExportacionRepository => new MySQLReporteExportacionRepository(
                $app->make(PDO::class)
            )
        );
        $this->app->bind(
            PrepararPresentacionMonetariaReporte::class,
            fn ($app): PrepararPresentacionMonetariaReporte => new PrepararPresentacionMonetariaReporte(
                $app->make(ObtenerContextoMonedaPrincipal::class),
                $app->make(FormateadorMoneda::class)
            )
        );
        $this->app->bind(
            GenerarReporteExportacion::class,
            fn ($app): GenerarReporteExportacion => new GenerarReporteExportacion(
                $app->make(ReporteExportacionRepository::class),
                $app->make(PrepararPresentacionMonetariaReporte::class)
            )
        );
        $this->app->singleton(
            GeneradorArchivoExcel::class,
            static fn (): GeneradorArchivoExcel => new OoxmlGeneradorArchivoExcel
        );
        $this->app->bind(
            GenerarCsvBalanzaSystel::class,
            fn ($app): GenerarCsvBalanzaSystel => new GenerarCsvBalanzaSystel(
                $app->make(ReporteExportacionRepository::class)
            )
        );
    }
}
