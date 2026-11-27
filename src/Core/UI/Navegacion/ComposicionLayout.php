<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Navegacion;

use Illuminate\Contracts\View\View;
use Throwable;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Permisos\Application\VerificarPermisoSistema;
use Ventas\Usuarios\Application\VerificarUsuarioSistema;

/**
 * Prepara los datos del layout Tailwind (core::layouts.base): menú, selector de sistema y usuario.
 * Reproduce las mismas reglas de visibilidad que el layout AdminLTE actual.
 */
final class ComposicionLayout
{
    public function __construct(private readonly MenuNavegacion $menu)
    {
    }

    public function compose(View $view): void
    {
        $esReparaciones = request()->is('reparaciones*') || request()->is('contactos*') || request()->is('equipos*');
        $usuarioSesion = $this->usuarioSesion();
        $usuarioId = (int) ($usuarioSesion['id'] ?? 0);
        $esSistema = $usuarioId > 0 && app(VerificarUsuarioSistema::class)->ejecutar($usuarioId);
        $puedeVer = $this->evaluadorPermisos($usuarioSesion, $esSistema);
        $puedeVerAccion = static function (array $accion) use ($puedeVer, $usuarioSesion): bool {
            $visibleAccesoLocal = ! empty($accion['acceso_local']) && ! empty($usuarioSesion['acceso_local']);
            $visible = $visibleAccesoLocal || $puedeVer(
                $accion['permiso'] ?? null,
                $accion['funcionalidad'] ?? null,
                (bool) ($accion['solo_sistema'] ?? false)
            );

            return $visible;
        };
        $estaActiva = static function (string $patron): bool {
            $activa = request()->is($patron);

            return $activa;
        };
        $navegacion = $this->menu->construir($esReparaciones, $esSistema, $puedeVerAccion, $estaActiva);

        $view->with([
            'navegacion' => $navegacion,
            'sistemaActivo' => $esReparaciones ? 'reparaciones' : 'ventas',
            'puedeVerVentas' => $puedeVer('ventas.ver') || $puedeVer('ventas.crear'),
            'puedeVerReparaciones' => $puedeVer('reparaciones.ver'),
            'usuarioNombre' => (string) ($usuarioSesion['usuario'] ?? $usuarioSesion['nombre'] ?? ''),
        ]);
    }

    /** @return array<string, mixed> */
    private function usuarioSesion(): array
    {
        $usuario = session('usuario_logueado');
        $resultado = is_array($usuario) ? $usuario : [];

        if ($resultado === [] && isset($_SESSION['usuario_logueado']) && is_array($_SESSION['usuario_logueado'])) {
            $resultado = $_SESSION['usuario_logueado'];
        }

        return $resultado;
    }

    /**
     * @param array<string, mixed> $usuarioSesion
     * @return callable(?string, string|array<int, string>|null=, bool=): bool
     */
    private function evaluadorPermisos(array $usuarioSesion, bool $esSistema): callable
    {
        $estadoFuncionalidades = app(EstadoFuncionalidades::class);
        $evaluador = static function (
            ?string $permiso,
            string|array|null $funcionalidad = null,
            bool $soloSistema = false
        ) use ($usuarioSesion, $esSistema, $estadoFuncionalidades): bool {
            $modulos = is_array($funcionalidad)
                ? $funcionalidad
                : [$funcionalidad ?? ($permiso !== null ? $estadoFuncionalidades->moduloDePermiso($permiso) : null)];
            $habilitada = true;

            foreach ($modulos as $modulo) {
                $habilitada = $habilitada && ($modulo === null || $estadoFuncionalidades->habilitada((string) $modulo));
            }

            $permitido = $habilitada && (! $soloSistema || $esSistema) && $esSistema;

            if (! $permitido && ! $soloSistema && $habilitada && isset($usuarioSesion['id']) && $permiso !== null) {
                try {
                    $permitido = app(VerificarPermisoSistema::class)->ejecutar((int) $usuarioSesion['id'], $permiso);
                } catch (Throwable) {
                    $permitido = false;
                }
            }

            return $permitido;
        };

        return $evaluador;
    }
}
