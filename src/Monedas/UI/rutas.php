<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Monedas (UI-002). Las carga UiServiceProvider dentro del grupo web.
 * Pantalla Configuración › Monedas en Livewire (UI-008), con el mismo URI, nombre y permiso que la anterior.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

Route::livewire('/configuracion/monedas', 'monedas::gestion-monedas')
    ->middleware(VerificarPermisoSistema::class . ':configuracion.monedas')
    ->name('configuracion.monedas.index');

Route::livewire('/configuracion/monedas/nombres', 'monedas::nombres')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoSistema::class . ':configuracion.monedas'])
    ->name('monedas.nombres');
