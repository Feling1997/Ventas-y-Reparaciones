<?php

declare(strict_types=1);

namespace Ventas\Inicio\UI\Livewire;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Inicio\Application\ConsultarInicio;
use Ventas\Inicio\Infrastructure\RutasInicio;

/**
 * Inicio en Livewire y Tailwind (UI-026). Reemplaza a InicioController, al iframe con AdminLTE 4,
 * Chart.js y los archivos public/js/inicio-*.js y public/css/inicio.css.
 * Sin estado: los indicadores se calculan en cada render con el mismo caso de uso ConsultarInicio.
 */
final class Inicio extends Component
{
    public function render(): View
    {
        $usuario = app(Container::class)->get(ObtenerSesionActual::class)->ejecutar();
        $usuario = is_array($usuario) ? $usuario : [];
        $ahora = new DateTimeImmutable('now', new DateTimeZone((string) config('app.timezone')));
        $inicio = app(ConsultarInicio::class)->ejecutar((int) ($usuario['id'] ?? 0), $ahora, app(RutasInicio::class)->obtener());
        $hora = (int) $ahora->format('G');
        $saludo = $hora < 12 ? 'Buen día' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches');
        $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

        $vista = view('inicio::livewire.inicio', [
            'inicio' => $inicio,
            'saludo' => $saludo,
            'nombre' => (string) ($usuario['nombre'] ?? $usuario['usuario'] ?? ''),
            'diaSemana' => $dias[(int) $ahora->format('w')],
        ])->extends('core::layouts.base', ['title' => 'Inicio'])->section('contenido');

        return $vista;
    }
}
