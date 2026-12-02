<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ventas\Backups\Domain\Repositorios\BackblazeStorageRepository;
use Ventas\Backups\Domain\Repositorios\CatalogoBackupsRepository;
use Ventas\Backups\Domain\Repositorios\DirectorioBackups;
use Ventas\Backups\Domain\Repositorios\EntornoBackups;
use Ventas\Backups\Domain\Repositorios\EstadoBackupsRepository;
use Ventas\Backups\Domain\Repositorios\ExportadorBasesBackup;
use Ventas\Backups\Infrastructure\BackblazeB2HttpRepository;
use Ventas\Backups\Infrastructure\CatalogoBackups;
use Ventas\Backups\Infrastructure\DirectorioBackup;
use Ventas\Backups\Infrastructure\EstadoBackups;
use Ventas\Backups\Infrastructure\LaravelEntornoBackups;
use Ventas\Backups\Infrastructure\MysqlExportadorBasesBackup;

final class BackupsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ExportadorBasesBackup::class, MysqlExportadorBasesBackup::class);
        $this->app->bind(BackblazeStorageRepository::class, BackblazeB2HttpRepository::class);
        // ARQ-004: puertos de Backups.
        $this->app->bind(DirectorioBackups::class, DirectorioBackup::class);
        $this->app->bind(CatalogoBackupsRepository::class, CatalogoBackups::class);
        $this->app->bind(EstadoBackupsRepository::class, EstadoBackups::class);
        $this->app->bind(EntornoBackups::class, LaravelEntornoBackups::class);
    }
}
