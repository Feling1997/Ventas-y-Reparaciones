<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Exportaciones (UI-017), con el mismo URI, nombre y middleware que la pantalla anterior.
 * El reporte imprimible, el Excel, la balanza Systel y las tareas siguen en routes/web.php con ExportacionesController.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::livewire('/exportaciones', 'exportaciones::centro-reportes')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])
    ->name('exportaciones.index');
