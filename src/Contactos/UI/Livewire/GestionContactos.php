<?php

declare(strict_types=1);

namespace Ventas\Contactos\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Ventas\Contactos\Application\ActualizarContacto;
use Ventas\Contactos\Application\AutocompletarContactos;
use Ventas\Contactos\Application\BuscarContacto;
use Ventas\Contactos\Application\CrearContacto;
use Ventas\Contactos\Application\DesactivarContacto;
use Ventas\Core\UI\Livewire\ConAvisos;

/**
 * Contactos en Livewire (UI-010). Búsqueda incremental de hasta 10 contactos activos, alta, edición y desactivación.
 * Estado mínimo (DEC-2026-11-27-02): los resultados se leen al dibujar.
 */
final class GestionContactos extends Component
{
    use ConAvisos;

    private const VACIO = [
        'nombre' => '', 'apellido' => '', 'telefono' => '', 'documento' => '',
        'correo' => '', 'direccion' => '', 'observaciones' => '', 'activo' => '1',
    ];

    private const COLUMNAS = ['id', 'nombre', 'telefono', 'documento', 'correo', 'direccion'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'nombre')]
    public string $sort = 'nombre';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    public bool $panelAbierto = false;

    public ?int $editandoId = null;

    /** @var array<string, string> */
    public array $formulario = self::VACIO;

    public ?int $confirmandoId = null;

    public function ordenar(string $columna): void
    {
        if (in_array($columna, self::COLUMNAS, true)) {
            $this->direction = $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc';
            $this->sort = $columna;
        }
    }

    public function limpiar(): void
    {
        $this->q = '';
    }

    public function nuevo(): void
    {
        $this->editandoId = null;
        $this->formulario = self::VACIO;
        $this->resetValidation();
        $this->panelAbierto = true;
    }

    public function editar(int $id): void
    {
        $contacto = app(BuscarContacto::class)->ejecutar($id);

        if ($contacto !== null) {
            $this->editandoId = $id;
            $this->formulario = [
                'nombre' => $contacto->nombre(),
                'apellido' => (string) $contacto->apellido(),
                'telefono' => (string) $contacto->telefono(),
                'documento' => (string) $contacto->documento(),
                'correo' => (string) $contacto->correo(),
                'direccion' => (string) $contacto->direccion(),
                'observaciones' => (string) $contacto->observaciones(),
                'activo' => $contacto->activo() ? '1' : '0',
            ];
            $this->resetValidation();
            $this->panelAbierto = true;
        }
    }

    public function cerrar(): void
    {
        $this->panelAbierto = false;
    }

    public function guardar(): void
    {
        $this->validate([
            'formulario.nombre' => ['required', 'string', 'max:120'],
            'formulario.correo' => ['nullable', 'email'],
            'formulario.activo' => ['in:0,1'],
        ], [], ['formulario.nombre' => 'nombre', 'formulario.correo' => 'correo']);
        $datos = array_map(static fn (string $valor): string => trim($valor), $this->formulario);
        $id = $this->editandoId;
        $guardado = $this->ejecutarConAviso(function () use ($datos, $id): void {
            if ($id === null) {
                app(CrearContacto::class)->ejecutar($datos);
            } elseif (app(ActualizarContacto::class)->ejecutar($id, $datos) === null) {
                throw new DomainException('El contacto ya no existe.');
            }
        }, $id === null ? 'Contacto creado.' : 'Contacto actualizado.', campoError: 'general');

        if ($guardado) {
            $this->panelAbierto = false;
        }
    }

    public function pedirDesactivar(int $id): void
    {
        $this->confirmandoId = $id;
    }

    public function cancelarDesactivar(): void
    {
        $this->confirmandoId = null;
    }

    public function desactivar(): void
    {
        $id = (int) $this->confirmandoId;
        $this->ejecutarConAviso(function () use ($id): void {
            if (! app(DesactivarContacto::class)->ejecutar($id)) {
                throw new DomainException('El contacto ya no existe.');
            }
        }, 'Contacto desactivado.');
        $this->confirmandoId = null;
    }

    public function render(): View
    {
        $contactos = trim($this->q) !== ''
            ? app(AutocompletarContactos::class)->ejecutar(trim($this->q), $this->sort, $this->direction)
            : [];

        $vista = view('contactos::livewire.gestion-contactos', ['contactos' => $contactos, 'columnas' => [
            'id' => 'ID', 'nombre' => 'Nombre', 'telefono' => 'Teléfono', 'documento' => 'Documento', 'correo' => 'Correo', 'direccion' => 'Dirección',
        ]])->extends('core::layouts.base', ['title' => 'Contactos'])->section('contenido');

        return $vista;
    }
}
