<?php

declare(strict_types=1);

namespace Ventas\Stock\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConObligatorios;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\Stock\Domain\Entidades\Stock as EntidadStock;
use Ventas\Stock\UI\StockPantalla;

/**
 * Stock en Livewire (UI-022). Reemplaza la pantalla de StockController, su vista y su JavaScript.
 * Listado paginado (5 a 25 filas, 10 de entrada) con búsqueda, tipo o alertas, estado y orden; alta y edición en modal, ajuste de cantidad,
 * estado (con la pregunta por los productos asociados de un stock general), eliminación y alertas de stock bajo.
 * Cada acción exige el permiso que tenía su ruta (stock.ver, crear, editar, eliminar y stock.movimientos para el ajuste).
 */
final class Stock extends Component
{
    use ConAvisos, ConObligatorios;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;


    public const UNIDADES = [
        'unidad' => 'Unidad', 'kg' => 'Kg', 'gramo' => 'Gramo', 'litro' => 'Litro', 'mililitro' => 'Mililitro',
        'metro' => 'Metro', 'centimetro' => 'Centímetro', 'milimetro' => 'Milímetro', 'caja' => 'Caja', 'bolsa' => 'Bolsa',
        'paquete' => 'Paquete', 'rollo' => 'Rollo', 'botella' => 'Botella', 'lata' => 'Lata',
    ];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $tipo = '';

    #[Url(except: '')]
    public string $activo = '';

    #[Url(except: 'nombre')]
    public string $sort = 'nombre';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    public bool $panelAbierto = false;

    #[Locked]
    public ?int $editandoId = null;

    /** @var array<string, string> */
    public array $formulario = [];

    #[Locked]
    public ?int $ajustandoId = null;

    public string $ajusteCantidad = '';

    public string $ajusteMotivo = '';

    public bool $alertasAbiertas = false;

    /** Pregunta pendiente: accion (estado, nombre, eliminar), id, activo, mensaje y los textos de los botones. */
    #[Locked]
    public ?array $confirmacion = null;

    private ?StockPantalla $pantalla = null;

