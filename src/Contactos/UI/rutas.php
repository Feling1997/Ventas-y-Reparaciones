<?php

declare(strict_types=1);

/* Rutas de la UI de Contactos (UI-010): mismo URI, nombre y middleware que la pantalla anterior (permiso reparaciones.contactos por nombre de ruta). */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::livewire('/contactos', 'contactos::gestion-contactos')
    ->middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])
    ->name('contactos.index');
