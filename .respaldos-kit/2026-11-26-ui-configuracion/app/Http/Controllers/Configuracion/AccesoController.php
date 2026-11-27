<?php

declare(strict_types=1);

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Ventas\Configuracion\Application\ActualizarConfiguracionAcceso;
use Ventas\Configuracion\Application\ConsultarConfiguracionAcceso;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class AccesoController extends Controller
{
    public function index(
        Request $request,
        ConsultarConfiguracionAcceso $consultarAcceso,
        VerificarUsuarioSistema $verificarUsuarioSistema
    ): View {
        $actorId = $this->actorId($request);
        $esSistema = $verificarUsuarioSistema->ejecutar($actorId);
        $usuarioSesion = $request->session()->get('usuario_logueado', []);
        $esAccesoLocal = is_array($usuarioSesion) && ! empty($usuarioSesion['acceso_local']);

        if (! $esSistema && ! $esAccesoLocal) {
            throw new HttpException(403, 'Acceso denegado.');
        }

        $datos = $esSistema ? $consultarAcceso->ejecutar($actorId) : ['acceso' => [], 'usuarios' => []];
        $datos['esSistema'] = $esSistema;
        $vista = view('configuracion.acceso', $datos);

        return $vista;
    }

    public function update(Request $request, ActualizarConfiguracionAcceso $actualizarAcceso): JsonResponse
    {
        try {
            $actualizarAcceso->ejecutar(
                (string) $request->input('auth_modo', 'login'),
                (int) $request->input('acceso_local_usuario_id', 0),
                $this->actorId($request)
            );
            $respuesta = response()->json([
                'ok' => true,
                'message' => 'Acceso de la instalación actualizado correctamente.',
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
