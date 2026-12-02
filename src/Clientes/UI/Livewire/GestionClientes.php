<?php

declare(strict_types=1);

namespace Ventas\Clientes\UI\Livewire;

use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Clientes\Application\ActualizarCliente;
use Ventas\Clientes\Application\BuscarClientePorId;
use Ventas\Clientes\Application\BuscarClientes;
use Ventas\Clientes\Application\CrearCliente;
use Ventas\Clientes\Application\EliminarCliente;
use Ventas\Clientes\Application\ListarClientes;
use Ventas\Clientes\Application\PuedeEliminarCliente;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;

/**
 * Clientes comerciales en Livewire (UI-010). Reemplaza a ClientesController y su vista con JavaScript.
 * Listado paginado (5 a 25 filas, 10 de entrada) (DEC-2026-11-27-02), búsqueda, filtro por estado, orden, alta, edición, estado y eliminación,
 * cada acción con el mismo permiso que tenía su ruta (clientes.ver, crear, editar, eliminar).
 */
final class GestionClientes extends Component
{
    use ConAvisos;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;


    private const VACIO = [
        'nombre_completo' => '', 'razon_social' => '', 'tipo_documento' => 'DNI', 'numero_documento' => '',
        'telefono' => '', 'email' => '', 'direccion' => '', 'ciudad' => '', 'provincia' => '',
        'codigo_postal' => '', 'id_lista_precio' => '',
    ];

    private const COLUMNAS = ['cliente', 'documento', 'contacto', 'ubicacion', 'lista', 'condicion', 'estado'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Url(except: 'cliente')]
    public string $sort = 'cliente';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    public bool $panelAbierto = false;

    public ?int $editandoId = null;

    /** @var array<string, string> */
    public array $formulario = self::VACIO;

    public ?int $confirmandoEliminarId = null;

    public function mount(): void
    {
        if (request()->query('nuevo') !== null) {
            $this->nuevo();
        }
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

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
        $this->estado = '';
        $this->resetPage();
    }

    public function nuevo(): void
    {
        if ($this->exigirPermiso('clientes.crear')) {
            $this->editandoId = null;
            $this->formulario = self::VACIO;
            $this->resetValidation();
            $this->panelAbierto = true;
        }
    }

