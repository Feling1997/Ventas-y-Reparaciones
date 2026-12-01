<?php

declare(strict_types=1);

namespace Ventas\Sistema\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Ventas\Core\Domain\Valores\SistemasInstalados;
use Ventas\Sistema\Application\GenerarDiagnosticoSistema;

/**
 * Administrador › Diagnóstico del sistema en Livewire (UI-013). Reemplaza a SistemaController y su vista.
 * Sin estado: el diagnóstico se calcula al dibujar; «Actualizar» vuelve a dibujar sin recargar la página.
 * UI-031: sin Reparaciones instalado no se muestra (ni cuenta) su área.
 */
final class Diagnostico extends Component
{
    public function render(): View
    {
        $diagnostico = app(GenerarDiagnosticoSistema::class)->ejecutar();

        if (! app(SistemasInstalados::class)->instalado(SistemasInstalados::REPARACIONES)) {
            $diagnostico = $this->sinReparaciones($diagnostico);
        }

        $vista = view('sistema::livewire.diagnostico', ['diagnostico' => $diagnostico])
            ->extends('core::layouts.base', ['title' => 'Diagnóstico del sistema'])
            ->section('contenido');

        return $vista;
    }

    /**
     * @param array<string, mixed> $diagnostico
     * @return array<string, mixed>
     */
    private function sinReparaciones(array $diagnostico): array
    {
        $tarjetas = array_values(array_filter(
            (array) $diagnostico['tarjetas'],
            static fn (array $tarjeta): bool => $tarjeta['nombre'] !== 'Comprobaciones de Reparaciones'
        ));
        $estados = array_column($tarjetas, 'estado');
        $diagnostico['tarjetas'] = $tarjetas;
        $diagnostico['historial'] = [];
        $diagnostico['estado_general'] = in_array('ERROR', $estados, true)
            ? 'ERROR'
            : (array_intersect(['WARNING', 'PENDIENTE'], $estados) !== [] ? 'WARNING' : 'OK');

        return $diagnostico;
    }
}
