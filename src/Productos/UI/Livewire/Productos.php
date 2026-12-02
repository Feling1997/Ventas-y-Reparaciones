<?php

declare(strict_types=1);

namespace Ventas\Productos\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;
use Ventas\Core\UI\Livewire\ConPorPagina;
use Ventas\Productos\UI\ProductosPantalla;

/**
 * Productos en Livewire (UI-021). Reemplaza a ProductosController, su vista y su JavaScript.
 * Listado paginado (5 a 25 filas, 10 de entrada) con búsqueda, código, stock, estado, orden y precio de la lista elegida;
 * alta y edición en modal (stock general o único, listas de precios con precio calculado), estado y eliminación.
 * Cada acción exige el permiso que tenía su ruta (productos.ver, crear, editar, eliminar).
 */
final class Productos extends Component
{
    use ConAvisos;
    use ConPermisos;
    use WithPagination;
    use ConPorPagina;
    use ConBusquedaPorLetra;


    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $codigo = '';

    #[Url(except: '')]
    public string $stock = '';

    #[Url(except: '')]
    public string $activo = '';

    #[Url(except: 'nombre')]
    public string $sort = 'nombre';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    #[Url(except: '')]
    public string $lista = '';

    public bool $panelAbierto = false;

    #[Locked]
    public ?int $editandoId = null;

    /** @var array<string, string> */
    public array $formulario = [];

    /** @var array<int|string, string> */
    public array $porcentajes = [];

    public string $buscarStock = '';

    public string $errorCodigo = '';

    #[Locked]
    public ?int $confirmandoEliminarId = null;

    private ?ProductosPantalla $pantalla = null;

