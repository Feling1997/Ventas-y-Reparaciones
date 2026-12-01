<?php

declare(strict_types=1);

namespace Ventas\Ventas\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConImpresion;
use Ventas\Ventas\Application\ObtenerComprobanteVenta;

/**
 * Detalle de venta en Livewire (UI-024). Reemplaza NuevaVentaController::show y su vista. Solo lectura (ventas.ver).
 * UI-032: Imprimir y Recibo abren el diálogo de impresión en la misma ventana.
 */
final class DetalleVenta extends Component
{
    use ConImpresion;

    #[Locked]
    public int $id = 0;

    public function mount(int $id): void
    {
        $this->id = $id;
    }

    public function imprimirVenta(): void
    {
        if ($this->id > 0) {
            $this->mandarAImprimir(route('ventas.imprimir', ['id' => $this->id]), 'auto_print=1');
        }
    }

    public function imprimirRecibo(int $id): void
    {
        if ($id > 0) {
            $this->mandarAImprimir(route('cuentas-corrientes.recibo', ['id' => $id]));
        }
    }

    public function render(): View
    {
        $comprobante = app(Container::class)->get(ObtenerComprobanteVenta::class)->ejecutar($this->id);

        $vista = view('ventas::livewire.detalle-venta', [
            'comprobante' => $comprobante,
        ])->extends('core::layouts.base', ['title' => 'Detalle de venta'])->section('contenido');

        return $vista;
    }
}
