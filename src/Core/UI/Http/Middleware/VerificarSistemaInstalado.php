<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Core\Domain\Valores\SistemasInstalados;

/**
 * Las rutas de un sistema que no está instalado responden 404, como si no existieran (ARQ-010).
 * Uso: VerificarSistemaInstalado::class . ':ventas' o ':reparaciones'.
 */
final class VerificarSistemaInstalado
{
    public function __construct(private readonly SistemasInstalados $sistemas)
    {
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $sistema): Response
    {
        $respuesta = $this->sistemas->instalado($sistema)
            ? $next($request)
            : response('Página no encontrada.', 404);

        return $respuesta;
    }
}