    public function mount(): void
    {
        $this->formulario = $this->formularioVacio();

        if (request()->query('nuevo') !== null) {
            $this->nuevo();
        }
    }

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['q', 'codigo', 'stock', 'activo'], true)) {
            $this->resetPage();
        }

        if ($propiedad === 'formulario.codigo_barras') {
            $this->errorCodigo = '';
        }

        if ($propiedad === 'formulario.tipo_stock_producto' && ($this->formulario['tipo_stock_producto'] ?? '') === 'unico') {
            $this->formulario['id_stock'] = '';
            $this->formulario['factor_conversion'] = '1';
            $this->buscarStock = '';
        }

        if ($propiedad === 'buscarStock') {
            $this->formulario['id_stock'] = '';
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
        $this->reset('q', 'codigo', 'stock', 'activo');
        $this->resetPage();
    }

    public function nuevo(): void
    {
        if ($this->exigirPermiso('productos.crear')) {
            $this->editandoId = null;
            $this->formulario = $this->formularioVacio();
            $this->porcentajes = $this->porcentajesVacios();
            $this->buscarStock = '';
            $this->errorCodigo = '';
            $this->panelAbierto = true;
        }
    }

    public function editar(int $id): void
    {
        $permitido = $this->exigirPermiso('productos.editar');
        $producto = $permitido ? $this->pantalla()->formulario($id) : null;

        if ($permitido && $producto === null) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'Producto no encontrado.');
        }

        if ($producto !== null) {
            $general = $this->pantalla()->stockGeneralActivo()
                && (($producto['stock_tipo_stock'] ?? '') === 'propio' ? false : (int) ($producto['id_stock'] ?? 0) > 0);
            $this->editandoId = $id;
            $this->formulario = [
                'codigo_barras' => (string) ($producto['cod_barras'] ?? ''),
                'nombre' => (string) ($producto['nombre'] ?? ''),
                'precio_costo' => $this->decimal($producto['stock_costo_origen'] ?? ($producto['stock_precio_costo'] ?? 0)),
                'moneda_costo' => (string) (($producto['stock_moneda_costo'] ?? '') ?: $this->pantalla()->codigoMonedaPrincipal()),
                'tipo_stock_producto' => $general ? 'general' : 'unico',
                'id_stock' => $general ? (string) ($producto['id_stock'] ?? '') : '',
                'factor_conversion' => $general ? $this->decimal($producto['factor_conversion'] ?? 1) : '1',
                'activo' => (bool) ($producto['activo'] ?? true) ? '1' : '0',
            ];
            $this->buscarStock = $general ? (string) ($producto['stock_nombre'] ?? '') : '';
            $this->porcentajes = $this->porcentajesVacios();

            foreach ((array) ($producto['listas_precios'] ?? []) as $precio) {
                $this->porcentajes[(int) $precio['id']] = (string) ($precio['porcentaje'] ?? '');
            }

            $this->errorCodigo = '';
            $this->panelAbierto = true;
        }
    }

    public function elegirStock(int $id): void
    {
        foreach ($this->pantalla()->stocksGenerales('') as $stock) {
            if ($stock['id'] === $id) {
                $this->formulario['id_stock'] = (string) $id;
                $this->formulario['nombre'] = $stock['nombre'];
                $this->formulario['precio_costo'] = $this->decimal($stock['costo_origen']);
                $this->formulario['moneda_costo'] = $stock['moneda_costo'] ?: $this->pantalla()->codigoMonedaPrincipal();
                $this->buscarStock = $stock['nombre'];
            }
        }
    }

    public function guardar(): void
    {
        $permiso = $this->editandoId === null ? 'productos.crear' : 'productos.editar';
        $this->resetValidation();
        $this->errorCodigo = '';
        // Cada campo con problema queda marcado en rojo debajo, sin aviso flotante.
        $errores = $this->validar();

        foreach ($errores as $campo => $mensaje) {
            if ($campo === 'formulario.codigo_barras') {
                $this->errorCodigo = $mensaje;
            } else {
                $this->addError($campo, $mensaje);
            }
        }

        if ($errores === [] && $this->exigirPermiso($permiso)) {
            $entrada = $this->formulario;
            $entrada['listas'] = [];

            foreach ($this->porcentajes as $idLista => $porcentaje) {
                $entrada['listas'][(int) $idLista] = ['porcentaje' => (string) $porcentaje];
            }

            $resultado = $this->pantalla()->guardar($this->editandoId, $entrada);
            $mensajeExito = $resultado['mensaje'];

            if (! $resultado['ok'] && $resultado['mensaje'] === 'El código de barras ya está en uso.') {
                $this->errorCodigo = '⚠ ' . $resultado['mensaje'];
            }

            $guardado = $this->ejecutarConAviso(function () use ($resultado): void {
                if (! $resultado['ok']) {
                    throw new DomainException($resultado['mensaje']);
                }
            }, $mensajeExito, campoError: ['codigo de barras' => 'formulario.codigo_barras', '*' => 'general']);

            if ($guardado) {
                $this->cerrar();
            }
        }
    }

    public function cerrar(): void
    {
        $this->panelAbierto = false;
        $this->editandoId = null;
        $this->errorCodigo = '';
    }

    public function alternarActivo(int $id): void
    {
        if ($this->exigirPermiso('productos.editar')) {
            $producto = $this->pantalla()->formulario($id);
            $resultado = $producto !== null
                ? $this->pantalla()->cambiarActivo($id, ! (bool) ($producto['activo'] ?? true))
                : ['ok' => false, 'mensaje' => 'Producto no encontrado.'];
            $this->ejecutarConAviso(function () use ($resultado): void {
                if (! $resultado['ok']) {
                    throw new DomainException($resultado['mensaje']);
                }
            }, $resultado['mensaje']);
        }
    }

    public function pedirEliminar(int $id): void
    {
        if ($this->exigirPermiso('productos.eliminar')) {
            $this->confirmandoEliminarId = $id;
        }
    }

    public function cancelarEliminar(): void
    {
        $this->confirmandoEliminarId = null;
    }

    public function eliminar(): void
    {
        $id = (int) $this->confirmandoEliminarId;
        $this->confirmandoEliminarId = null;

        if ($id > 0 && $this->exigirPermiso('productos.eliminar')) {
            $resultado = $this->pantalla()->eliminar($id);
            $this->ejecutarConAviso(function () use ($resultado): void {
                if (! $resultado['ok']) {
                    throw new DomainException($resultado['mensaje']);
                }
            }, $resultado['mensaje']);
        }
    }

    public function render(): View
    {
        $pantalla = $this->pantalla();
        $ordenamiento = $pantalla->ordenamiento($this->sort, $this->direction);
        $todos = $pantalla->listar(trim($this->q), trim($this->codigo), $this->stock, $this->activo, $ordenamiento['sort'], $ordenamiento['direction']);
        $this->aplicarLetra($todos, static fn (array $producto): string => (string) ($producto['nombre'] ?? ''));
        $total = count($todos);
        $paginas = max(1, (int) ceil($total / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $listas = $pantalla->listas();
        $idLista = (int) $this->lista > 0 ? (int) $this->lista : (int) ($listas[0]['id'] ?? 0);
        $general = $pantalla->stockGeneralActivo();
        $tipoGeneral = $general && ($this->formulario['tipo_stock_producto'] ?? '') === 'general';

        $vista = view('productos::livewire.productos', [
            'productos' => $pantalla->completarPagina(array_slice($todos, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido())),
            'resumen' => $pantalla->resumen($todos),
            'pagina' => $pagina,
            'paginas' => $paginas,
            'listas' => $listas,
            'idLista' => $idLista,
            'listasHabilitadas' => $pantalla->listasActivas(),
            'stockGeneral' => $general,
            'tipoGeneral' => $tipoGeneral,
            'monedas' => $this->panelAbierto ? $pantalla->monedas() : [],
            'stocks' => $this->panelAbierto && $tipoGeneral && ($this->formulario['id_stock'] ?? '') === '' && trim($this->buscarStock) !== '' ? $pantalla->stocksGenerales($this->buscarStock) : [],
            'previa' => $this->panelAbierto ? $pantalla->vistaPrevia($this->formulario, $this->porcentajes) : ['costo' => '', 'listas' => []],
            'puede' => [
                'crear' => $this->permitido('productos.crear'),
                'editar' => $this->permitido('productos.editar'),
                'eliminar' => $this->permitido('productos.eliminar'),
            ],
        ])->extends('core::layouts.base', ['title' => 'Productos', 'tituloPropio' => true])->section('contenido');

        return $vista;
    }

    /** Mismas validaciones que hacía el navegador antes de enviar el formulario. */
    /** @return array<string, string> campo => mensaje */
    private function validar(): array
    {
        $f = $this->formulario;
        $tipo = $this->pantalla()->stockGeneralActivo() ? (string) ($f['tipo_stock_producto'] ?? '') : 'unico';
        $costo = (float) str_replace(',', '.', (string) ($f['precio_costo'] ?? '0'));
        $factor = (float) str_replace(',', '.', (string) ($f['factor_conversion'] ?? '0'));
        $monedaValida = in_array((string) ($f['moneda_costo'] ?? ''), array_column($this->pantalla()->monedas(), 'codigo'), true);
        $errores = [];

        if (trim((string) ($f['codigo_barras'] ?? '')) === '') {
            $errores['formulario.codigo_barras'] = 'El código es obligatorio.';
        }

        if (trim((string) ($f['nombre'] ?? '')) === '') {
            $errores['formulario.nombre'] = 'Completá este campo.';
        }

        if ($costo <= 0) {
            $errores['formulario.precio_costo'] = trim((string) ($f['precio_costo'] ?? '')) === '' ? 'Completá este campo.' : 'Tiene que ser mayor que cero.';
        }

        if (! $monedaValida) {
            $errores['formulario.moneda_costo'] = 'Completá este campo.';
        }

        if (! in_array($tipo, ['general', 'unico'], true)) {
            $errores['formulario.tipo_stock_producto'] = 'Elegí el tipo de stock.';
        } elseif ($tipo === 'general' && (string) ($f['id_stock'] ?? '') === '') {
            $errores['buscarStock'] = 'Elegí un stock general.';
        } elseif ($tipo === 'general' && $factor <= 0) {
            $errores['formulario.factor_conversion'] = 'Tiene que ser mayor que cero.';
        }

        return $errores;
    }

    /** @return array<string, string> */
    private function formularioVacio(): array
    {
        $pantalla = $this->pantalla();
        $formulario = [
            'codigo_barras' => '',
            'nombre' => '',
            'precio_costo' => '',
            'moneda_costo' => $pantalla->codigoMonedaPrincipal(),
            'tipo_stock_producto' => $pantalla->stockGeneralActivo() ? 'general' : 'unico',
            'id_stock' => '',
            'factor_conversion' => '1',
            'activo' => '1',
        ];

        return $formulario;
    }

    /** @return array<int, string> */
    private function porcentajesVacios(): array
    {
        $porcentajes = [];

        foreach ($this->pantalla()->listas() as $lista) {
            $porcentajes[(int) $lista['id']] = '';
        }

        return $porcentajes;
    }

    private function decimal(mixed $valor): string
    {
        $texto = (string) $valor;
        $texto = str_contains($texto, '.') ? rtrim(rtrim($texto, '0'), '.') : $texto;
        $texto = $texto === '' ? '0' : $texto;

        return $texto;
    }

    private function pantalla(): ProductosPantalla
    {
        $this->pantalla ??= new ProductosPantalla(app(Container::class));

        return $this->pantalla;
    }
}
