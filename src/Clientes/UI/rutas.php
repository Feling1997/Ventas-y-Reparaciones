<?php

declare(strict_types=1);

/* Rutas de la UI de Clientes (UI-010): mismo URI, nombre y permiso que la pantalla anterior; cada acción verifica su permiso. */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

Route::livewire('/clientes', 'clientes::gestion-clientes')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoSistema::class . ':clientes.ver'])
    ->name('clientes.index');
