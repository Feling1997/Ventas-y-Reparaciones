<?php

declare(strict_types=1);

namespace Ventas\Configuracion\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use RuntimeException;
use Ventas\Configuracion\Application\ActualizarConfiguracionInstalacion;
use Ventas\Configuracion\Application\ConsultarConfiguracionInstalacion;
use Ventas\Core\UI\Livewire\ConAvisos;

/**
 * Configuración › Funcionalidades de la instalación en Livewire (UI-009). Reemplaza a FuncionalidadesController.
 * Si el guardado falla, los interruptores vuelven al último estado guardado, como en la pantalla anterior.
 */
final class Funcionalidades extends Component
{
    use ConAvisos;

    /** @var array<string, bool> */
    public array $habilitadas = [];

    /** @var array<string, bool> */
    public array $guardadas = [];

    public function mount(): void
    {
        $datos = app(ConsultarConfiguracionInstalacion::class)->ejecutar($this->actorId());

        foreach ($datos['funcionalidades'] as $codigo => $funcionalidad) {
            $this->habilitadas[(string) $codigo] = (bool) $funcionalidad['habilitada'];
        }

        $this->guardadas = $this->habilitadas;
    }

    public function guardar(): void
    {
        $seleccion = [];

        foreach ($this->habilitadas as $codigo => $habilitada) {
            if ($habilitada) {
                $seleccion[$codigo] = '1';
            }
        }

        $actorId = $this->actorId();
        $guardado = $this->ejecutarConAviso(function () use ($seleccion, $actorId): void {
            app(ActualizarConfiguracionInstalacion::class)->ejecutar(['funcionalidades' => $seleccion], $actorId);
        }, 'Configuración actualizada correctamente.', [RuntimeException::class], campoError: 'general');

        if ($guardado) {
            $this->guardadas = $this->habilitadas;
        } else {
            $this->habilitadas = $this->guardadas;
        }
    }

    public function render(): View
    {
        $catalogo = [];

        foreach (app(ConsultarConfiguracionInstalacion::class)->ejecutar($this->actorId())['funcionalidades'] as $codigo => $funcionalidad) {
            $catalogo[(string) $codigo] = [
                'etiqueta' => (string) $funcionalidad['etiqueta'],
                'padre' => $funcionalidad['padre'] !== null ? (string) $funcionalidad['padre'] : null,
            ];
        }

        // Estado mínimo (DEC-2026-11-27-02): el catálogo se lee al dibujar, no viaja en cada pedido.
        $vista = view('configuracion::livewire.funcionalidades', ['catalogo' => $catalogo])
            ->extends('core::layouts.base', ['title' => 'Funcionalidades'])
            ->section('contenido');

        return $vista;
    }

    private function actorId(): int
    {
        $usuario = session('usuario_logueado', []);
        $actorId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;

        return $actorId;
    }
}
