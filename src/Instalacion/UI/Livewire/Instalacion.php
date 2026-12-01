<?php

declare(strict_types=1);

namespace Ventas\Instalacion\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Instalacion\Application\GuardarModoReparaciones;
use Ventas\Instalacion\Application\VerificarInstalacion;

/**
 * Instalación guiada en Livewire (UI-014). Reemplaza a InstalacionController, su vista y su JavaScript.
 * Muestra cada comprobación en una línea; los textos técnicos se ocultan como antes (operacionesERP.seguro).
 */
final class Instalacion extends Component
{
    use ConAvisos;

    /** @var list<array{nombre: string, estado: string, mensaje: string}> */
    public array $resultado = [];

    public string $modo = 'laravel';

    public function preparar(): void
    {
        $filas = [];
        $this->ejecutarConAviso(function () use (&$filas): void {
            $filas = $this->filas(app(VerificarInstalacion::class)->ejecutar(true));
        }, 'Verificación terminada.');
        $this->resultado = $filas;
        $this->avisarProblemas($filas);
    }

    public function guardarModo(): void
    {
        $modo = $this->modo;
        $filas = [];
        $this->ejecutarConAviso(function () use ($modo, &$filas): void {
            $datos = app(GuardarModoReparaciones::class)->ejecutar($modo);
            $filas = [['nombre' => 'modo', 'estado' => 'OK', 'mensaje' => (string) $datos['modo']]];
        }, 'Modo guardado.');
        $this->resultado = $filas;
    }

    public function render(): View
    {
        $vista = view('instalacion::livewire.instalacion', [
            // Después de una acción se muestra su resultado; el estado inicial solo se consulta mientras no hay resultado.
            'estado' => $this->resultado === [] ? $this->filas(app(VerificarInstalacion::class)->ejecutar()) : [],
        ])->extends('core::layouts.invitado')->section('contenido');

        return $vista;
    }

    /**
     * Aplana el resultado anidado en filas nombre/estado/mensaje.
     *
     * @param array<string, mixed> $datos
     * @return list<array{nombre: string, estado: string, mensaje: string}>
     */
    private function filas(array $datos, string $prefijo = ''): array
    {
        $filas = [];

        foreach ($datos as $clave => $valor) {
            $nombre = trim($prefijo . ' ' . $clave);

            if (is_array($valor) && isset($valor['path'])) {
                $filas[] = ['nombre' => basename((string) $valor['path'], '.php'), 'estado' => (int) ($valor['codigo'] ?? 1) === 0 ? 'OK' : 'ERROR', 'mensaje' => ''];
            } elseif (is_array($valor) && isset($valor['estado']) && is_string($valor['estado'])) {
                $mensaje = (string) ($valor['mensaje'] ?? $valor['version'] ?? '');
                $filas[] = ['nombre' => $nombre, 'estado' => strtoupper($valor['estado']), 'mensaje' => $this->seguro($mensaje)];
                $hijos = array_filter($valor, static fn ($hijo): bool => is_array($hijo));
                $filas = array_merge($filas, $this->filas($hijos, $nombre));
            } elseif (is_array($valor)) {
                $filas = array_merge($filas, $this->filas($valor, $nombre));
            } elseif ($clave === 'modo') {
                $filas[] = ['nombre' => $nombre, 'estado' => 'OK', 'mensaje' => (string) $valor];
            }
        }

        return $filas;
    }

    private function seguro(string $texto): string
    {
        $seguro = mb_substr($texto, 0, 300);

        if (preg_match('/SQLSTATE|SQL:|Exception|Stack trace|[A-Z]:[\\\\\/]|\/(?:var|home|vendor)\/|password|token|secret/i', $texto)) {
            $seguro = 'Detalle técnico omitido.';
        }

        return $seguro;
    }

    /** @param list<array{nombre: string, estado: string, mensaje: string}> $filas */
    private function avisarProblemas(array $filas): void
    {
        $estados = array_column($filas, 'estado');

        if (in_array('ERROR', $estados, true)) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'La verificación encontró errores.');
        } elseif (in_array('WARNING', $estados, true)) {
            $this->dispatch('aviso', tipo: 'advertencia', mensaje: 'La verificación encontró advertencias.');
        }
    }
}
