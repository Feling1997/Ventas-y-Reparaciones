<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\UI\Livewire;

use DateTimeInterface;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConImpresion;
use Ventas\Core\UI\Livewire\ConObligatorios;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\Reparaciones\UI\ReparacionesPantalla;

/**
 * Reparaciones en Livewire (UI-023). Reemplaza la pantalla de ReparacionesController::index, su vista y su JavaScript.
 * Listado paginado en el servidor con búsqueda, estado, activo, fechas y orden; alta y edición en modal con
 * autocompletado de cliente y equipo (hasta 30), historial del cliente, entrega, eliminación y ticket en otra pestaña.
 * Cada acción exige el permiso que tenía su ruta (reparaciones.ver, crear, editar, eliminar, contactos y equipos).
 * UI-030: el alta tiene la disposición de Nueva venta; F4 pide confirmar (y confirma si ya se pidió) y F12 pide cancelar.
 */
final class Reparaciones extends Component
{
    use ConAvisos, ConImpresion, ConObligatorios;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;

    public const NOMBRES_ESTADO = ['EN_REPARACION' => 'En reparación', 'ENTREGADO' => 'Entregado', 'SIN_SOLUCION' => 'Sin solución'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Url(except: '1')]
    public string $activo = '1';

    #[Url(except: '')]
    public string $desde = '';

    #[Url(except: '')]
    public string $hasta = '';

    #[Url(except: 'ingreso')]
    public string $sort = 'ingreso';

    #[Url(except: 'desc')]
    public string $direction = 'desc';

    public bool $panelAbierto = false;

    #[Locked]
    public ?int $editandoId = null;

    /** @var array<string, string> */
    public array $formulario = [];

    public bool $verPin = false;

    public bool $incluirPin = false;

    /** Campo cuyo autocompletado está abierto: cliente, marca o modelo. */
    public string $sugerir = '';

    #[Locked]
    public ?int $ocultarContactoId = null;

    public bool $historialAbierto = false;

    #[Locked]
    public ?int $detalleId = null;

    #[Locked]
    public ?int $entregaId = null;

    /** @var array<string, string> */
    public array $entrega = [];

    #[Locked]
    public ?int $guardadaId = null;

    #[Locked]
    public ?int $eliminarId = null;

    /** Confirmación de guardar abierta (F4). */
    #[Locked]
    public bool $confirmando = false;

    /** Confirmación de cancelar abierta (F12). */
    #[Locked]
    public bool $descartando = false;

    private const OBLIGATORIOS = [
        'formulario.cliente_nombre_completo', 'formulario.cliente_telefono', 'formulario.equipo_marca',
        'formulario.equipo_modelo', 'formulario.precio', 'formulario.fecha_ingreso',
    ];

    private ?ReparacionesPantalla $pantalla = null;

