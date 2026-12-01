<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Configuración (UI-009), con los mismos URI, nombres y middleware que las pantallas anteriores.
 * Configuración › Datos del negocio (UI-012) también aquí; la imagen (configuracion.ventas.imagen) sigue en routes/web.php
 * con ConfiguracionController porque la usan los comprobantes.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

Route::livewire('/configuracion/acceso', 'configuracion::acceso-instalacion')
    ->middleware(VerificarAutenticacionSistema::class)
    ->name('configuracion.acceso.index');

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/configuracion/funcionalidades', 'configuracion::funcionalidades')
        ->name('configuracion.funcionalidades.index');
    Route::livewire('/configuracion', 'configuracion::financiacion')
        ->middleware(VerificarPermisoSistema::class . ':configuracion.monedas')
        ->name('configuracion.index');
    Route::livewire('/configuracion/ventas', 'configuracion::datos-negocio')
        ->middleware(VerificarPermisoSistema::class . ':configuracion.negocio')
        ->name('configuracion.ventas');
});
