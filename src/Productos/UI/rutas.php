<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Productos (UI-021), con el mismo URI, nombre y middleware que la pantalla anterior.
 * Las rutas JSON de ProductosController se retiraron: las acciones son del componente Livewire.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/productos', 'productos::productos')->name('productos.index');
});