    public function mount(): void
    {
        $estadoUrl = $this->estado;
        $this->estado = match ($estadoUrl) {
            'PENDIENTE' => 'EN_REPARACION',
            default => $estadoUrl,
        };
        $this->formulario = $this->formularioVacio();

        if (request()->query('nuevo') !== null) {
            $this->nuevo();
        }
    }

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['q', 'estado', 'activo', 'desde', 'hasta'], true)) {
            $this->resetPage();
        }

        if ($propiedad === 'formulario.cliente_nombre_completo') {
            $this->formulario['contacto_id'] = '';
            $this->sugerir = 'cliente';
        } elseif (in_array($propiedad, ['formulario.equipo_marca', 'formulario.equipo_modelo'], true)) {
            $this->formulario['equipo_id'] = '';
            $this->sugerir = $propiedad === 'formulario.equipo_marca' ? 'marca' : 'modelo';
        } elseif ($propiedad === 'formulario.pin_telefono' && trim($this->formulario['pin_telefono'] ?? '') === '') {
            $this->incluirPin = false;
        }
    }

    public function ordenar(string $columna): void
    {
        $permitidas = ['cliente', 'equipo', 'estado', 'ingreso', 'precio'];
        $direccion = $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = in_array($columna, $permitidas, true) ? $columna : 'ingreso';
        $this->direction = $direccion;
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset('q', 'estado', 'desde', 'hasta');
        $this->activo = '1';
        $this->resetPage();
    }

    public function nuevo(): void
    {
        if ($this->exigirPermiso('reparaciones.crear')) {
            $this->editandoId = null;
            $this->formulario = $this->formularioVacio();
            $this->verPin = false;
            $this->incluirPin = false;
            $this->sugerir = '';
            $this->guardadaId = null;
            $this->historialAbierto = false;
            $this->confirmando = false;
            $this->descartando = false;
            $this->resetValidation();
            $this->panelAbierto = true;
            $this->dispatch('enfocar', id: 'campo-formulario-cliente_nombre_completo');
        }
    }

    public function editar(int $id): void
    {
        $permitido = $this->exigirPermiso('reparaciones.editar');
        $reparacion = $permitido ? $this->pantalla()->buscar($id) : null;

        if ($permitido && $reparacion === null) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'Reparación no encontrada.');
        }

        if ($reparacion !== null) {
            $contacto = (array) ($reparacion['contacto'] ?? []);
            $equipo = (array) ($reparacion['equipo'] ?? []);
            $this->editandoId = $id;
            $this->formulario = [
                'contacto_id' => (string) ($reparacion['contacto_id'] ?? ''),
                'equipo_id' => (string) ($reparacion['equipo_id'] ?? ''),
                'cliente_nombre_completo' => trim(($contacto['nombre'] ?? '') . ' ' . ($contacto['apellido'] ?? '')),
                'cliente_telefono' => (string) ($contacto['telefono'] ?? ''),
                'pin_telefono' => (string) ($reparacion['pin_telefono'] ?? ''),
                'equipo_marca' => (string) ($equipo['marca'] ?? ''),
                'equipo_modelo' => (string) ($equipo['modelo'] ?? ''),
                'equipo_accesorios' => (string) ($equipo['observaciones'] ?? ''),
                'problema' => (string) ($reparacion['problema'] ?? ''),
                'diagnostico' => (string) ($reparacion['diagnostico'] ?? ''),
                'estado_id' => (string) ($reparacion['estado_id'] ?? ''),
                'observaciones' => (string) ($reparacion['observaciones'] ?? ''),
                'precio' => (string) ($reparacion['precio'] ?? '0'),
                'entrega_parcial' => (string) ($reparacion['entrega_parcial'] ?? '0'),
                'fecha_ingreso' => $this->fechaHoraEntrada($reparacion['fecha_ingreso'] ?? null),
            ];
            $this->verPin = false;
            $this->incluirPin = false;
            $this->sugerir = '';
            $this->historialAbierto = false;
            $this->detalleId = null;
            $this->guardadaId = null;
            $this->confirmando = false;
            $this->descartando = false;
            $this->resetValidation();
            $this->panelAbierto = true;
            $this->dispatch('enfocar', id: 'campo-formulario-cliente_nombre_completo');
        }
    }

    public function cerrar(): void
    {
        $this->panelAbierto = false;
        $this->editandoId = null;
        $this->sugerir = '';
        $this->confirmando = false;
        $this->descartando = false;
        $this->resetValidation();
    }

    /** F4 o botón Confirmar: marca en rojo lo que falta; si está completo abre la confirmación, y si ya estaba abierta guarda. */
    public function pedirConfirmar(): void
    {
        $permiso = $this->editandoId === null ? 'reparaciones.crear' : 'reparaciones.editar';
        $yaPedido = $this->confirmando;
        $this->descartando = false;
        $this->sugerir = '';

        if ($yaPedido) {
            $this->guardar();
        } else {
            $this->resetValidation();

            if ($this->completos(self::OBLIGATORIOS) && $this->exigirPermiso($permiso)) {
                $this->confirmando = true;
                $this->dispatch('enfocar', id: 'boton-confirmar-reparacion');
            }
        }
    }

    public function cancelarConfirmacion(): void
    {
        $this->confirmando = false;
    }

    /** F12 o botón Cancelar: pide confirmación; si ya estaba pedida, cancela. */
    public function pedirDescartar(): void
    {
        $yaPedido = $this->descartando;
        $this->confirmando = false;
        $this->sugerir = '';

        if ($yaPedido) {
            $this->descartar();
        } else {
            $this->descartando = true;
            $this->dispatch('enfocar', id: 'boton-descartar-reparacion');
        }
    }

    public function noDescartar(): void
    {
        $this->descartando = false;
    }

    /** Nueva: queda otra vacía con el foco en Cliente (como Vaciar venta). Edición: vuelve al listado. */
    public function descartar(): void
    {
        $this->descartando = false;

        if ($this->editandoId === null) {
            $this->nuevo();
        } else {
            $this->cerrar();
        }
    }

    /** Esc en el formulario: primero cierra las sugerencias abiertas; si no hay, pide cancelar. */
    public function escape(): void
    {
        if ($this->sugerir !== '') {
            $this->sugerir = '';
        } else {
            $this->pedirDescartar();
        }
    }

    public function cerrarSugerencias(): void
    {
        $this->sugerir = '';
    }

    public function elegirCliente(int $id): void
    {
        $contacto = null;

        foreach ($this->pantalla()->contactos((string) ($this->formulario['cliente_nombre_completo'] ?? '')) as $candidato) {
            if ((int) ($candidato['id'] ?? 0) === $id) {
                $contacto = $candidato;
            }
        }

        if ($contacto !== null) {
            $this->formulario['contacto_id'] = (string) $id;
            $this->formulario['cliente_nombre_completo'] = trim(($contacto['nombre'] ?? '') . ' ' . ($contacto['apellido'] ?? ''));
            $this->formulario['cliente_telefono'] = (string) ($contacto['telefono'] ?? '');
        }

        $this->sugerir = '';
    }

    public function elegirEquipo(int $id): void
    {
        $equipo = $this->exigirPermiso('reparaciones.equipos') ? $this->pantalla()->equipo($id) : null;

        if ($equipo !== null) {
            $this->formulario['equipo_id'] = (string) $id;
            $this->formulario['equipo_marca'] = (string) ($equipo['marca'] ?? '');
            $this->formulario['equipo_modelo'] = (string) ($equipo['modelo'] ?? '');
            $this->formulario['equipo_accesorios'] = (string) ($equipo['observaciones'] ?? '');
        }

        $this->sugerir = '';
    }

    public function pedirOcultarContacto(int $id): void
    {
        if ($this->exigirPermiso('reparaciones.contactos')) {
            $this->ocultarContactoId = $id;
        }
    }

    public function cancelarOcultarContacto(): void
    {
        $this->ocultarContactoId = null;
    }

    public function ocultarContacto(): void
    {
        $id = (int) $this->ocultarContactoId;

        if ($id > 0 && $this->exigirPermiso('reparaciones.contactos')) {
            $this->avisar($this->pantalla()->ocultarContacto($id));
        }

        $this->ocultarContactoId = null;
    }

    public function alternarPin(): void
    {
        $this->verPin = ! $this->verPin;
    }

    public function guardar(): void
    {
        $permiso = $this->editandoId === null ? 'reparaciones.crear' : 'reparaciones.editar';
        $this->confirmando = false;
        $this->resetValidation();
        $completos = $this->completos(self::OBLIGATORIOS);

        if ($completos && $this->exigirPermiso($permiso)) {
            $nueva = $this->editandoId === null;
            $resultado = $this->pantalla()->guardar($this->editandoId, $this->formulario);

            foreach ((array) ($resultado['errors'] ?? []) as $campo => $mensaje) {
                $this->addError('formulario.' . $campo, (string) $mensaje);
            }

            if ($this->avisar($resultado, 'general')) {
                $id = (int) ($resultado['id'] ?? $this->editandoId);
                $this->formulario['contacto_id'] = (string) ($resultado['contacto_id'] ?? $this->formulario['contacto_id']);
                $this->formulario['equipo_id'] = (string) ($resultado['equipo_id'] ?? $this->formulario['equipo_id']);
                $ticket = $this->urlTicket($id, true);
                $this->sugerir = '';
                $this->panelAbierto = false;

                if ($nueva) {
                    // Reparación nueva: se abre la impresión del ticket y queda lista otra reparación nueva, con el foco en Cliente.
                    $this->mandarAImprimir($ticket);
                    $this->nuevo();
                }

                $this->guardadaId = $id;
            }
        }
    }

    /** Ticket: abre el diálogo de impresión de Chrome en la misma ventana (UI-032); con PIN solo si se pidió en esa reparación. */
    public function imprimirTicket(int $id): void
    {
        if ($id > 0) {
            $this->mandarAImprimir($this->urlTicket($id, $id === $this->editandoId || $id === $this->guardadaId));
        }
    }

    public function cerrarGuardada(): void
    {
        $this->guardadaId = null;
        $this->editandoId = null;
    }

    public function abrirHistorial(): void
    {
        if ((int) ($this->formulario['contacto_id'] ?? 0) > 0) {
            $this->historialAbierto = true;
            $this->detalleId = null;
        }
    }

    public function cerrarHistorial(): void
    {
        $this->historialAbierto = false;
        $this->detalleId = null;
    }

    public function verDetalle(int $id): void
    {
        $this->detalleId = $id;
    }

    public function cerrarDetalle(): void
    {
        $this->detalleId = null;
    }

    public function abrirEntrega(int $id): void
    {
        $reparacion = $this->exigirPermiso('reparaciones.editar') ? $this->pantalla()->buscar($id) : null;

        if ($reparacion !== null) {
            $this->entregaId = $id;
            $this->entrega = [
                'fecha_entrega' => date('Y-m-d'),
                'hora_entrega' => date('H:i'),
                'precio' => (string) ($reparacion['precio'] ?? '0'),
                'garantia' => (string) ($reparacion['garantia'] ?? ''),
                'observaciones_finales' => '',
            ];
            $this->resetValidation();
        }
    }

    public function cerrarEntrega(): void
    {
        $this->entregaId = null;
        $this->resetValidation();
    }

    public function entregar(): void
    {
        $this->resetValidation();
        $completos = $this->completos(['entrega.fecha_entrega', 'entrega.hora_entrega', 'entrega.precio', 'entrega.garantia']);

        if ($completos && $this->entregaId !== null && $this->exigirPermiso('reparaciones.editar')) {
            $resultado = $this->pantalla()->entregar($this->entregaId, $this->entrega);

            foreach ((array) ($resultado['errors'] ?? []) as $campo => $mensaje) {
                $this->addError('entrega.' . $campo, (string) $mensaje);
            }

            if ($this->avisar($resultado, 'general')) {
                $this->entregaId = null;
            }
        }
    }

    public function pedirEliminar(int $id): void
    {
        if ($this->exigirPermiso('reparaciones.eliminar')) {
            $this->eliminarId = $id;
        }
    }

    public function cancelarEliminar(): void
    {
        $this->eliminarId = null;
    }

    public function eliminar(): void
    {
        $id = (int) $this->eliminarId;
        $this->eliminarId = null;

        if ($id > 0 && $this->exigirPermiso('reparaciones.eliminar')) {
            $this->avisar($this->pantalla()->eliminar($id));
        }
    }

    public function render(): View
    {
        $pantalla = $this->pantalla();
        $filtros = [
            'q' => trim($this->q),
            'estado' => $this->estado,
            'activo' => $this->activo,
            'fecha_desde' => $this->desde,
            'fecha_hasta' => $this->hasta,
            'sort' => $this->sort,
            'direction' => $this->direction,
        ];

        if ($this->hayPedidoLetra()) {
            $this->aplicarLetra($pantalla->clientesEnOrden($filtros), static fn (string $cliente): string => $cliente);
        }

        $listado = $pantalla->listar($filtros, (int) $this->getPage(), $this->porPaginaValido());
        $paginacion = (array) ($listado['pagination'] ?? []);
        $estados = $pantalla->estados();
        $contactoId = (int) ($this->formulario['contacto_id'] ?? 0);
        $historial = $this->historialAbierto ? $pantalla->historial($contactoId) : [];
        $detalle = null;

        foreach ($historial as $item) {
            if ((int) ($item['id'] ?? 0) === (int) $this->detalleId) {
                $detalle = $item;
            }
        }

        $vista = view('reparaciones::livewire.reparaciones', [
            'reparaciones' => (array) ($listado['data'] ?? []),
            'pagina' => (int) ($paginacion['current_page'] ?? 1),
            'paginas' => max(1, (int) ($paginacion['last_page'] ?? 1)),
            'total' => (int) ($paginacion['total'] ?? 0),
            'resumen' => $pantalla->resumen($filtros),
            'estados' => $estados,
            'sugerenciasClientes' => $this->sugerenciasClientes(),
            'sugerenciasEquipos' => $this->sugerenciasEquipos(),
            'historial' => $historial,
            'detalle' => $detalle,
            'puede' => [
                'crear' => $this->permitido('reparaciones.crear'),
                'editar' => $this->permitido('reparaciones.editar'),
                'eliminar' => $this->permitido('reparaciones.eliminar'),
                'contactos' => $this->permitido('reparaciones.contactos'),
                'equipos' => $this->permitido('reparaciones.equipos'),
                'configuracion' => $this->permitido('reparaciones.configuracion'),
            ],
        ])->extends('core::layouts.base', ['title' => 'Reparaciones', 'tituloPropio' => true])->section('contenido');

        return $vista;
    }

    /** URL del ticket; con el PIN solo si se pidió incluirlo y hay PIN cargado. */
    public function urlTicket(int $id, bool $evaluarPin = false): string
    {
        $conPin = $evaluarPin && $this->incluirPin && trim($this->formulario['pin_telefono'] ?? '') !== '';
        $url = route('reparaciones.ticket', $id) . ($conPin ? '?incluir_pin=1' : '');

        return $url;
    }

    /** @return array<int, array<string, mixed>> */
    private function sugerenciasClientes(): array
    {
        $texto = trim((string) ($this->formulario['cliente_nombre_completo'] ?? ''));
        $sugerencias = $this->panelAbierto && $this->sugerir === 'cliente' && $texto !== '' && $this->permitido('reparaciones.contactos')
            ? $this->pantalla()->contactos($texto)
            : [];

        return $sugerencias;
    }

    /** @return array<int, array<string, mixed>> */
    private function sugerenciasEquipos(): array
    {
        $campo = $this->sugerir === 'marca' ? 'equipo_marca' : 'equipo_modelo';
        $texto = trim((string) ($this->formulario[$campo] ?? ''));
        $sugerencias = $this->panelAbierto && in_array($this->sugerir, ['marca', 'modelo'], true) && $texto !== '' && $this->permitido('reparaciones.equipos')
            ? $this->pantalla()->sugerenciasEquipos($texto)
            : [];

        return $sugerencias;
    }

    /**
     * @param array<string, mixed> $resultado
     * @param string|array<string, string>|null $campoError en formularios el error va en rojo (sin aviso flotante)
     */
    private function avisar(array $resultado, string|array|null $campoError = null): bool
    {
        $mensaje = (string) ($resultado['mensaje'] ?? '');
        // Si hay errores por campo ya quedan marcados en rojo debajo de cada campo: no se muestra aviso flotante.
        $exito = (array) ($resultado['errors'] ?? []) === []
            && $this->ejecutarConAviso(function () use ($resultado, $mensaje): void {
                if (($resultado['ok'] ?? false) !== true) {
                    throw new DomainException($mensaje !== '' ? $mensaje : 'No se pudo completar la operación.');
                }
            }, $mensaje, campoError: $campoError);

        return $exito;
    }

    /** @return array<string, string> */
    private function formularioVacio(): array
    {
        $estadoInicial = '';

        foreach ($this->pantalla()->estados() as $estado) {
            if (($estado['nombre'] ?? '') === 'EN_REPARACION') {
                $estadoInicial = (string) $estado['id'];
            }
        }

        $formulario = [
            'contacto_id' => '', 'equipo_id' => '', 'cliente_nombre_completo' => '', 'cliente_telefono' => '', 'pin_telefono' => '',
            'equipo_marca' => '', 'equipo_modelo' => '', 'equipo_accesorios' => '', 'problema' => '', 'diagnostico' => '',
            'estado_id' => $estadoInicial, 'observaciones' => '', 'precio' => '0', 'entrega_parcial' => '0',
            'fecha_ingreso' => date('Y-m-d\TH:i'),
        ];

        return $formulario;
    }

    private function fechaHoraEntrada(mixed $valor): string
    {
        $texto = '';

        if ($valor instanceof DateTimeInterface) {
            $texto = $valor->format('Y-m-d\TH:i');
        } elseif (is_string($valor) && $valor !== '') {
            $marca = strtotime($valor);
            $texto = $marca !== false ? date('Y-m-d\TH:i', $marca) : '';
        }

        return $texto;
    }

    private function pantalla(): ReparacionesPantalla
    {
        $this->pantalla ??= new ReparacionesPantalla();

        return $this->pantalla;
    }
}
