<?php

declare(strict_types=1);

namespace Ventas\Monedas\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Página Livewire piloto de UI-002: se registra desde src/Monedas/UI/rutas.php con Route::livewire
 * y se resuelve como monedas::nombres. Compone el componente monedas::editar-nombre-moneda.
 */
final class Nombres extends Component
{
    public function render(): View
    {
        $vista = view('monedas::livewire.nombres')
            ->extends('core::layouts.base', ['title' => 'Nombres de monedas'])
            ->section('contenido');

        return $vista;
    }
}
