<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Aviso global hecho con Livewire (UI-001): reemplaza a window.operacionesERP sin JavaScript propio.
 * Muestra los mensajes flash de la sesión al cargar y los avisos que otros componentes envían con
 * $this->dispatch('aviso', tipo: 'exito'|'error'|'advertencia'|'info', mensaje: '...').
 */
final class AvisoGlobal extends Component
{
    private const TIPOS = ['exito', 'error', 'advertencia', 'info'];

    /** @var array<string, list<string>> tipo de aviso => claves flash que lo originan, en orden de prioridad */
    private const FLASHES = [
        'error' => ['error', 'danger'],
        'advertencia' => ['warning', 'advertencia'],
        'exito' => ['success', 'exito', 'status', 'message', 'mensaje'],
    ];

    public string $tipo = '';

    public string $mensaje = '';

    public function mount(): void
    {
        foreach (self::FLASHES as $tipo => $claves) {
            foreach ($claves as $clave) {
                $valor = session($clave);

                if ($this->mensaje === '' && is_string($valor) && trim($valor) !== '') {
                    $this->tipo = $tipo;
                    $this->mensaje = trim($valor);
                }
            }
        }
    }

    #[On('aviso')]
    public function mostrar(string $tipo, string $mensaje): void
    {
        $this->tipo = in_array($tipo, self::TIPOS, true) ? $tipo : 'info';
        $this->mensaje = trim($mensaje);
    }

    public function cerrar(): void
    {
        $this->tipo = '';
        $this->mensaje = '';
    }

    public function render(): View
    {
        $vista = view('core::livewire.aviso-global');

        return $vista;
    }
}
