<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\Reparaciones\UI\ReparacionesPantalla;

/**
 * Equipos de Reparaciones en Livewire (UI-023). Reemplaza la vista reparaciones::equipos y su JavaScript.
 * Listado paginado (5 a 25 filas, 10 de entrada) con búsqueda por texto, marca y modelo y orden; alta y edición en modal (permiso reparaciones.equipos).
 */
final class Equipos extends Component
{
    use ConAvisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;

    private const ORDENES = ['id', 'marca', 'modelo', 'serie', 'contacto', 'actualizado'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $marca = '';

    #[Url(except: '')]
    public string $modelo = '';

    #[Url(except: 'actualizado')]
    public string $sort = 'actualizado';

    #[Url(except: 'desc')]
    public string $direction = 'desc';

    public bool $panelAbierto = false;

    #[Locked]
    public ?int $editandoId = null;

    /** @var array<string, string> */
    public array $formulario = [];

    public function mount(): void
    {
        $this->formulario = $this->formularioVacio();

        if (request()->query('nuevo') !== null) {
            $this->nuevo();
        }
    }

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['q', 'marca', 'modelo'], true)) {
            $this->resetPage();
        }
    }

    public function ordenar(string $columna): void
    {
        $direccion = $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = in_array($columna, self::ORDENES, true) ? $columna : 'actualizado';
        $this->direction = $direccion;
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset('q', 'marca', 'modelo');
        $this->resetPage();
    }

    public function nuevo(): void
    {
        $this->editandoId = null;
        $this->formulario = $this->formularioVacio();
        $this->resetValidation();
        $this->panelAbierto = true;
    }

    public function editar(int $id): void
    {
        $equipo = (new ReparacionesPantalla())->equipo($id);

        if ($equipo === null) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'Equipo no encontrado.');
        } else {
            $this->editandoId = $id;
            $this->formulario = [
                'contacto_id' => (string) ($equipo['contacto_id'] ?? ''),
                'tipo' => (string) ($equipo['tipo'] ?? 'Telefono'),
                'marca' => (string) ($equipo['marca'] ?? ''),
                'modelo' => (string) ($equipo['modelo'] ?? ''),
                'serie' => (string) ($equipo['serie'] ?? ''),
                'observaciones' => (string) ($equipo['observaciones'] ?? ''),
            ];
            $this->resetValidation();
            $this->panelAbierto = true;
        }
    }

    public function cerrar(): void
    {
        $this->panelAbierto = false;
        $this->editandoId = null;
        $this->resetValidation();
    }

    public function guardar(): void
    {
        $this->resetValidation();
        $resultado = (new ReparacionesPantalla())->guardarEquipo($this->editandoId, $this->formulario);

        foreach ((array) ($resultado['errors'] ?? []) as $campo => $mensaje) {
            $this->addError('formulario.' . $campo, (string) $mensaje);
        }

        $guardado = $this->ejecutarConAviso(function () use ($resultado): void {
            if (($resultado['ok'] ?? false) !== true) {
                throw new DomainException((string) ($resultado['mensaje'] ?? 'No se pudo guardar el equipo.'));
            }
        }, (string) ($resultado['mensaje'] ?? 'Equipo guardado.'), campoError: 'general');

        if ($guardado) {
            $this->cerrar();
        }
    }

    public function render(): View
    {
        $buscar = implode(' ', array_filter([trim($this->q), trim($this->marca), trim($this->modelo)], static fn (string $texto): bool => $texto !== ''));
        $todos = (new ReparacionesPantalla())->equipos($buscar, $this->sort, $this->direction);
        $this->aplicarLetra($todos, static fn (array $equipo): string => trim(($equipo['marca'] ?? '') . ' ' . ($equipo['modelo'] ?? '')));
        $total = count($todos);
        $paginas = max(1, (int) ceil($total / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);

        $vista = view('reparaciones::livewire.equipos', [
            'equipos' => array_slice($todos, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido()),
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => $paginas,
        ])->extends('core::layouts.base', ['title' => 'Equipos'])->section('contenido');

        return $vista;
    }

    /** @return array<string, string> */
    private function formularioVacio(): array
    {
        $formulario = ['contacto_id' => '', 'tipo' => 'Telefono', 'marca' => '', 'modelo' => '', 'serie' => '', 'observaciones' => ''];

        return $formulario;
    }
}
