<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Ventas (UI-024), con el mismo URI, nombre y middleware que las pantallas anteriores.
 * La impresión del ticket (ventas.imprimir) sigue en routes/web.php (NuevaVentaController).
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/ventas', 'ventas::consultar-ventas')->name('ventas.consultar');
    Route::livewire('/ventas/nueva', 'ventas::nueva-venta')->name('ventas.nueva');
    Route::livewire('/ventas/{id}', 'ventas::detalle-venta')->whereNumber('id')->name('ventas.show');
});
