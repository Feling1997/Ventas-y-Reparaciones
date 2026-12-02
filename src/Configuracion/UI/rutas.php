<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Configuración (UI-009), con los mismos URI, nombres y middleware que las pantallas anteriores.
 * Configuración › Datos del negocio (UI-012) también aquí; la imagen (configuracion.ventas.imagen) sigue en routes/web.php
 * con ConfiguracionController porque la usan los comprobantes.
 * Funcionalidades (módulos de Ventas), Financiación y Datos del negocio de Ventas responden 404 si Ventas no está instalado (ARQ-010); Reparaciones tiene los suyos.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Core\UI\Http\Middleware\VerificarSistemaInstalado;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

Route::livewire('/configuracion/acceso', 'configuracion::acceso-instalacion')
    ->middleware(VerificarAutenticacionSistema::class)
    ->name('configuracion.acceso.index');

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/configuracion/funcionalidades', 'configuracion::funcionalidades')
        ->middleware(VerificarSistemaInstalado::class . ':ventas')
        ->name('configuracion.funcionalidades.index');
    Route::livewire('/configuracion', 'configuracion::financiacion')
        ->middleware([VerificarSistemaInstalado::class . ':ventas', VerificarPermisoSistema::class . ':configuracion.monedas'])
        ->name('configuracion.index');
    Route::livewire('/configuracion/ventas', 'configuracion::datos-negocio')
        ->middleware([VerificarSistemaInstalado::class . ':ventas', VerificarPermisoSistema::class . ':configuracion.negocio'])
        ->name('configuracion.ventas');
});