    public function mount(): void
    {
        $this->formulario = $this->formularioVacio();

        if (request()->query('nuevo') !== null) {
            $this->nuevo();
        }

        if (request()->query('alertas') !== null) {
            $this->abrirAlertas();
        }
    }

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['q', 'tipo', 'activo'], true)) {
            $this->resetPage();
        }
    }

    public function ordenar(string $columna): void
    {
        $ordenamiento = $this->pantalla()->ordenamiento($columna, $this->sort === $columna && $this->direction === 'asc' ? 'desc' : 'asc');
        $this->sort = $ordenamiento['sort'];
        $this->direction = $ordenamiento['direction'];
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset('q', 'tipo', 'activo');
        $this->resetPage();
    }

    public function nuevo(): void
    {
        if ($this->exigirPermiso('stock.crear')) {
            $this->editandoId = null;
            $this->formulario = $this->formularioVacio();
            $this->panelAbierto = true;
        }
    }

    public function editar(int $id): void
    {
        $permitido = $this->exigirPermiso('stock.editar');
        $stock = $permitido ? $this->pantalla()->datos($id) : null;

        if ($permitido && $stock === null) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'Stock no encontrado.');
        }

        if ($stock !== null) {
            $this->editandoId = $id;
            $this->formulario = [
                'nombre' => (string) $stock['nombre'],
                'unidad' => (string) ($stock['unidad'] ?: 'unidad'),
                'cantidad' => $this->decimal($stock['cantidad']),
                'precio_costo' => $this->decimal($stock['costo_origen'] ?: $stock['precio_costo']),
                'moneda_costo' => (string) ($stock['moneda_costo'] ?: $this->pantalla()->codigoMonedaPrincipal()),
                'stock_minimo' => $this->decimal($stock['minimo']),
                'stock_maximo' => $this->decimal($stock['maximo']),
                'activo' => $stock['activo'] ? '1' : '0',
            ];
            $this->panelAbierto = true;
        }
    }

    public function guardar(): void
    {
        $this->resetValidation();
        // Campos obligatorios vacíos: quedan marcados en rojo, sin aviso flotante.
        $completos = $this->completos(['formulario.nombre', 'formulario.precio_costo']);
        $stock = $completos && $this->editandoId !== null ? $this->pantalla()->datos($this->editandoId) : null;
        $cambiaNombreGeneral = $stock !== null
            && $stock['tipo_stock'] === EntidadStock::TIPO_GENERAL
            && (int) $stock['productos_asociados'] > 0
            && trim((string) ($this->formulario['nombre'] ?? '')) !== trim((string) $stock['nombre']);

        if (! $completos) {
            $this->dispatch('enfocar', id: 'campo-formulario-nombre');
        } elseif ($cambiaNombreGeneral && $this->exigirPermiso('stock.editar')) {
            $this->confirmacion = [
                'accion' => 'nombre',
                'id' => $this->editandoId,
                'activo' => true,
                'mensaje' => 'El cambio de nombre actualizará ' . (int) $stock['productos_asociados'] . ' producto(s) asociado(s). ¿Desea continuar?',
                'no' => 'Cancelar',
                'si' => 'Aceptar',
            ];
        } elseif (! $cambiaNombreGeneral) {
            $this->guardarConfirmado();
        }
    }

    public function cerrar(): void
    {
        $this->panelAbierto = false;
        $this->editandoId = null;
    }

    public function alternarActivo(int $id): void
    {
        $stock = $this->exigirPermiso('stock.editar') ? $this->pantalla()->datos($id) : null;

        if ($stock !== null) {
            $nuevo = ! $stock['activo'];
            $conProductos = $stock['tipo_stock'] === EntidadStock::TIPO_GENERAL && (int) $stock['productos_asociados'] > 0;

            if ($conProductos) {
                $this->confirmacion = [
                    'accion' => 'estado',
                    'id' => $id,
                    'activo' => $nuevo,
                    'mensaje' => $nuevo
                        ? 'El Stock General posee productos asociados. ¿Desea activar también todos los productos asociados?'
                        : 'El Stock General posee productos asociados. Todos los productos asociados también serán desactivados. ¿Desea continuar?',
                    'no' => $nuevo ? 'No' : 'Cancelar',
                    'si' => $nuevo ? 'Sí' : 'Aceptar',
                ];
            } else {
                $this->aplicarEstado($id, $nuevo, false);
            }
        }
    }

    public function pedirEliminar(int $id): void
    {
        if ($this->exigirPermiso('stock.eliminar')) {
            $this->confirmacion = ['accion' => 'eliminar', 'id' => $id, 'activo' => false, 'mensaje' => '¿Eliminar este ítem de stock?', 'no' => 'Cancelar', 'si' => 'Eliminar'];
        }
    }

    /** Respuesta a la pregunta pendiente. Al activar un stock general, «No» lo activa sin activar sus productos. */
    public function responder(bool $si): void
    {
        $pregunta = $this->confirmacion;
        $this->confirmacion = null;
        $accion = (string) ($pregunta['accion'] ?? '');
        $id = (int) ($pregunta['id'] ?? 0);
        $activar = (bool) ($pregunta['activo'] ?? false);

        if ($accion === 'estado' && ($si || $activar) && $this->exigirPermiso('stock.editar')) {
            $this->aplicarEstado($id, $activar, $activar && $si);
        } elseif ($accion === 'nombre' && $si) {
            $this->guardarConfirmado();
        } elseif ($accion === 'eliminar' && $si && $this->exigirPermiso('stock.eliminar')) {
            $resultado = $this->pantalla()->eliminar($id);
            $this->avisar($resultado);
        }
    }

    public function cancelarConfirmacion(): void
    {
        $this->confirmacion = null;
    }

    public function abrirAjuste(int $id): void
    {
        if ($this->exigirPermiso('stock.movimientos')) {
            $this->ajustandoId = $id;
            $this->ajusteCantidad = '';
            $this->ajusteMotivo = '';
        }
    }

    public function cerrarAjuste(): void
    {
        $this->ajustandoId = null;
    }

    public function ajustar(): void
    {
        if ($this->ajustandoId !== null && $this->exigirPermiso('stock.movimientos')) {
            $resultado = $this->pantalla()->sumar($this->ajustandoId, trim(str_replace(',', '.', $this->ajusteCantidad)), $this->ajusteMotivo, $this->idUsuario());

            if ($this->avisar($resultado, ['*' => 'ajusteCantidad'])) {
                $this->ajustandoId = null;
            }
        }
    }

    public function abrirAlertas(): void
    {
        $this->alertasAbiertas = true;
    }

    public function cerrarAlertas(): void
    {
        $this->alertasAbiertas = false;
    }

    public function marcarLeida(int $idProducto): void
    {
        if (! $this->pantalla()->marcarAlertaLeida($idProducto, $this->idUsuario())) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'No se pudo actualizar la alerta.');
        }
    }

    public function marcarTodas(): void
    {
        $marcadas = $this->pantalla()->marcarTodasLeidas($this->idUsuario());
        $this->dispatch('aviso', tipo: 'exito', mensaje: $marcadas === 1 ? 'Se marcó una alerta como leída.' : "Se marcaron {$marcadas} alertas como leídas.");
    }

    public function render(): View
    {
        $pantalla = $this->pantalla();
        $idUsuario = $this->idUsuario();
        $ordenamiento = $pantalla->ordenamiento($this->sort, $this->direction);
        $todos = $pantalla->listar(trim($this->q), $this->activo, $this->tipo, $ordenamiento['sort'], $ordenamiento['direction'], $idUsuario);
        $this->aplicarLetra($todos, static fn ($stock): string => (string) $stock->nombre());
        $total = count($todos);
        $paginas = max(1, (int) ceil($total / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $stocks = array_slice($todos, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido());
        $ajuste = $this->ajustandoId !== null ? $pantalla->datos($this->ajustandoId) : null;

        $vista = view('stock::livewire.stock', [
            'stocks' => $stocks,
            'detalles' => $pantalla->detallesPagina($stocks),
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => $paginas,
            'resumen' => $pantalla->resumen($idUsuario),
            'alertas' => $this->alertasAbiertas ? $pantalla->alertas($idUsuario) : [],
            'stockGeneral' => $pantalla->stockGeneralActivo(),
            'monedas' => $this->panelAbierto ? $pantalla->monedas() : [],
            'ajuste' => $ajuste,
            'unidades' => self::UNIDADES,
            'puede' => [
                'crear' => $this->permitido('stock.crear'),
                'editar' => $this->permitido('stock.editar'),
                'eliminar' => $this->permitido('stock.eliminar'),
                'movimientos' => $this->permitido('stock.movimientos'),
            ],
        ])->extends('core::layouts.base', ['title' => 'Stock', 'tituloPropio' => true])->section('contenido');

        return $vista;
    }

    private function guardarConfirmado(): void
    {
        $permiso = $this->editandoId === null ? 'stock.crear' : 'stock.editar';

        if ($this->exigirPermiso($permiso)) {
            $resultado = $this->editandoId === null
                ? $this->pantalla()->crear($this->formulario)
                : $this->pantalla()->actualizar($this->editandoId, $this->formulario);

            if ($this->avisar($resultado, 'general')) {
                $this->cerrar();
            }
        }
    }

    private function aplicarEstado(int $id, bool $activo, bool $activarProductos): void
    {
        $this->avisar($this->pantalla()->cambiarActivo($id, $activo, $activarProductos));
    }

    /**
     * @param array{ok: bool, mensaje: string} $resultado
     * @param string|array<string, string>|null $campoError en formularios el error va en rojo en ese campo (sin aviso flotante)
     */
    private function avisar(array $resultado, string|array|null $campoError = null): bool
    {
        $exito = $this->ejecutarConAviso(function () use ($resultado): void {
            if (! $resultado['ok']) {
                throw new DomainException($resultado['mensaje']);
            }
        }, $resultado['mensaje'], campoError: $campoError);

        return $exito;
    }

    /** @return array<string, string> */
    private function formularioVacio(): array
    {
        $formulario = [
            'nombre' => '', 'unidad' => 'unidad', 'cantidad' => '0', 'precio_costo' => '0',
            'moneda_costo' => $this->pantalla()->codigoMonedaPrincipal(), 'stock_minimo' => '0', 'stock_maximo' => '0', 'activo' => '1',
        ];

        return $formulario;
    }

    private function decimal(mixed $valor): string
    {
        $texto = (string) $valor;
        $texto = str_contains($texto, '.') ? rtrim(rtrim($texto, '0'), '.') : $texto;
        $texto = $texto === '' ? '0' : $texto;

        return $texto;
    }

    private function idUsuario(): int
    {
        $usuario = session('usuario_logueado', []);
        $id = is_array($usuario) ? max(0, (int) ($usuario['id'] ?? 0)) : 0;

        return $id;
    }

    private function pantalla(): StockPantalla
    {
        $this->pantalla ??= new StockPantalla(app(Container::class));

        return $this->pantalla;
    }
}
