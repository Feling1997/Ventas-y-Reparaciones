<?php

declare(strict_types=1);

namespace Ventas\Sistema\Application;

use Ventas\Backups\Application\GestionarBackups;

final class CrearBackupSistema
{
    public function __construct(private readonly GestionarBackups $backups)
    {
    }

    public function ejecutar(): array
    {
        return $this->backups->crear();
    }
}
