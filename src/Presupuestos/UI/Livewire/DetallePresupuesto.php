<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Ventas\Core\UI\Livewire\ConImpresion;

/**
 * Presupuesto › detalle en Livewire (UI-018). Reemplaza a PresupuestosController::show y su vista; misma ruta presupuestos.show.
 */
final class DetallePresupuesto extends Component
{
    use ConDetallePresupuesto;
    use ConImpresion;

    #[Locked]
    public int $id = 0;

    public function mount(int $id): void
    {
        $this->id = $id;
    }

    /** Imprimir: diálogo de impresión de Chrome en la misma ventana (UI-032). */
    public function imprimirPresupuesto(int $id): void
    {
        if ($id > 0) {
            $this->mandarAImprimir(route('presupuestos.ticket', ['id' => $id]), 'auto_print=1');
        }
    }

    public function render(): View
    {
        $vista = view('presupuestos::livewire.detalle-presupuesto', ['detalle' => $this->datosPresupuesto($this->id)])
            ->extends('core::layouts.base', ['title' => 'Presupuesto'])
            ->section('contenido');

        return $vista;
    }
}
