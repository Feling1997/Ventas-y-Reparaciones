<?php

declare(strict_types=1);

namespace Ventas\Backups\Domain\Repositorios;

interface ExportadorBasesBackup
{
    public function exportar(string $directorio): array;
}
