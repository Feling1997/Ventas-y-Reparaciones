<?php

declare(strict_types=1);

/* Rutas de la UI de Usuarios (UI-011): mismo URI, nombre y middleware que la pantalla anterior; cada acción verifica su permiso. */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

Route::livewire('/usuarios', 'usuarios::gestion-usuarios')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class, VerificarPermisoSistema::class . ':usuarios.ver'])
    ->name('usuarios.index');
