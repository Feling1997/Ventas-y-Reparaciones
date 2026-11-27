<?php

declare(strict_types=1);

namespace Ventas\Auth\UI\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Auth\Application\IniciarAccesoLocal;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Infrastructure\Container\Container;

final class VerificarAutenticacionSistema
{
    public function __construct(
        private readonly Container $container,
        private readonly IniciarAccesoLocal $iniciarAccesoLocal
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var ObtenerSesionActual $obtenerSesionActual */
        $obtenerSesionActual = $this->container->get(ObtenerSesionActual::class);
        $usuario = $obtenerSesionActual->ejecutar();

        if ($usuario === null) {
            $usuario = $this->iniciarAccesoLocal->ejecutar(
                $this->esSolicitudLocal($request),
                $this->container->get(ConfiguracionRepository::class),
                $this->container->get(SesionAuthRepository::class)
            );

            if (is_array($usuario)) {
                $request->session()->regenerate();
                $request->session()->put('usuario_logueado', $usuario);
            }
        }

        if ($usuario !== null) {
            $respuesta = $next($request);
        } elseif ($request->expectsJson() || $request->ajax()) {
            $respuesta = response()->json(['ok' => false, 'message' => 'Debe iniciar sesión.'], 401);
        } else {
            $respuesta = redirect()->route('login');
        }

        return $respuesta;
    }

    private function esSolicitudLocal(Request $request): bool
    {
        $direccionesLocales = ['127.0.0.1', '::1'];
        $direccionRemota = (string) $request->server('REMOTE_ADDR', '');
        $solicitudLocal = in_array($direccionRemota, $direccionesLocales, true)
            && in_array((string) $request->ip(), $direccionesLocales, true);

        return $solicitudLocal;
    }
}
