<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Ventas\Core\UI\Livewire\ConImpresion;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Livewire\WithPagination;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Presupuestos\Application\ListarPresupuestosVista;

/**
 * Presupuestos en Livewire (UI-018). Reemplaza a PresupuestosController::index, su vista y su JavaScript.
 * Listado paginado (5 a 25 filas, 10 de entrada) con búsqueda y orden; «Ver detalle» abre el presupuesto en un modal e «Imprimir» abre el ticket.
 */
final class GestionPresupuestos extends Component
{
    use ConDetallePresupuesto;
    use ConImpresion;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;


    private const COLUMNAS = ['id', 'cliente', 'fecha', 'subtotal', 'descuento', 'total'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'id')]
    public string $sort = 'id';

    #[Url(except: 'desc')]
    public string $direction = 'desc';

    #[Locked]
    public ?int $detalleId = null;

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function ordenar(string $columna): void
    {
        if (in_array($columna, self::COLUMNAS, true)) {
            $this->direction = $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $columna;
            $this->resetPage();
        }
    }

    public function limpiar(): void
    {
        $this->q = '';
        $this->resetPage();
    }

    public function verDetalle(int $id): void
    {
        $this->detalleId = $id;
    }

    public function cerrarDetalle(): void
    {
        $this->detalleId = null;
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
        $sort = in_array($this->sort, self::COLUMNAS, true) ? $this->sort : 'id';
        $direction = $this->direction === 'asc' ? 'asc' : 'desc';
        $todos = app(Container::class)->get(ListarPresupuestosVista::class)->ejecutar(trim($this->q), $sort, $direction);
        $this->aplicarLetra($todos, static fn (array $presupuesto): string => (string) ($presupuesto['cliente'] ?? ''));
        $total = count($todos);
        $paginas = max(1, (int) ceil($total / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);

        $vista = view('presupuestos::livewire.gestion-presupuestos', [
            'presupuestos' => array_slice($todos, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido()),
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => $paginas,
            'detalle' => $this->detalleId !== null ? $this->datosPresupuesto($this->detalleId) : null,
        ])->extends('core::layouts.base', ['title' => 'Presupuestos'])->section('contenido');

        return $vista;
    }
}
