<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backups;

use App\Http\Controllers\Controller;
use App\Support\Jobs\EstadoJobStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Ventas\Backups\Application\ConfiguracionBackups;
use Ventas\Backups\Application\ConsultarEstadoBackups;
use Ventas\Backups\Application\GestionarBackups;

final class BackupsController extends Controller
{
    public function __construct(private readonly GestionarBackups $backups, private readonly ConfiguracionBackups $configuracion,
        private readonly ConsultarEstadoBackups $consulta, private readonly EstadoJobStore $jobs)
    {
    }

    public function index(): View
    {
        return view('backups.index', ['estado' => $this->consulta->ejecutar()]);
    }

    public function crearBackup(): JsonResponse
    {
        return $this->responder(fn (): array => ['ok' => true, 'mensaje' => 'Backup creado correctamente.', 'backup' => $this->backups->crear()]);
    }

    public function subirBackblaze(): JsonResponse
    {
        return $this->responder(fn (): array => $this->backups->subir());
    }

    public function guardarConfiguracion(Request $request): JsonResponse
    {
        $datos = $request->validate(['ruta' => 'required|string|max:240', 'automatico' => 'required|boolean',
            'hora' => 'required|date_format:H:i', 'zona' => 'required|timezone', 'retencion' => 'required|integer|min:1|max:3650']);

        return $this->responder(fn (): array => ['ok' => true, 'mensaje' => 'Configuración de backups guardada correctamente.', 'configuracion' => $this->configuracion->guardar($datos)]);
    }

    public function listarBackups(): JsonResponse
    {
        return $this->responder(fn (): array => ['ok' => true, 'backups' => $this->backups->listar()]);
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

    public function eliminar(string $id): JsonResponse
    {
        return $this->responder(function () use ($id): array {
            $this->backups->eliminar($id);

            return ['ok' => true, 'mensaje' => 'Backup eliminado correctamente.'];
        });
    }

    public function estadoJob(string $id): JsonResponse
    {
        return response()->json($this->jobs->obtener($id));
    }

    private function responder(callable $accion): JsonResponse
    {
        try {
            $respuesta = response()->json($accion());
        } catch (Throwable $error) {
            $mensaje = get_class($error) === RuntimeException::class ? $error->getMessage() : 'No se pudo completar la operación de backups. Revisá la configuración y los permisos.';
            $respuesta = response()->json(['ok' => false, 'mensaje' => $mensaje], 422);
        }

        return $respuesta;
    }
}
