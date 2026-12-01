<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Sistema (UI-013), con el mismo URI, nombre y middleware que la pantalla anterior.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

Route::livewire('/sistema/diagnostico', 'sistema::diagnostico')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoSistema::class . ':backups.ver'])
    ->name('sistema.diagnostico');
