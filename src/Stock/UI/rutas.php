<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Stock (UI-022), con el mismo URI, nombre y middleware que la pantalla anterior.
 * La consulta de alertas (stock.alertas) sigue en routes/web.php para el aviso del menú del diseño anterior.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/stock', 'stock::stock')->name('stock.index');
});
