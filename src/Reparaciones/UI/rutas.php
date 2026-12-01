<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Reparaciones (UI-023), con el mismo URI, nombre y middleware que las pantallas anteriores.
 * ARQ-010: /reparaciones/inicio es el Inicio propio de Reparaciones.
 * El ticket, la imagen del encabezado, las métricas y la salud siguen en routes/web.php (ReparacionesController).
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/reparaciones/inicio', 'reparaciones::inicio')->name('reparaciones.inicio');
    Route::livewire('/reparaciones', 'reparaciones::reparaciones')->name('reparaciones.index');
    Route::livewire('/reparaciones/configuracion', 'reparaciones::configuracion')->name('reparaciones.configuracion');
    Route::livewire('/equipos', 'reparaciones::equipos')->name('reparaciones.equipos.index');
});
