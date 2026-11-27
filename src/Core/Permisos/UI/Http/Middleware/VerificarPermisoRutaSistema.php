<?php

declare(strict_types=1);

namespace Ventas\Core\Permisos\UI\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\Permisos\Application\VerificarPermisoSistema;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class VerificarPermisoRutaSistema
{
    public function __construct(
        private readonly Container $container,
        private readonly VerificarPermisoSistema $verificarPermiso,
        private readonly EstadoFuncionalidades $estadoFuncionalidades,
        private readonly VerificarUsuarioSistema $verificarUsuarioSistema
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var ObtenerSesionActual $obtenerSesion */
        $obtenerSesion = $this->container->get(ObtenerSesionActual::class);
        $usuario = $obtenerSesion->ejecutar();
        $ruta = (string) $request->route()?->getName();
        $permiso = $this->permisoDeRuta($ruta);
        $usuarioId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;
        $esSistema = $usuarioId > 0 && $this->verificarUsuarioSistema->ejecutar($usuarioId);
        $modulo = $this->estadoFuncionalidades->moduloDeRuta($ruta);
        $rutaCentral = str_starts_with($ruta, 'configuracion.funcionalidades');
        $funcionalidadHabilitada = $modulo === null
            || $this->estadoFuncionalidades->habilitada($modulo)
            || ($esSistema && $modulo === 'configuracion');
        $autorizado = $funcionalidadHabilitada
            && (! $rutaCentral || $esSistema)
            && ($permiso === null
                || $esSistema
                || ($usuarioId > 0 && $this->verificarPermiso->ejecutar($usuarioId, $permiso)));

        if ($autorizado) {
            $respuesta = $next($request);
        } elseif ($request->expectsJson() || $request->ajax()) {
            $respuesta = response()->json(['ok' => false, 'message' => 'Acceso denegado.'], 403);
        } else {
            $respuesta = response('Acceso denegado.', 403);
        }

        return $respuesta;
    }

    private function permisoDeRuta(string $ruta): ?string
    {
        $permiso = null;
        $prefijo = explode('.', $ruta)[0] ?? '';
        $accion = str_contains($ruta, '.') ? substr($ruta, (int) strpos($ruta, '.') + 1) : '';

        if ($prefijo === 'productos') {
            $permiso = $this->permisoCrud('productos', $accion);
        } elseif ($prefijo === 'stock') {
            $permiso = $accion === 'sumar' ? 'stock.movimientos' : $this->permisoCrud('stock', $accion);
        } elseif ($prefijo === 'ventas') {
            $permiso = $accion === 'imprimir'
                ? 'ventas.imprimir'
                : (in_array($accion, ['consultar', 'show'], true) ? 'ventas.ver' : 'ventas.crear');
        } elseif ($prefijo === 'cuentas-corrientes') {
            $permiso = in_array($accion, ['pago', 'recibos.anular'], true)
                ? 'cuentascorrientes.pagos'
                : 'cuentascorrientes.ver';
        } elseif ($prefijo === 'presupuestos') {
            $permiso = in_array($accion, ['pdf', 'ticket'], true)
                ? 'presupuestos.imprimir'
                : $this->permisoCrud('presupuestos', $accion);
        } elseif ($prefijo === 'exportaciones') {
            $permiso = $accion === 'index' ? 'exportaciones.ver' : 'exportaciones.excel';
        } elseif ($prefijo === 'importaciones') {
            $permiso = 'importaciones.ejecutar';
        } elseif ($prefijo === 'backups' || $prefijo === 'jobs') {
            $permiso = in_array($accion, ['crear', 'backblaze', 'eliminar', 'configuracion.guardar'], true) ? 'backups.crear' : 'backups.ver';
        } elseif ($prefijo === 'contactos') {
            $permiso = 'reparaciones.contactos';
        } elseif ($prefijo === 'reparaciones') {
            $permiso = $this->permisoReparaciones($accion);
        } elseif ($prefijo === 'configuracion') {
            $permiso = str_starts_with($accion, 'ventas') ? 'configuracion.negocio' : 'configuracion.monedas';
        } elseif ($prefijo === 'estadisticas') {
            $permiso = 'estadisticas.ver';
        } elseif ($prefijo === 'usuarios') {
            $permiso = $this->permisoCrud('usuarios', $accion);
        }

        return $permiso;
    }

    private function permisoCrud(string $modulo, string $accion): string
    {
        $operacion = 'ver';

        if ($accion === 'store') {
            $operacion = 'crear';
        } elseif (in_array($accion, ['update', 'activo'], true)) {
            $operacion = 'editar';
        } elseif ($accion === 'destroy') {
            $operacion = 'eliminar';
        }

        return $modulo . '.' . $operacion;
    }

    private function permisoReparaciones(string $accion): string
    {
        $permiso = 'reparaciones.ver';

        if ($accion === 'store') {
            $permiso = 'reparaciones.crear';
        } elseif (in_array($accion, ['update', 'entregar'], true)) {
            $permiso = 'reparaciones.editar';
        } elseif ($accion === 'destroy') {
            $permiso = 'reparaciones.eliminar';
        } elseif (str_starts_with($accion, 'configuracion')) {
            $permiso = 'reparaciones.configuracion';
        } elseif (str_starts_with($accion, 'equipos')) {
            $permiso = 'reparaciones.equipos';
        } elseif (str_starts_with($accion, 'contactos')) {
            $permiso = 'reparaciones.contactos';
        }

        return $permiso;
    }
}
