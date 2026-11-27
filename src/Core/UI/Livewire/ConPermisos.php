<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Livewire;

use Throwable;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Permisos\Application\VerificarPermisoSistema;
use Ventas\Usuarios\Application\VerificarUsuarioSistema;

/**
 * Permiso por acción en un componente Livewire (UI-010). Mismas reglas que el middleware VerificarPermisoSistema:
 * Sistema puede todo; los demás necesitan el permiso y que su funcionalidad esté habilitada.
 * Sirve cuando una pantalla Livewire reúne acciones que antes tenían rutas con permisos distintos.
 */
trait ConPermisos
{
    protected function permitido(string $permiso): bool
    {
        $usuario = session('usuario_logueado', []);
        $usuarioId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;
        $permitido = false;

        if ($usuarioId > 0) {
            try {
                $esSistema = app(VerificarUsuarioSistema::class)->ejecutar($usuarioId);
                $funcionalidades = app(EstadoFuncionalidades::class);
                $modulo = $funcionalidades->moduloDePermiso($permiso);
                $habilitada = $modulo === null || $funcionalidades->habilitada($modulo) || ($esSistema && $modulo === 'configuracion');
                $permitido = $habilitada && ($esSistema || app(VerificarPermisoSistema::class)->ejecutar($usuarioId, $permiso));
            } catch (Throwable) {
                $permitido = false;
            }
        }

        return $permitido;
    }

    /** Avisa y devuelve false si el usuario no tiene el permiso. */
    protected function exigirPermiso(string $permiso): bool
    {
        $permitido = $this->permitido($permiso);

        if (! $permitido) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.');
        }

        return $permitido;
    }
}
