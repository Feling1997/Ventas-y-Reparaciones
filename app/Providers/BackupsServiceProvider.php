<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ventas\Backups\Domain\Repositorios\BackblazeStorageRepository;
use Ventas\Backups\Domain\Repositorios\ExportadorBasesBackup;
use Ventas\Backups\Infrastructure\BackblazeB2HttpRepository;
use Ventas\Backups\Infrastructure\MysqlExportadorBasesBackup;

final class BackupsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ExportadorBasesBackup::class, MysqlExportadorBasesBackup::class);
        $this->app->bind(BackblazeStorageRepository::class, BackblazeB2HttpRepository::class);
    }
}
