<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Infrastructure;

use PDO;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Exportaciones\Application\GenerarCsvBalanzaSystel;
use Ventas\Exportaciones\Application\GenerarReporteExportacion;
use Ventas\Exportaciones\Domain\Repositorios\ReporteExportacionRepository;
use Ventas\Exportaciones\Domain\Servicios\GeneradorArchivoExcel;

final class RegistroExportaciones
{
    public static function registrar(Container $container): void
    {
        $container->singleton(
            ReporteExportacionRepository::class,
            fn (Container $container): ReporteExportacionRepository => new MySQLReporteExportacionRepository(
                $container->get(PDO::class)
            )
        );
        $container->bind(
            GenerarReporteExportacion::class,
            fn (Container $container): GenerarReporteExportacion => new GenerarReporteExportacion(
                $container->get(ReporteExportacionRepository::class)
            )
        );
        $container->singleton(
            GeneradorArchivoExcel::class,
            static fn (): GeneradorArchivoExcel => new OoxmlGeneradorArchivoExcel
        );
        $container->bind(
            GenerarCsvBalanzaSystel::class,
            fn (Container $container): GenerarCsvBalanzaSystel => new GenerarCsvBalanzaSystel(
                $container->get(ReporteExportacionRepository::class)
            )
        );
    }
}
