<?php

declare(strict_types=1);

namespace Ventas\Sistema\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Componente de comprobación de la instalación de Livewire 4 (UI-005).
 * Sin lógica de negocio: solo demuestra que renderiza y responde a una acción.
 */
final class PruebaLivewire extends Component
{
    public int $contador = 0;

    public function incrementar(): void
    {
        $this->contador++;
    }

    public function render(): View
    {
        $vista = view('sistema::livewire.prueba-livewire');

        return $vista;
    }
}
