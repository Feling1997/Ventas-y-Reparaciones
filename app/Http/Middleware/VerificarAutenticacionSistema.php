<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\Permisos\Infrastructure\Models\PermisoModel;
use Ventas\Core\Roles\Infrastructure\Models\RolModel;
use Ventas\Core\Usuarios\Infrastructure\Models\UsuarioCoreModel;

final class VerificarAutenticacionSistema
{
    public function __construct(private readonly Container $container)
    {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var ObtenerSesionActual $obtenerSesionActual */
        $obtenerSesionActual = $this->container->get(ObtenerSesionActual::class);
        $usuario = $obtenerSesionActual->ejecutar();

        if ($usuario !== null || $this->modoLibre($usuario)) {
            $respuesta = $next($request);
        } else {
            $respuesta = redirect()->route('login');
        }

        return $respuesta;
    }

    private function modoLibre(?array $usuario): bool
    {
        $libre = $usuario === null;

        if (!$libre) {
            try {
                $libre = !UsuarioCoreModel::query()->where('activo', true)->exists()
                    || !RolModel::query()->where('activo', true)->exists()
                    || !PermisoModel::query()->where('activo', true)->exists();
            } catch (\Throwable) {
                $libre = true;
            }
        }

        return $libre;
    }
}