<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Livewire;

use Livewire\Attributes\Locked;

/**
 * Impresión en la misma ventana (UI-032): el documento se carga en un marco invisible (<x-ui.imprimir>) y abre el
 * diálogo de impresión de Chrome, donde el usuario elige impresora, PDF o cancelar. Nunca se abre otra pestaña.
 * La dirección la arma siempre el servidor; cada pedido cuenta una vez más para que se pueda reimprimir lo mismo.
 */
trait ConImpresion
{
    #[Locked]
    public ?string $imprimirUrl = null;

    #[Locked]
    public int $imprimirVez = 0;

    protected function mandarAImprimir(string $url, string $parametro = 'imprimir=1'): void
    {
        $this->imprimirUrl = $url . (str_contains($url, '?') ? '&' : '?') . $parametro;
        $this->imprimirVez++;
    }
}
