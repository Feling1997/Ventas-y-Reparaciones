<?php

declare(strict_types=1);

namespace Ventas\Usuarios\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Ventas\Usuarios\Application\CambiarTemaUsuario;

/**
 * Botón luna/sol del encabezado (UI-040, DEC-2026-12-01-03). Cambia entre modo claro y oscuro al instante, sin recargar,
 * y lo guarda para el usuario. El layout pone la clase "dark" en <html> al cargar; este botón la cambia con x-effect.
 */
final class Tema extends Component
{
    public bool $oscuro = false;

    public function mount(bool $oscuro = false): void
    {
        $this->oscuro = $oscuro;
    }

    public function cambiar(): void
    {
        $usuario = session('usuario_logueado');
        $usuarioId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;
        $this->oscuro = ! $this->oscuro;
        app(CambiarTemaUsuario::class)->ejecutar($usuarioId, $this->oscuro);
    }

    public function render(): View
    {
        $vista = view('usuarios::livewire.tema');

        return $vista;
    }
}
