<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\UI\Livewire;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Reparaciones\Application\ListarReparaciones;
use Ventas\Reparaciones\Application\ObtenerResumenReparaciones;

/**
 * Inicio propio de Reparaciones (ARQ-010): se usa cuando Reparaciones está instalado, y es la pantalla de entrada
 * si Ventas no lo está. Indicadores, reparto por estado (barras proporcionales) y últimos ingresos. Sin estado.
 * Cada cuadro y cada barra abre el listado de reparaciones con ese filtro (si el usuario tiene reparaciones.ver).
 */
final class Inicio extends Component
{
    use ConPermisos;

    private const ACCESOS = [
        ['Nueva reparación', '/reparaciones?nuevo=1', 'reparaciones.crear', 'nueva'],
        ['Reparaciones', '/reparaciones', 'reparaciones.ver', 'lista'],
        ['Equipos', '/equipos', 'reparaciones.equipos', 'equipo'],
        ['Contactos', '/contactos', 'reparaciones.contactos', 'personas'],
    ];

    public function render(): View
    {
        $ahora = new DateTimeImmutable('now', new DateTimeZone((string) config('app.timezone')));
        $usuario = session('usuario_logueado', []);
        $usuario = is_array($usuario) ? $usuario : [];
        $hora = (int) $ahora->format('G');
        $accesos = [];

        foreach (self::ACCESOS as [$titulo, $url, $permiso, $icono]) {
            if ($this->permitido($permiso)) {
                $accesos[] = ['titulo' => $titulo, 'url' => url($url), 'icono' => $icono];
            }
        }

        $vista = view('reparaciones::livewire.inicio', [
            'saludo' => $hora < 12 ? 'Buen día' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches'),
            'nombre' => (string) ($usuario['nombre'] ?? $usuario['usuario'] ?? ''),
            'fecha' => $ahora->format('d/m/Y'),
            'accesos' => $accesos,
            // Los cuadros y las barras llevan al listado ya filtrado, solo si puede ver reparaciones.
            'listado' => $this->permitido('reparaciones.ver') ? url('/reparaciones') : null,
            'resumen' => $this->consultar(static fn (): array => app(ObtenerResumenReparaciones::class)->ejecutar(['activo' => '1'])),
            'recientes' => $this->consultar(static fn (): array => app(ListarReparaciones::class)->ejecutar(['activo' => '1'], 1, 6)['data']),
        ])->extends('core::layouts.base', ['title' => 'Inicio'])->section('contenido');

        return $vista;
    }

    /** @return array{estado: string, datos?: array<mixed>} */
    private function consultar(callable $consulta): array
    {
        try {
            $resultado = ['estado' => 'ok', 'datos' => (array) $consulta()];
        } catch (Throwable) {
            $resultado = ['estado' => 'error'];
        }

        return $resultado;
    }
}
