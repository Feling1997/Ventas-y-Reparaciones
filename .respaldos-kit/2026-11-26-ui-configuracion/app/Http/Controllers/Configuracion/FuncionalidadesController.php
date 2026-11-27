<?php

declare(strict_types=1);

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;
use Ventas\Configuracion\Application\ActualizarConfiguracionInstalacion;
use Ventas\Configuracion\Application\ConsultarConfiguracionInstalacion;

final class FuncionalidadesController extends Controller
{
    public function index(
        Request $request,
        ConsultarConfiguracionInstalacion $consultarConfiguracion
    ): View {
        $datos = $consultarConfiguracion->ejecutar($this->actorId($request));
        $vista = view('configuracion.funcionalidades', $datos);

        return $vista;
    }

    public function update(
        Request $request,
        ActualizarConfiguracionInstalacion $actualizarConfiguracion
    ): JsonResponse {
        try {
            $actualizarConfiguracion->ejecutar(
                [
                    'funcionalidades' => (array) $request->input('funcionalidades', []),
                ],
                $this->actorId($request)
            );
            $respuesta = response()->json([
                'ok' => true,
                'message' => 'Configuración actualizada correctamente.',
            ]);
        } catch (Throwable $excepcion) {
            $respuesta = response()->json([
                'ok' => false,
                'message' => $excepcion->getMessage(),
            ], 422);
        }

        return $respuesta;
    }

    private function actorId(Request $request): int
    {
        $usuario = $request->session()->get('usuario_logueado', []);
        $actorId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;

        return $actorId;
    }
}
