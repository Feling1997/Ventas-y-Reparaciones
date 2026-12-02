<?php

declare(strict_types=1);

namespace Ventas\Backups\Infrastructure;

use Ventas\Backups\Domain\Repositorios\EntornoBackups;

final class LaravelEntornoBackups implements EntornoBackups
{
    public function raizSistema(): string
    {
        return base_path();
    }

    public function rutaAbsoluta(string $relativa): string
    {
        return base_path($relativa);
    }

    public function rutaPredeterminada(): string
    {
        return storage_path('app/private/backups');
    }

    public function zonaHoraria(): string
    {
        return (string) config('app.timezone');
    }

    public function carpetasIncluidas(): array
    {
        return array_values((array) config('backups.archivos', []));
    }

    public function versionSistema(): mixed
    {
        return config('sistema.version');
    }
}
