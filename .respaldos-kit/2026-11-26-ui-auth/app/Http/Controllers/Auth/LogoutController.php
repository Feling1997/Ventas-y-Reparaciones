<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Ventas\Auth\Application\CerrarSesionAuth;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Infrastructure\Container\Container;

final class LogoutController extends Controller
{
    public function __invoke(
        Request $request,
        Container $container,
        ConfiguracionRepository $configuracionRepository
    ): RedirectResponse
    {
        $retornarAccesoLocal = (string) ($configuracionRepository->obtenerAuth()['auth_modo'] ?? 'login')
            === 'local_directo';
        $this->cerrar($request, $container);
        $respuesta = $retornarAccesoLocal
            ? redirect()->route('inicio')
            : redirect()->route('login');

        return $respuesta;
    }

    private function cerrar(Request $request, Container $container): void
    {
        /** @var CerrarSesionAuth $cerrarSesionAuth */
        $cerrarSesionAuth = $container->get(CerrarSesionAuth::class);
        $cerrarSesionAuth->ejecutar();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
