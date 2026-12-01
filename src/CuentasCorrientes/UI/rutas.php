<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Cuentas corrientes (UI-019), con los mismos URI, nombres y middleware que las pantallas anteriores.
 * El recibo imprimible y la consulta de vencidas (la usa el aviso del menú del layout anterior) siguen en routes/web.php.
 */

use Illuminate\Support\Facades\Route;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;

Route::middleware([VerificarAutenticacionSistema::class, VerificarPermisoRutaSistema::class])->group(function (): void {
    Route::livewire('/cuentas-corrientes', 'cuentas-corrientes::cuentas-corrientes')->name('cuentas-corrientes.index');
    Route::livewire('/cuentas-corrientes/recibos', 'cuentas-corrientes::recibos')->name('cuentas-corrientes.recibos');
});
