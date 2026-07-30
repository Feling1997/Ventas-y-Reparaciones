<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\Permisos\Application\VerificarPermisoSistema;

final class VerificarPermisoRutaSistema
{
    public function __construct(
        private readonly Container $container,
        private readonly VerificarPermisoSistema $verificarPermiso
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
        $permiso = $this->permisoDeRuta((string) $request->route()?->getName());
        $esAdministrador = is_array($usuario)
            && in_array(strtoupper((string) ($usuario['rol'] ?? '')), ['ADMIN', 'ADMIN_INTERNO'], true);
        $autorizado = $permiso === null
            || $esAdministrador
            || (is_array($usuario) && $this->verificarPermiso->ejecutar((int) ($usuario['id'] ?? 0), $permiso));

        if ($autorizado) {
            $respuesta = $next($request);
        } elseif ($request->expectsJson()) {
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
            $permiso = $accion === 'pago' ? 'cuentascorrientes.pagos' : 'cuentascorrientes.ver';
        } elseif ($prefijo === 'presupuestos') {
            $permiso = in_array($accion, ['pdf', 'ticket'], true)
                ? 'presupuestos.imprimir'
                : $this->permisoCrud('presupuestos', $accion);
        } elseif ($prefijo === 'exportaciones') {
            $permiso = $accion === 'index' ? 'exportaciones.ver' : 'exportaciones.excel';
        } elseif ($prefijo === 'importaciones') {
            $permiso = 'importaciones.ejecutar';
        } elseif ($prefijo === 'backups' || $prefijo === 'jobs') {
            $permiso = in_array($accion, ['crear', 'backblaze', 'eliminar'], true) ? 'backups.crear' : 'backups.ver';
        } elseif ($prefijo === 'contactos') {
            $permiso = 'reparaciones.contactos';
        } elseif ($prefijo === 'reparaciones') {
            $permiso = $this->permisoReparaciones($accion);
        } elseif ($prefijo === 'configuracion') {
            $permiso = str_starts_with($accion, 'ventas') ? 'configuracion.negocio' : 'configuracion.monedas';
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
