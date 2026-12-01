<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Livewire;

use Livewire\Attributes\Url;

/**
 * Cuántas filas ver en cada listado (UI-033): 5, 10, 15, 20 o 25, siempre 10 de entrada. Lo elige el pie de la
 * tabla (<x-ui.paginacion>) y queda en la dirección. Cualquier otro valor vuelve a 10. Requiere WithPagination.
 */
trait ConPorPagina
{
    #[Url(except: PorPagina::DEFECTO)]
    public int $porPagina = PorPagina::DEFECTO;

    public function updatedPorPagina(): void
    {
        $this->porPagina = $this->porPaginaValido();
        $this->resetPage();
    }

    protected function porPaginaValido(): int
    {
        $valido = in_array($this->porPagina, PorPagina::OPCIONES, true) ? $this->porPagina : PorPagina::DEFECTO;

        return $valido;
    }
}
