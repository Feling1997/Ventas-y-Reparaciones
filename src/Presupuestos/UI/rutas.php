<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Presupuestos (UI-018), con los mismos URI, nombres y middleware que las pantallas anteriores.
 * El ticket y el PDF siguen en routes/web.php con PresupuestosController.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/presupuestos', 'presupuestos::gestion-presupuestos')->name('presupuestos.index');
    Route::livewire('/presupuestos/{id}', 'presupuestos::detalle-presupuesto')->whereNumber('id')->name('presupuestos.show');
});
