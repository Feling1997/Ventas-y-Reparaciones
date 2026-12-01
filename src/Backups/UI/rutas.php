<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Backups (UI-015), con el mismo URI, nombre y middleware que la pantalla anterior.
 * Las acciones (crear, configurar, subir y eliminar) son acciones Livewire; la descarga sigue en routes/web.php.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::livewire('/backups', 'backups::backups')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])
    ->name('backups.index');
