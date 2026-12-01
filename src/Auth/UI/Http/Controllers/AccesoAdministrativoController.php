<?php

declare(strict_types=1);

namespace Ventas\Auth\UI\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Ventas\Auth\Application\IniciarAccesoAdministrativo;
use Ventas\Core\Domain\Valores\SistemasInstalados;

final class AccesoAdministrativoController
{
    public function create(Request $request): View
    {
        $this->validarSesionLocal($request);
        $vista = view('auth::acceso-administrativo');

        return $vista;
    }

    public function store(Request $request, IniciarAccesoAdministrativo $iniciarAcceso): RedirectResponse
    {
        $this->validarSesionLocal($request);
        $credenciales = $request->validate([
            'usuario' => ['required', 'string'],
            'clave' => ['required', 'string'],
        ]);

        try {
            $usuario = $iniciarAcceso->ejecutar(
                (string) $credenciales['usuario'],
                (string) $credenciales['clave'],
                true
            );
            $request->session()->regenerate();
            $request->session()->put('usuario_logueado', $usuario);
            $respuesta = redirect($this->inicio($request));
        } catch (Throwable $excepcion) {
            $respuesta = back()
                ->withErrors(['usuario' => $excepcion->getMessage()])
                ->withInput($request->only('usuario'));
        }

        return $respuesta;
    }

    /** Vuelve al Inicio del sistema desde el que se pidió el acceso (UI-031). */
    private function inicio(Request $request): string
    {
        $sistemas = app(SistemasInstalados::class);
        $desdeReparaciones = $request->session()->get('sistema_activo') === SistemasInstalados::REPARACIONES
            && $sistemas->instalado(SistemasInstalados::REPARACIONES);
        $ruta = $desdeReparaciones ? '/reparaciones/inicio' : $sistemas->rutaInicio();

        return $ruta;
    }

    private function validarSesionLocal(Request $request): void
    {
        $usuario = $request->session()->get('usuario_logueado', []);
        $esSesionLocal = is_array($usuario) && ! empty($usuario['acceso_local']);

        if (! $esSesionLocal) {
            throw new HttpException(403, 'El acceso administrativo sólo está disponible desde una sesión local.');
        }
    }
}
