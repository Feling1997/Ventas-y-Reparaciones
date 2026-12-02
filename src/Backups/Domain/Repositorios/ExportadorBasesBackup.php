<?php

declare(strict_types=1);

namespace Ventas\Backups\Domain\Repositorios;

interface ExportadorBasesBackup
{
    public function exportar(string $directorio): array;

    /** ARQ-004: qué base física respalda cada conexión lógica. */
    public function mapa(): array;
}
