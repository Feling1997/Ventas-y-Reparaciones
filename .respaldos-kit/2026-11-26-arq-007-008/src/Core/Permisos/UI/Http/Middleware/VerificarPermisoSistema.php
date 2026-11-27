<?php

declare(strict_types=1);

namespace Ventas\Core\Permisos\UI\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\Permisos\Application\VerificarPermisoSistema as VerificarPermisoSistemaUseCase;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class VerificarPermisoSistema
{
    public function __construct(
        private readonly Container $container,
        private readonly VerificarPermisoSistemaUseCase $verificarPermisoSistema,
        private readonly EstadoFuncionalidades $estadoFuncionalidades,
        private readonly VerificarUsuarioSistema $verificarUsuarioSistema
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next, string $permiso): Response
    {
        /** @var ObtenerSesionActual $obtenerSesionActual */
        $obtenerSesionActual = $this->container->get(ObtenerSesionActual::class);
        $usuario = $obtenerSesionActual->ejecutar();
        $permitido = false;
        $usuarioId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;
        $esSistema = $usuarioId > 0 && $this->verificarUsuarioSistema->ejecutar($usuarioId);
        $modulo = $this->estadoFuncionalidades->moduloDePermiso($permiso);
        $funcionalidadHabilitada = $modulo === null
            || $this->estadoFuncionalidades->habilitada($modulo)
            || ($esSistema && $modulo === 'configuracion');

        if (is_array($usuario)) {
            $permitido = $funcionalidadHabilitada
                && ($esSistema || $this->verificarPermisoSistema->ejecutar($usuarioId, $permiso));
        }

        if ($usuario === null) {
            $respuesta = redirect()->route('login');
        } elseif ($permitido) {
            $respuesta = $next($request);
        } else {
            $respuesta = response('No autorizado para el permiso ' . $permiso, 403);
        }

        return $respuesta;
    }
}
