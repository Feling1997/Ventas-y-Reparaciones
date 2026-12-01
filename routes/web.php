<?php

use Ventas\Auth\UI\Http\Controllers\LoginController;
use Ventas\Auth\UI\Http\Controllers\LogoutController;
use Ventas\Auth\UI\Http\Controllers\AccesoAdministrativoController;
use Ventas\Backups\UI\Http\Controllers\BackupsController;
use Ventas\Configuracion\UI\Http\Controllers\ConfiguracionController;
use Ventas\CuentasCorrientes\UI\Http\Controllers\CuentasCorrientesController;
use Ventas\Exportaciones\UI\Http\Controllers\ExportacionesController;
use Ventas\Presupuestos\UI\Http\Controllers\PresupuestosController;
use Ventas\Reparaciones\UI\Http\Controllers\ReparacionesController;
use Ventas\Ventas\UI\Http\Controllers\NuevaVentaController;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema as VerificarPermisoSistemaMiddleware;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;
use Ventas\Core\UI\Http\Middleware\VerificarSistemaInstalado;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Ventas\Auth\Application\ResolverRutaInicial;
use Ventas\Backups\Infrastructure\RegistroBackups;
use Ventas\Clientes\Infrastructure\RegistroClientes;
use Ventas\Configuracion\Infrastructure\RegistroConfiguracion;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\CuentasCorrientes\Infrastructure\RegistroCuentasCorrientes;
use Ventas\Presupuestos\Infrastructure\RegistroPresupuestos;
use Ventas\Productos\Infrastructure\RegistroProductos;
use Ventas\Stock\Infrastructure\RegistroStock;
use Ventas\Usuarios\Application\GuardarUsuarioCore;
use Ventas\Ventas\Infrastructure\RegistroVentas;

Route::get('/', function (Request $request, ResolverRutaInicial $resolverRutaInicial) {
    $usuario = $request->session()->get('usuario_logueado', []);
    $destino = $resolverRutaInicial->ejecutar(is_array($usuario) ? $usuario : []);

    return redirect($destino);
})->middleware(VerificarAutenticacionSistema::class)->name('inicio');

Route::get('/estado', function () {
    return response()->json([
        'laravel' => 'ok',
    ]);
});

Route::get('/estado-modulos', function (Container $container) {
    return response()->json([
        'laravel' => 'ok',
        'container' => $container instanceof Container ? 'ok' : 'error',
        'usuarios' => class_exists(GuardarUsuarioCore::class),
        'clientes' => class_exists(RegistroClientes::class),
        'productos' => class_exists(RegistroProductos::class),
        'stock' => class_exists(RegistroStock::class),
        'ventas' => class_exists(RegistroVentas::class),
        'configuracion' => class_exists(RegistroConfiguracion::class),
        'backups' => class_exists(RegistroBackups::class),
        'presupuestos' => class_exists(RegistroPresupuestos::class),
        'cuentascorrientes' => class_exists(RegistroCuentasCorrientes::class),
    ]);
});

Route::view('/sistema/livewire', 'sistema::prueba-livewire')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoSistemaMiddleware::class.':backups.ver'])
    ->name('sistema.livewire');
Route::view('/interfaz/muestra', 'core::muestra')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoSistemaMiddleware::class.':configuracion.monedas'])
    ->name('core.muestra');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', LogoutController::class)->name('logout');
Route::get('/acceso-administrativo', [AccesoAdministrativoController::class, 'create'])
    ->middleware(VerificarAutenticacionSistema::class)
    ->name('acceso.administrativo.create');
Route::post('/acceso-administrativo', [AccesoAdministrativoController::class, 'store'])
    ->middleware(VerificarAutenticacionSistema::class)
    ->name('acceso.administrativo.store');
Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    // Comunes a los dos sistemas.
    Route::get('/backups/{id}', [BackupsController::class, 'descargar'])->name('backups.descargar');
    Route::get('/jobs/{id}', [BackupsController::class, 'estadoJob'])->whereUuid('id')->name('jobs.estado');

    // Solo Ventas: responden 404 si Ventas no está instalado (ARQ-010).
    Route::middleware(VerificarSistemaInstalado::class.':ventas')->group(function (): void {
        Route::get('/ventas/{id}/imprimir', [NuevaVentaController::class, 'imprimir'])
            ->whereNumber('id')
            ->name('ventas.imprimir');
        Route::get('/cuentas-corrientes/recibos/{id}', [CuentasCorrientesController::class, 'recibo'])
            ->whereNumber('id')
            ->name('cuentas-corrientes.recibo');
        Route::get('/presupuestos/{id}/pdf', [PresupuestosController::class, 'pdf'])
            ->whereNumber('id')
            ->name('presupuestos.pdf');
        Route::get('/presupuestos/{id}/ticket', [PresupuestosController::class, 'ticket'])
            ->whereNumber('id')
            ->name('presupuestos.ticket');
        Route::get('/exportaciones/reportes/{reporte}', [ExportacionesController::class, 'reporte'])
            ->where('reporte', '[a-z0-9-]+')
            ->name('exportaciones.reportes.mostrar');
        Route::get('/exportaciones/balanza-systel', [ExportacionesController::class, 'balanzaSystel'])
            ->name('exportaciones.balanza-systel');
        Route::post('/exportaciones/productos', [ExportacionesController::class, 'exportarProductos'])->name('exportaciones.productos');
        Route::post('/exportaciones/stock', [ExportacionesController::class, 'exportarStock'])->name('exportaciones.stock');
        Route::post('/exportaciones/clientes', [ExportacionesController::class, 'exportarClientes'])->name('exportaciones.clientes');
        Route::post('/exportaciones/ventas', [ExportacionesController::class, 'exportarVentas'])->name('exportaciones.ventas');
        Route::post('/importaciones/productos', [ExportacionesController::class, 'importarProductos'])->name('importaciones.productos');
        Route::post('/importaciones/stock', [ExportacionesController::class, 'importarStock'])->name('importaciones.stock');
        Route::post('/importaciones/clientes', [ExportacionesController::class, 'importarClientes'])->name('importaciones.clientes');
        Route::get('/configuracion/ventas/imagen', [ConfiguracionController::class, 'imagenVentas'])
            ->middleware(VerificarPermisoSistemaMiddleware::class.':configuracion.negocio')
            ->name('configuracion.ventas.imagen');
    });

    // Solo Reparaciones: responden 404 si Reparaciones no está instalado (ARQ-010).
    Route::middleware(VerificarSistemaInstalado::class.':reparaciones')->group(function (): void {
        Route::get('/reparaciones/metricas', [ReparacionesController::class, 'metricas'])->name('reparaciones.metricas');
        Route::get('/reparaciones/salud', [ReparacionesController::class, 'salud'])->name('reparaciones.salud');
        Route::get('/reparaciones/configuracion/imagen', [ReparacionesController::class, 'imagenConfiguracion'])->name('reparaciones.configuracion.imagen');
        Route::get('/reparaciones/{id}/ticket', [ReparacionesController::class, 'ticket'])->whereNumber('id')->name('reparaciones.ticket');
    });
});
