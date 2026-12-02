<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Navegacion;

use Illuminate\Contracts\View\View;
use Throwable;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Domain\Valores\SistemasInstalados;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\CuentasCorrientes\Application\ObtenerCantidadVencidasNoLeidas;
use Ventas\Stock\Application\ResumenAlertasStockBajo;
use Ventas\Permisos\Application\VerificarPermisoSistema;
use Ventas\Usuarios\Application\ObtenerTemaUsuario;
use Ventas\Usuarios\Application\VerificarUsuarioSistema;

/**
 * Prepara los datos del layout Tailwind (core::layouts.base): menú, selector de sistema y usuario.
 * Reproduce las mismas reglas de visibilidad que el layout AdminLTE anterior.
 * ARQ-010: cada sistema muestra solo su menú y su Inicio; el selector Ventas/Reparaciones aparece solo si están los dos.
 * UI-031: las pantallas comunes (usuarios, acceso, diagnóstico, backups) se quedan en el sistema desde el que se entró
 * (se recuerda en la sesión como sistema_activo); con un solo sistema instalado siempre es ese.
 * UI-040: modo oscuro elegido por el usuario (temaOscuro).
 * UI-036: alertas sin leer (stock bajo y cuotas vencidas) con su número en la campana del encabezado y en el menú.
 */
final class ComposicionLayout
{
    public function __construct(private readonly MenuNavegacion $menu)
    {
    }

    public function compose(View $view): void
    {
        $sistemas = app(SistemasInstalados::class);
        $esReparaciones = $this->esReparaciones($sistemas);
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
        $alertas = $esReparaciones ? ['stock' => 0, 'vencidas' => 0] : $this->alertas($usuarioId, $puedeVer);
        $navegacion = $this->conContadores($this->menu->construir($esReparaciones, $esSistema, $puedeVerAccion, $estaActiva), $alertas);

        $view->with([
            'navegacion' => $navegacion,
            'sistemaActivo' => $esReparaciones ? 'reparaciones' : 'ventas',
            'mostrarSelector' => $sistemas->ambos(),
            'puedeVerVentas' => $sistemas->instalado(SistemasInstalados::VENTAS) && ($puedeVer('ventas.ver') || $puedeVer('ventas.crear')),
            'puedeVerReparaciones' => $sistemas->instalado(SistemasInstalados::REPARACIONES) && $puedeVer('reparaciones.ver'),
            'inicioUrl' => url($esReparaciones ? '/reparaciones/inicio' : '/inicio'),
            'inicioActivo' => request()->is($esReparaciones ? 'reparaciones/inicio' : 'inicio'),
            'usuarioNombre' => (string) ($usuarioSesion['usuario'] ?? $usuarioSesion['nombre'] ?? ''),
            'alertas' => $alertas + ['total' => $alertas['stock'] + $alertas['vencidas']],
            'temaOscuro' => app(ObtenerTemaUsuario::class)->ejecutar($usuarioId),
        ]);
    }

    /** Pantallas comunes de los dos sistemas: muestran el menú del sistema desde el que se entró. */
    public const PANTALLAS_COMUNES = ['usuarios*', 'configuracion/acceso*', 'sistema/*', 'backups*', 'acceso-administrativo*'];

    private function esReparaciones(SistemasInstalados $sistemas): bool
    {
        $comun = request()->is(...self::PANTALLAS_COMUNES);
        $propia = request()->is('reparaciones*') || request()->is('contactos*') || request()->is('equipos*') ? SistemasInstalados::REPARACIONES : SistemasInstalados::VENTAS;
        $elegido = $comun ? (string) session('sistema_activo', $sistemas->principal()) : $propia;

        if (! $comun) {
            session(['sistema_activo' => $elegido]);
        }

        $esReparaciones = ! $sistemas->instalado(SistemasInstalados::VENTAS)
            || ($sistemas->instalado(SistemasInstalados::REPARACIONES) && $elegido === SistemasInstalados::REPARACIONES);

        return $esReparaciones;
    }

    /**
     * Alertas sin leer del usuario, solo de lo que puede ver.
     *
     * @return array{stock: int, vencidas: int}
     */
    private function alertas(int $usuarioId, callable $puedeVer): array
    {
        $alertas = ['stock' => 0, 'vencidas' => 0];

        if ($usuarioId > 0) {
            try {
                if ($puedeVer('stock.ver')) {
                    $resumen = app(Container::class)->get(ResumenAlertasStockBajo::class)->ejecutar($usuarioId);
                    $alertas['stock'] = max(0, (int) ($resumen['pendientes'] ?? 0));
                }

                if ($puedeVer('cuentascorrientes.ver')) {
                    $alertas['vencidas'] = max(0, (int) app(Container::class)->get(ObtenerCantidadVencidasNoLeidas::class)->ejecutar($usuarioId));
                }
            } catch (Throwable) {
                // Si una consulta falla, se muestra lo que se pudo contar.
            }
        }

        return $alertas;
    }

    /**
     * Agrega el número de alertas sin leer a «Ver stock» y «Ver cuentas», y la suma a su sección.
     *
     * @param array<string, mixed> $navegacion
     * @param array{stock: int, vencidas: int} $alertas
     * @return array<string, mixed>
     */
    private function conContadores(array $navegacion, array $alertas): array
    {
        $porUrl = [url('/stock') => $alertas['stock'], url('/cuentas-corrientes') => $alertas['vencidas']];

        foreach ($navegacion['secciones'] as $s => $seccion) {
            $suma = 0;

            foreach ($seccion['grupos'] as $g => $grupo) {
                foreach ($grupo['acciones'] as $a => $accion) {
                    $contador = $porUrl[$accion['url']] ?? 0;
                    $navegacion['secciones'][$s]['grupos'][$g]['acciones'][$a]['contador'] = $contador;
                    $suma += $contador;
                }
            }

            $navegacion['secciones'][$s]['contador'] = $suma;
        }

        return $navegacion;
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
