<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\UI\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Exportaciones\Application\GenerarCsvBalanzaSystel;
use Ventas\Exportaciones\Application\GenerarReporteExportacion;

/**
 * Exportaciones › Centro de reportes en Livewire (UI-017). Reemplaza la vista, el CSS y el JavaScript de ExportacionesController::index.
 * Imprimir abre el reporte en otra pestaña (el reporte trae su botón Imprimir); Excel descarga; la balanza Systel
 * se descarga desde una acción y avisa cuántos productos se exportaron, como antes.
 */
final class CentroReportes extends Component
{
    use ConPermisos;

    public string $desde = '';

    public string $hasta = '';

    public string $cliente = '';

    public string $producto = '';

    public string $listaPrecio = 'todas';

    public function mount(): void
    {
        Storage::disk('local')->makeDirectory('exportaciones');
        Storage::disk('local')->makeDirectory('importaciones');
        $this->limpiar();
    }

    public function limpiar(): void
    {
        $this->desde = date('Y-m-01');
        $this->hasta = date('Y-m-d');
        $this->cliente = '';
        $this->producto = '';
        $this->listaPrecio = 'todas';
    }

    public function balanzaSystel(): ?StreamedResponse
    {
        $respuesta = null;

        if ($this->exigirPermiso('exportaciones.excel')) {
            $archivo = app(Container::class)->get(GenerarCsvBalanzaSystel::class)->ejecutar();
            $this->dispatch('aviso', tipo: 'info', mensaje: 'Exportados: ' . $archivo['exportados'] . '. Excluidos: ' . $archivo['excluidos'] . ' por PLU o precio no compatible.');
            $contenido = (string) $archivo['contenido'];
            $respuesta = response()->streamDownload(static function () use ($contenido): void {
                echo $contenido;
            }, (string) $archivo['nombre'], ['Content-Type' => 'text/csv; charset=Windows-1252']);
        }

        return $respuesta;
    }

    public function render(): View
    {
        $filtros = [
            'desde' => $this->desde,
            'hasta' => $this->hasta,
            'cliente' => $this->cliente,
            'producto' => $this->producto,
            'tipo_lista_precio' => $this->listaPrecio,
        ];

        $vista = view('exportaciones::livewire.centro-reportes', [
            'catalogo' => app(Container::class)->get(GenerarReporteExportacion::class)->catalogo(),
            'filtros' => array_filter($filtros, static fn (string $valor): bool => $valor !== ''),
            'puedeExportar' => $this->permitido('exportaciones.excel'),
        ])->extends('core::layouts.base', ['title' => 'Exportaciones'])->section('contenido');

        return $vista;
    }
}
