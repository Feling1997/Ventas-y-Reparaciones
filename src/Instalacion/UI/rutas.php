<?php

declare(strict_types=1);

/*
 * Rutas de la UI de Instalación (UI-014), con el mismo URI y nombre que la pantalla anterior (sin sesión, como antes).
 * Las acciones de preparar y guardar el modo reemplazan a las rutas POST instalacion.preparar e instalacion.modo.
 */

use Illuminate\Support\Facades\Route;

Route::livewire('/instalacion', 'instalacion::instalacion')->name('instalacion.index');
