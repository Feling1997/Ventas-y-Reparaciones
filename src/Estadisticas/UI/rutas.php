<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Estadísticas (UI-016), con el mismo URI, nombre y middleware que la pantalla anterior.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::livewire('/estadisticas', 'estadisticas::estadisticas')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])
    ->name('estadisticas.index');
