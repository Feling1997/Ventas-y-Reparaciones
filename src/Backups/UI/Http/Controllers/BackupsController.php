<?php

declare(strict_types=1);

namespace Ventas\Backups\UI\Http\Controllers;

use App\Support\Jobs\EstadoJobStore;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Ventas\Backups\Application\GestionarBackups;

/**
 * Descarga de backups y estado de tareas en cola. La pantalla pasó a Livewire (UI-015, backups::backups).
 */
final class BackupsController
{
    public function __construct(private readonly GestionarBackups $backups, private readonly EstadoJobStore $jobs)
    {
    }

    public function descargar(string $id): BinaryFileResponse
    {
        try {
            $ruta = $this->backups->ruta($id);
        } catch (Throwable) {
            throw new NotFoundHttpException('Backup no disponible.');
        }

        return response()->download($ruta, $id, ['Content-Type' => 'application/gzip', 'Cache-Control' => 'private, no-store']);
    }

    public function estadoJob(string $id): JsonResponse
    {
        return response()->json($this->jobs->obtener($id));
    }
}
