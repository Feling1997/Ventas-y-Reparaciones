<?php

declare(strict_types=1);

/*
 * Ruta de Inicio (UI-026), con el mismo URI, nombre y middleware que la pantalla anterior.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::livewire('/inicio', 'inicio::inicio')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])
    ->name('inicio.index');
