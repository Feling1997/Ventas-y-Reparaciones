<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Backups\Application\AgregarArchivoRespaldo;
use Ventas\Backups\Application\AgregarCarpetaRespaldo;
use Ventas\Backups\Application\CopiarRespaldoLocal;
use Ventas\Backups\Application\GenerarDumpMysqlRespaldo;
use Ventas\Backups\Application\GenerarEstructuraRespaldo;
use Ventas\Backups\Application\GenerarRespaldoSistema;
use Ventas\Backups\Application\GenerarResumenRespaldo;
use Ventas\Backups\Application\GenerarTextoResumenRespaldo;
use Ventas\Backups\Application\ProbarConexionBackblaze;
use Ventas\Backups\Application\SubirRespaldoBackblaze;
use Ventas\Backups\Application\VerificarBackblazeConfigurado;
use Ventas\Backups\Domain\Repositorios\BackblazeStorageRepository;
use Ventas\Backups\Domain\Repositorios\BackupRepository;
use Ventas\Backups\Domain\Repositorios\CatalogoBackupsRepository;
use Ventas\Backups\Domain\Repositorios\DatabaseDumpRepository;
use Ventas\Backups\Domain\Repositorios\DirectorioBackups;
use Ventas\Backups\Domain\Repositorios\EntornoBackups;
use Ventas\Backups\Domain\Repositorios\EstadoBackupsRepository;
use Ventas\Backups\Domain\Repositorios\ExportadorBasesBackup;
use Ventas\Backups\Domain\Repositorios\FilesystemRespaldoRepository as FilesystemRespaldoRepositoryContract;
use Ventas\Backups\Infrastructure\BackblazeB2HttpRepository;
use Ventas\Backups\Infrastructure\CatalogoBackups;
use Ventas\Backups\Infrastructure\DirectorioBackup;
use Ventas\Backups\Infrastructure\EstadoBackups;
use Ventas\Backups\Infrastructure\FilesystemBackupRepository;
use Ventas\Backups\Infrastructure\FilesystemRespaldoRepository;
use Ventas\Backups\Infrastructure\LaravelEntornoBackups;
use Ventas\Backups\Infrastructure\MySQLDatabaseDumpRepository;
use Ventas\Backups\Infrastructure\MysqlExportadorBasesBackup;

/**
 * Enlaces de Backups en el contenedor de Laravel (ARQ-006: incluye lo que antes armaba RegistroBackups con el Container propio).
 */
final class BackupsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ExportadorBasesBackup::class, MysqlExportadorBasesBackup::class);
        // ARQ-004: puertos de Backups.
        $this->app->bind(DirectorioBackups::class, DirectorioBackup::class);
        $this->app->bind(CatalogoBackupsRepository::class, CatalogoBackups::class);
        $this->app->bind(EstadoBackupsRepository::class, EstadoBackups::class);
        $this->app->bind(EntornoBackups::class, LaravelEntornoBackups::class);

        $this->app->singleton(BackupRepository::class, fn (): BackupRepository => new FilesystemBackupRepository());

        $this->app->singleton(DatabaseDumpRepository::class, fn ($app): DatabaseDumpRepository => new MySQLDatabaseDumpRepository($app->make(PDO::class)));

        $this->app->singleton(FilesystemRespaldoRepositoryContract::class, fn ($app): FilesystemRespaldoRepositoryContract => new FilesystemRespaldoRepository($app->make(BackupRepository::class), $app->make(DatabaseDumpRepository::class)));

        $this->app->singleton(BackblazeB2HttpRepository::class, fn (): BackblazeB2HttpRepository => new BackblazeB2HttpRepository());

        $this->app->singleton(BackblazeStorageRepository::class, fn ($app): BackblazeStorageRepository => $app->make(BackblazeB2HttpRepository::class));

        $this->app->bind(GenerarResumenRespaldo::class, fn ($app): GenerarResumenRespaldo => new GenerarResumenRespaldo($app->make(BackupRepository::class)));

        $this->app->bind(GenerarTextoResumenRespaldo::class, fn ($app): GenerarTextoResumenRespaldo => new GenerarTextoResumenRespaldo($app->make(BackupRepository::class)));

        $this->app->bind(GenerarEstructuraRespaldo::class, fn ($app): GenerarEstructuraRespaldo => new GenerarEstructuraRespaldo($app->make(BackupRepository::class)));

        $this->app->bind(GenerarDumpMysqlRespaldo::class, fn ($app): GenerarDumpMysqlRespaldo => new GenerarDumpMysqlRespaldo($app->make(DatabaseDumpRepository::class)));

        $this->app->bind(GenerarRespaldoSistema::class, fn ($app): GenerarRespaldoSistema => new GenerarRespaldoSistema($app->make(FilesystemRespaldoRepositoryContract::class)));

        $this->app->bind(CopiarRespaldoLocal::class, fn ($app): CopiarRespaldoLocal => new CopiarRespaldoLocal($app->make(FilesystemRespaldoRepositoryContract::class)));

        $this->app->bind(AgregarArchivoRespaldo::class, fn ($app): AgregarArchivoRespaldo => new AgregarArchivoRespaldo($app->make(FilesystemRespaldoRepositoryContract::class)));

        $this->app->bind(AgregarCarpetaRespaldo::class, fn ($app): AgregarCarpetaRespaldo => new AgregarCarpetaRespaldo($app->make(FilesystemRespaldoRepositoryContract::class)));

        $this->app->bind(VerificarBackblazeConfigurado::class, fn ($app): VerificarBackblazeConfigurado => new VerificarBackblazeConfigurado($app->make(BackblazeStorageRepository::class)));

        $this->app->bind(ProbarConexionBackblaze::class, fn ($app): ProbarConexionBackblaze => new ProbarConexionBackblaze($app->make(BackblazeStorageRepository::class)));

        $this->app->bind(SubirRespaldoBackblaze::class, fn ($app): SubirRespaldoBackblaze => new SubirRespaldoBackblaze($app->make(BackblazeStorageRepository::class)));
    }
}
