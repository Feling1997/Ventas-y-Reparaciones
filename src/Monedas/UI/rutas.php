<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Monedas (UI-002). Las carga UiServiceProvider dentro del grupo web.
 * Las rutas de Monedas que todavía usan MonedasController siguen en routes/web.php hasta su migración (UI-003).
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

Route::livewire('/configuracion/monedas/nombres', 'monedas::nombres')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoSistema::class . ':configuracion.monedas'])
    ->name('monedas.nombres');