    public function editar(int $id): void
    {
        $cliente = $this->buscar($id);

        if ($cliente !== null && $this->exigirPermiso('clientes.editar')) {
            $this->editandoId = $id;
            $this->formulario = [
                'nombre_completo' => $cliente->nombreCompleto(),
                'razon_social' => (string) $cliente->razonSocial(),
                'tipo_documento' => $cliente->tipoDocumento(),
                'numero_documento' => (string) $cliente->documento(),
                'telefono' => (string) $cliente->telefono(),
                'email' => (string) $cliente->email(),
                'direccion' => (string) $cliente->direccion(),
                'ciudad' => (string) $cliente->ciudad(),
                'provincia' => (string) $cliente->provincia(),
                'codigo_postal' => (string) $cliente->codigoPostal(),
                'id_lista_precio' => (string) ($cliente->idListaPrecio() ?? ''),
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
        $id = $this->editandoId;

        if ($this->exigirPermiso($id === null ? 'clientes.crear' : 'clientes.editar')) {
            $this->validate([
                'formulario.nombre_completo' => ['required', 'string', 'max:150'],
                'formulario.numero_documento' => ['required', 'string', 'max:20'],
                'formulario.tipo_documento' => ['required', 'in:DNI,CUIT'],
                'formulario.email' => ['nullable', 'email'],
            ], [], [
                'formulario.nombre_completo' => 'nombre completo',
                'formulario.numero_documento' => 'número de documento',
                'formulario.tipo_documento' => 'tipo de documento',
                'formulario.email' => 'email',
            ]);
            $existente = $id !== null ? $this->buscar($id) : null;
            $guardado = $this->ejecutarConAviso(function () use ($id, $existente): void {
                $cliente = $this->entidadDesdeFormulario($id, $existente);

                if ($id === null) {
                    $this->contenedor()->get(CrearCliente::class)->ejecutar($cliente);
                } else {
                    $this->contenedor()->get(ActualizarCliente::class)->ejecutar($cliente);
                }
            }, $id === null ? 'Cliente creado.' : 'Cliente actualizado.', campoError: ['documento' => 'formulario.numero_documento', '*' => 'general']);

            if ($guardado) {
                $this->panelAbierto = false;
            }
        }
    }

    public function alternarActivo(int $id): void
    {
        $cliente = $this->buscar($id);

        if ($cliente !== null && $this->exigirPermiso('clientes.editar')) {
            $this->ejecutarConAviso(function () use ($cliente): void {
                $this->contenedor()->get(ActualizarCliente::class)->ejecutar($this->clienteCon($cliente, ['activo' => ! $cliente->activo()]));
            }, 'Cliente actualizado.');
        }
    }

    public function pedirEliminar(int $id): void
    {
        $this->confirmandoEliminarId = $id;
    }

    public function cancelarEliminar(): void
    {
        $this->confirmandoEliminarId = null;
    }

    public function eliminar(): void
    {
        $id = (int) $this->confirmandoEliminarId;

        if ($this->exigirPermiso('clientes.eliminar')) {
            $this->ejecutarConAviso(function () use ($id): void {
                $this->contenedor()->get(EliminarCliente::class)->ejecutar($id);
            }, 'Cliente eliminado.');
        }

        $this->confirmandoEliminarId = null;
    }

    public function render(): View
    {
        $todos = $this->filas();
        $filtrados = array_values(array_filter($todos, fn (array $cliente): bool => $this->estado === '' || ((bool) $cliente['activo'] ? '1' : '0') === $this->estado));
        $ordenados = OrdenamientoListado::ordenar($filtrados, $this->criteriosOrden(), $this->sort, $this->direction);
        $this->aplicarLetra($ordenados, static fn (array $cliente): string => (string) ($cliente['nombre_completo'] ?? ''));
        $total = count($ordenados);
        $paginas = max(1, (int) ceil($total / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $visibles = array_slice($ordenados, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido());
        $puedeEliminar = $this->contenedor()->get(PuedeEliminarCliente::class);

        foreach ($visibles as $indice => $cliente) {
            $visibles[$indice]['puede_eliminar'] = ! (bool) $cliente['es_sistema'] && $puedeEliminar->ejecutar((int) $cliente['id']);
        }

        $activos = count(array_filter($todos, static fn (array $cliente): bool => (bool) $cliente['activo']));
        $vista = view('clientes::livewire.gestion-clientes', [
            'clientes' => $visibles,
            'resumen' => ['total' => count($todos), 'activos' => $activos, 'inactivos' => count($todos) - $activos],
            'pagina' => $pagina,
            'paginas' => $paginas,
            'listasPrecios' => $this->panelAbierto ? $this->listasPrecios() : [],
            'puede' => [
                'crear' => $this->permitido('clientes.crear'),
                'editar' => $this->permitido('clientes.editar'),
                'eliminar' => $this->permitido('clientes.eliminar'),
            ],
        ])->extends('core::layouts.base', ['title' => 'Clientes comerciales', 'tituloPropio' => true])->section('contenido');

        return $vista;
    }

    /** @return list<array<string, mixed>> */
    private function filas(): array
    {
        $q = trim($this->q);
        $clientes = $q === ''
            ? $this->contenedor()->get(ListarClientes::class)->ejecutar()
            : $this->contenedor()->get(BuscarClientes::class)->ejecutar($q, 100);
        $filas = array_map(static fn (Cliente $cliente): array => $cliente->comoArray(), $clientes);

        return $filas;
    }

    /** @return array<string, callable(array<string, mixed>): (int|string)> */
    private function criteriosOrden(): array
    {
        $criterios = [
            'cliente' => static fn (array $c): string => ((bool) ($c['es_sistema'] ?? false) ? '0 ' : '1 ') . (string) ($c['nombre_completo'] ?? ''),
            'documento' => static fn (array $c): string => trim((string) ($c['tipo_documento'] ?? '') . ' ' . (string) ($c['numero_documento'] ?? '')),
            'contacto' => static fn (array $c): string => trim((string) ($c['telefono'] ?? '') . ' ' . (string) ($c['celular'] ?? '') . ' ' . (string) ($c['email'] ?? '')),
            'ubicacion' => static fn (array $c): string => trim((string) ($c['direccion'] ?? '') . ' ' . (string) ($c['ciudad'] ?? '') . ' ' . (string) ($c['provincia'] ?? '')),
            'lista' => static fn (array $c): string => (string) ($c['lista_precio'] ?? 'Sin asignar'),
            'condicion' => static fn (array $c): string => (string) ($c['condicion_comercial'] ?? ''),
            'estado' => static fn (array $c): int => (bool) ($c['activo'] ?? false) ? 1 : 0,
        ];

        return $criterios;
    }

    private function entidadDesdeFormulario(?int $id, ?Cliente $existente): Cliente
    {
        $f = array_map(static fn (string $valor): string => trim($valor), $this->formulario);
        $nombreCompleto = (string) preg_replace('/\s+/', ' ', $f['nombre_completo']);
        $nombreOriginal = $existente !== null ? (string) preg_replace('/\s+/', ' ', trim($existente->nombre() . ' ' . $existente->apellido())) : '';
        $nombre = $existente?->nombre() ?? '';
        $apellido = $existente?->apellido() ?? '';

        // Igual que la pantalla anterior: si cambió el nombre completo, la última palabra pasa a ser el apellido.
        if ($nombreCompleto !== $nombreOriginal) {
            $partes = array_values(array_filter(explode(' ', $nombreCompleto), static fn (string $parte): bool => $parte !== ''));
            $apellido = count($partes) > 1 ? (string) array_pop($partes) : '';
            $nombre = implode(' ', $partes);
        }

        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre es obligatorio.');
        }

        $opcional = static fn (string $valor): ?string => $valor !== '' ? $valor : null;
        $cliente = new Cliente(
            id: $id,
            nombre: $nombre,
            numeroDocumento: $f['numero_documento'],
            tipoDocumento: $f['tipo_documento'],
            condicionIva: $existente?->condicionIva() ?? 'Consumidor Final',
            email: $opcional($f['email']),
            telefono: $opcional($f['telefono']),
            direccion: $opcional($f['direccion']),
            idListaPrecio: (int) $f['id_lista_precio'] > 0 ? (int) $f['id_lista_precio'] : null,
            apellido: $apellido,
            razonSocial: $opcional($f['razon_social']),
            celular: $existente?->celular(),
            ciudad: $opcional($f['ciudad']),
            provincia: $opcional($f['provincia']),
            codigoPostal: $opcional($f['codigo_postal']),
            observaciones: $existente?->observaciones(),
            condicionComercial: $existente?->condicionComercial() ?? 'Contado',
            limiteCredito: $existente?->limiteCredito() ?? 0.0,
            activo: $existente?->activo() ?? true
        );

        return $cliente;
    }

    /** @param array<string, mixed> $cambios */
    private function clienteCon(Cliente $c, array $cambios): Cliente
    {
        $cliente = new Cliente(
            id: $c->id(),
            nombre: $c->nombre(),
            numeroDocumento: $c->documento(),
            tipoDocumento: $c->tipoDocumento(),
            condicionIva: $c->condicionIva(),
            email: $c->email(),
            telefono: $c->telefono(),
            direccion: $c->direccion(),
            idListaPrecio: $c->idListaPrecio(),
            apellido: $c->apellido(),
            razonSocial: $c->razonSocial(),
            celular: $c->celular(),
            ciudad: $c->ciudad(),
            provincia: $c->provincia(),
            codigoPostal: $c->codigoPostal(),
            observaciones: $c->observaciones(),
            condicionComercial: $c->condicionComercial(),
            limiteCredito: $c->limiteCredito(),
            activo: (bool) ($cambios['activo'] ?? $c->activo())
        );

        return $cliente;
    }

    private function buscar(int $id): ?Cliente
    {
        $cliente = $this->contenedor()->get(BuscarClientePorId::class)->ejecutar($id);

        return $cliente;
    }

    /** @return list<array{id: int, nombre: string}> */
    private function listasPrecios(): array
    {
        $listas = [];

        foreach ($this->contenedor()->get(ListarListasPrecios::class)->ejecutar(true, 'nombre ASC') as $lista) {
            if ($lista instanceof ListaPrecio && $lista->id() !== null) {
                $listas[] = ['id' => (int) $lista->id(), 'nombre' => $lista->nombre()];
            }
        }

        return $listas;
    }

    private function contenedor(): Container
    {
        $contenedor = app(Container::class);

        return $contenedor;
    }
}
