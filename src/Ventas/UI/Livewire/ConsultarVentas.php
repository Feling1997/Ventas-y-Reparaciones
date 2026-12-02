<?php

declare(strict_types=1);

namespace Ventas\Ventas\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConImpresion;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\Ventas\Application\ConsultarVentas as CasoConsultarVentas;
use Ventas\Ventas\Application\ObtenerComprobanteVenta;

/**
 * Consultar ventas en Livewire (UI-024). Reemplaza NuevaVentaController::consultar, su vista y el listado AJAX.
 * Paginado en el servidor por el caso de uso, con búsqueda, fechas, tipo de comprobante y orden en la dirección.
 * UI-032: Ver detalle abre la venta en una ventana flotante de la misma página; Imprimir y Recibo abren el diálogo de
 * impresión de Chrome en la misma ventana (sin otra pestaña). ?ver=ID abre ese detalle al entrar.
 */
final class ConsultarVentas extends Component
{
    use ConImpresion;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;

    public const TIPOS = [97 => 'Ticket'];

    public const PLANES = ['CONTADO' => 'Contado', 'CUENTA_CORRIENTE' => 'Cuenta corriente'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(as: 'fecha_desde', except: '')]
    public string $desde = '';

    #[Url(as: 'fecha_hasta', except: '')]
    public string $hasta = '';

    #[Url(as: 'tipo_comprobante', except: '0')]
    public string $tipo = '0';

    #[Url(except: 'fecha')]
    public string $sort = 'fecha';

    #[Url(except: 'desc')]
    public string $direction = 'desc';

    #[Locked]
    public ?int $detalleId = null;

    /** El Inicio abre una venta reciente con ?ver=ID: se ve en la ventana flotante sobre el listado. */
    public function mount(): void
    {
        $ver = (int) request()->query('ver', '0');
        $this->detalleId = $ver > 0 ? $ver : null;
    }

    public function verDetalle(int $id): void
    {
        $this->detalleId = $id > 0 ? $id : null;
    }

    public function cerrarDetalle(): void
    {
        $this->detalleId = null;
    }

    public function imprimirVenta(int $id): void
    {
        if ($id > 0) {
            $this->mandarAImprimir(route('ventas.imprimir', ['id' => $id]), 'auto_print=1');
        }
    }

    public function imprimirRecibo(int $id): void
    {
        if ($id > 0) {
            $this->mandarAImprimir(route('cuentas-corrientes.recibo', ['id' => $id]));
        }
    }

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['q', 'desde', 'hasta', 'tipo'], true)) {
            $this->resetPage();
        }
    }

    public function ordenar(string $columna): void
    {
        $this->direction = $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $columna;
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset('q', 'desde', 'hasta', 'tipo');
        $this->resetPage();
    }

    public function render(): View
    {
        if ($this->hayPedidoLetra()) {
            $todas = app(Container::class)->get(CasoConsultarVentas::class)->ejecutar([
                'q' => trim($this->q),
                'fecha_desde' => $this->desde,
                'fecha_hasta' => $this->hasta,
                'tipo_comprobante' => max(0, (int) $this->tipo),
                'sort' => $this->sort,
                'direction' => $this->direction,
                'todos' => true,
            ]);
            $this->aplicarLetra((array) $todas['items'], static fn (array $venta): string => (string) ($venta['cliente_nombre'] ?? ''));
        }

        $resultado = app(Container::class)->get(CasoConsultarVentas::class)->ejecutar([
            'q' => trim($this->q),
            'fecha_desde' => $this->desde,
            'fecha_hasta' => $this->hasta,
            'tipo_comprobante' => max(0, (int) $this->tipo),
            'sort' => $this->sort,
            'direction' => $this->direction,
            'pagina' => (int) $this->getPage(),
            'por_pagina' => $this->porPaginaValido(),
        ]);
        $this->sort = (string) $resultado['sort'];
        $this->direction = (string) $resultado['direction'];
        $total = (int) $resultado['total'];
        $porPagina = max(1, (int) $resultado['por_pagina']);

        $vista = view('ventas::livewire.consultar-ventas', [
            'ventas' => (array) $resultado['items'],
            'total' => $total,
            'pagina' => (int) $resultado['pagina'],
            'paginas' => max(1, (int) ceil($total / $porPagina)),
            'puedeCrear' => $this->permitido('ventas.crear'),
            'comprobante' => $this->detalleId !== null ? app(Container::class)->get(ObtenerComprobanteVenta::class)->ejecutar($this->detalleId) : null,
        ])->extends('core::layouts.base', ['title' => 'Consultar ventas'])->section('contenido');

        return $vista;
    }
}
