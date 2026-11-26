<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Support\Jobs\EstadoJobStore;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Ventas\Backups\Application\GestionarBackups;
use Throwable;

final class CrearBackupJob
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private readonly string $jobId)
    {
    }

    public function handle(GestionarBackups $backups, EstadoJobStore $estado): void
    {
        $estado->actualizar($this->jobId, 'procesando', 10, 'Procesando backup...');
        try {
            $resultado = $backups->crear();
            $estado->actualizar($this->jobId, 'completado', 100, 'Backup creado correctamente.', $resultado['nombre'] ?? $resultado['archivo'] ?? null);
        } catch (Throwable) {
            $estado->actualizar($this->jobId, 'error', 100, 'No se pudo completar la operación de backup. Revisá su configuración.');
        }
    }
}
