<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Importacion\Application\AnalizarImportacionProductos;
use Ventas\Importacion\Application\ImportarProductosDesdeExcel;
use Ventas\Importacion\Application\ListarHojasImportacionExcel;
use Ventas\Importacion\Application\PrepararImportacionMonetaria;
use Ventas\Importacion\Domain\Repositorios\ImportacionExcelRepository;
use Ventas\Importacion\Domain\Repositorios\ImportacionHistorialRepository;
use Ventas\Importacion\Domain\Repositorios\ImportacionLogRepository;
use Ventas\Importacion\Domain\Repositorios\ImportacionPreciosRepository;
use Ventas\Importacion\Domain\Repositorios\ImportacionProductosRepository;
use Ventas\Importacion\Domain\Servicios\NormalizadorDecimalImportacion;
use Ventas\Importacion\Infrastructure\MySQLImportacionExcelRepository;
use Ventas\Importacion\Infrastructure\MySQLImportacionLogRepository;
// ARQ-005: los adaptadores que escriben productos, stock y precios son de Catálogo.
use Ventas\Productos\Infrastructure\MySQLImportacionHistorialRepository;
use Ventas\Productos\Infrastructure\MySQLImportacionPreciosRepository;
use Ventas\Productos\Infrastructure\MySQLImportacionProductosRepository;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

/**
 * Enlaces de Importacion en el contenedor de Laravel (ARQ-006; antes RegistroImportacion con el Container propio).
 */
final class ImportacionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            NormalizadorDecimalImportacion::class,
            fn (): NormalizadorDecimalImportacion => new NormalizadorDecimalImportacion
        );

        $this->app->singleton(
            ImportacionExcelRepository::class,
            fn ($app): ImportacionExcelRepository => new MySQLImportacionExcelRepository(
                $app->make(PDO::class),
                $app->make(NormalizadorDecimalImportacion::class)
            )
        );

        $this->app->singleton(ImportacionProductosRepository::class, fn ($app): ImportacionProductosRepository => new MySQLImportacionProductosRepository($app->make(PDO::class)));

        $this->app->singleton(ImportacionPreciosRepository::class, fn ($app): ImportacionPreciosRepository => new MySQLImportacionPreciosRepository($app->make(PDO::class)));

        $this->app->singleton(ImportacionHistorialRepository::class, fn ($app): ImportacionHistorialRepository => new MySQLImportacionHistorialRepository($app->make(PDO::class)));

        $this->app->singleton(ImportacionLogRepository::class, fn ($app): ImportacionLogRepository => new MySQLImportacionLogRepository($app->make(PDO::class)));

        $this->app->bind(ListarHojasImportacionExcel::class, fn ($app): ListarHojasImportacionExcel => new ListarHojasImportacionExcel($app->make(ImportacionExcelRepository::class)));

        $this->app->bind(
            PrepararImportacionMonetaria::class,
            fn ($app): PrepararImportacionMonetaria => new PrepararImportacionMonetaria(
                $app->make(MonedaRepository::class),
                $app->make(ObtenerContextoMonedaPrincipal::class),
                $app->make(ConversorMonedas::class)
            )
        );

        $this->app->bind(
            AnalizarImportacionProductos::class,
            fn ($app): AnalizarImportacionProductos => new AnalizarImportacionProductos(
                $app->make(ImportacionExcelRepository::class),
                $app->make(PrepararImportacionMonetaria::class)
            )
        );

        $this->app->bind(ImportarProductosDesdeExcel::class, fn ($app): ImportarProductosDesdeExcel => new ImportarProductosDesdeExcel(
            $app->make(ImportacionExcelRepository::class),
            $app->make(ImportacionProductosRepository::class),
            $app->make(ImportacionPreciosRepository::class),
            $app->make(ImportacionHistorialRepository::class),
            $app->make(ImportacionLogRepository::class),
            $app->make(PrepararImportacionMonetaria::class)
        ));
    }
}
