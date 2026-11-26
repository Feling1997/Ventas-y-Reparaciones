<?php

declare(strict_types=1);

namespace App\Http\Controllers\Productos;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use PDO;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\GuardarPrecioProducto;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Application\ObtenerListaPrecioPredeterminada;
use Ventas\ListasPrecios\Application\ObtenerPrecioProductoCompleto;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ListarMonedasActivas;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;
use Ventas\Productos\Application\ActualizarProducto;
use Ventas\Productos\Application\BuscarProductoFormularioPorId;
use Ventas\Productos\Application\BuscarProductoPorId;
use Ventas\Productos\Application\BuscarProductosParaVenta;
use Ventas\Productos\Application\CrearProductoRetornandoId;
use Ventas\Productos\Application\EliminarProducto;
use Ventas\Productos\Application\ListarProductosVista;
use Ventas\Productos\Application\PuedeEliminarProducto;
use Ventas\Stock\Application\ActualizarStock;
use Ventas\Stock\Application\BuscarStockPorId;
use Ventas\Stock\Application\CrearStockRetornandoId;
use Ventas\Stock\Application\ObtenerStockPorProducto;
use Ventas\Stock\Domain\Entidades\Stock;

final class ProductosController extends Controller
{
    private const LIMITE_BUSQUEDA = 20;

    public function index(Request $request, Container $container): View|Response
    {
        $q = trim((string) $request->query('q', ''));
        $codigo = trim((string) $request->query('codigo', ''));
        $stock = trim((string) $request->query('stock', ''));
        $activo = trim((string) $request->query('activo', ''));
        $stockGeneralHabilitado = $this->stockGeneralHabilitado($container);
        $listasPreciosHabilitadas = $this->listasPreciosHabilitadas($container);
        $ordenamiento = $this->ordenamiento($request, $stockGeneralHabilitado, $listasPreciosHabilitadas);
        $productos = $q !== ''
            ? $this->buscarProductos($container, $q, self::LIMITE_BUSQUEDA)
            : $this->listarProductos($container, $ordenamiento['sort'], $ordenamiento['direction']);
        $productos = $this->filtrarProductos($productos, $codigo, $stock, $activo);
        $productos = $listasPreciosHabilitadas
            ? $this->productosConListas($container, $productos)
            : $productos;
        $productos = $this->productosConPermisoEliminar($container, $productos);
        $productos = $this->productosConFormatoMoneda($container, $productos);
        $productos = $this->ordenarProductos($productos, $ordenamiento['sort'], $ordenamiento['direction']);
        $paginador = $this->paginar($productos, $request, [
            'q' => $q,
            'codigo' => $codigo,
            'stock' => $stock,
            'activo' => $activo,
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
        ]);
        $vista = view('productos.index', [
            'q' => $q,
            'codigo' => $codigo,
            'stockFiltro' => $stock,
            'activoFiltro' => $activo,
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
            'productos' => $paginador,
            'configuracionMonedas' => $this->configuracionMonedas($container),
            'listasPrecios' => $listasPreciosHabilitadas ? $this->listasPrecios($container) : [],
            'listasPreciosHabilitadas' => $listasPreciosHabilitadas,
            'stockGeneralHabilitado' => $stockGeneralHabilitado,
        ]);

        $respuesta = $request->ajax()
            ? response($vista->fragment('listado'))
            : $vista;

        return $respuesta;
    }

    public function buscar(Request $request, Container $container): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $codigo = trim((string) $request->query('codigo', ''));
        $stock = trim((string) $request->query('stock', ''));
        $activo = trim((string) $request->query('activo', ''));
        $listasPreciosHabilitadas = $this->listasPreciosHabilitadas($container);
        $ordenamiento = $this->ordenamiento(
            $request,
            $this->stockGeneralHabilitado($container),
            $listasPreciosHabilitadas
        );
        $productos = $q !== '' ? $this->buscarProductos($container, $q, self::LIMITE_BUSQUEDA) : $this->listarProductos($container);
        $productos = array_slice($this->filtrarProductos($productos, $codigo, $stock, $activo), 0, self::LIMITE_BUSQUEDA);
        $productos = $listasPreciosHabilitadas
            ? $this->productosConListas($container, $productos)
            : $productos;
        $productos = $this->productosConPermisoEliminar($container, $productos);
        $productos = $this->productosConFormatoMoneda($container, $productos);
        $productos = $this->ordenarProductos($productos, $ordenamiento['sort'], $ordenamiento['direction']);
        $respuesta = response()->json([
            'data' => $this->productosJson($container, $productos),
            'limite' => self::LIMITE_BUSQUEDA,
        ]);

        return $respuesta;
    }

    public function autocompletar(Request $request, Container $container): JsonResponse
    {
        $productos = $this->buscarProductos(
            $container,
            trim((string) $request->query('q', '')),
            self::LIMITE_BUSQUEDA
        );
        $productos = $this->productosConPermisoEliminar($container, $productos);
        $respuesta = response()->json($this->productosJson($container, $productos));

        return $respuesta;
    }

    public function mostrar(int $id, Container $container): JsonResponse
    {
        /** @var BuscarProductoFormularioPorId $buscarProductoFormularioPorId */
        $buscarProductoFormularioPorId = $container->get(BuscarProductoFormularioPorId::class);
        /** @var BuscarProductoPorId $buscarProductoPorId */
        $buscarProductoPorId = $container->get(BuscarProductoPorId::class);
        $producto = $buscarProductoPorId->ejecutar($id);
        $formulario = $buscarProductoFormularioPorId->ejecutar($id);
        $datos = $formulario;

        if ($producto !== null && $datos === null) {
            $datos = [
                'id' => $producto->id(),
                'codigo_barras' => $producto->codBarras(),
                'nombre' => $producto->nombre(),
                'precio' => $producto->precioFinal(),
                'stock' => null,
                'activo' => $producto->activo(),
            ];
        }

        if (is_array($datos)) {
            $datos['listas_precios'] = $this->listasPreciosHabilitadas($container)
                ? $this->preciosProductoListas($container, $id)
                : [];
            /** @var PuedeEliminarProducto $puedeEliminarProducto */
            $puedeEliminarProducto = $container->get(PuedeEliminarProducto::class);
            $datos['puede_eliminar'] = $puedeEliminarProducto->ejecutar($id);
        }

        $respuesta = response()->json(['producto' => $datos], $datos !== null ? 200 : 404);

        return $respuesta;
    }

    public function destroy(int $id, Container $container): JsonResponse
    {
        /** @var EliminarProducto $eliminarProducto */
        $eliminarProducto = $container->get(EliminarProducto::class);
        $resultado = $eliminarProducto->ejecutar($id);
        $mensaje = 'No se pudo eliminar el producto.';
        $codigo = 422;

        if (! $resultado['encontrado']) {
            $mensaje = 'Producto no encontrado.';
            $codigo = 404;
        } elseif ($resultado['protegido']) {
            $mensaje = 'No se puede eliminar el producto porque posee información histórica relacionada. Solo puede editarse.';
            $codigo = 409;
        } elseif ($resultado['eliminado']) {
            $mensaje = 'Producto eliminado.';
            $codigo = 200;
        }

        $respuesta = response()->json([
            'ok' => $resultado['eliminado'],
            'mensaje' => $mensaje,
        ], $codigo);

        return $respuesta;
    }

    public function store(Request $request, Container $container): JsonResponse
    {
        /** @var CrearProductoRetornandoId $crearProductoRetornandoId */
        $crearProductoRetornandoId = $container->get(CrearProductoRetornandoId::class);
        /** @var PDO $pdo */
        $pdo = $container->get(PDO::class);
        $datos = ['valido' => false, 'mensaje' => 'No se pudo validar el producto.'];
        $codigoDuplicado = false;
        $idProducto = 0;
        $preciosGuardados = false;
        $ok = $this->ejecutarTransaccionProducto(
            $pdo,
            'crear_producto_completo',
            function () use (
                $request,
                $container,
                $crearProductoRetornandoId,
                &$datos,
                &$codigoDuplicado,
                &$idProducto,
                &$preciosGuardados
            ): bool {
                $datos = $this->datosProducto($request, $container);
                $codigoDuplicado = $datos['valido']
                    && ! $this->codigoBarrasDisponible(
                        $container,
                        (string) $datos['codigo_barras'],
                        null
                    );
                $idProducto = ! $codigoDuplicado && $datos['valido']
                    ? $crearProductoRetornandoId->ejecutar(
                        (string) $datos['nombre'],
                        (string) $datos['codigo_barras'],
                        (int) $datos['id_stock'] > 0 ? (int) $datos['id_stock'] : null,
                        (float) $datos['factor_conversion'],
                        (float) $datos['ganancia'],
                        (float) $datos['precio_final'],
                        (int) $datos['activo']
                    )
                    : 0;
                $preciosGuardados = $idProducto > 0
                    && $this->guardarPreciosListas($container, $idProducto, $datos);
                $resultado = ! $codigoDuplicado
                    && $datos['valido']
                    && $idProducto > 0
                    && $preciosGuardados;

                return $resultado;
            }
        );
        $mensaje = 'Producto guardado.';

        if (! $datos['valido']) {
            $mensaje = (string) $datos['mensaje'];
        } elseif ($codigoDuplicado) {
            $mensaje = 'El código de barras ya está en uso.';
        } elseif ($idProducto <= 0) {
            $mensaje = 'No se pudo crear el producto.';
        } elseif (! $preciosGuardados) {
            $mensaje = 'No se pudieron guardar las listas de precios.';
        }
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $mensaje,
            'producto' => $datos,
        ], $ok ? 201 : 422);

        return $respuesta;
    }

    public function update(int $id, Request $request, Container $container): JsonResponse
    {
        /** @var ActualizarProducto $actualizarProducto */
        $actualizarProducto = $container->get(ActualizarProducto::class);
        /** @var PDO $pdo */
        $pdo = $container->get(PDO::class);
        $datos = ['valido' => false, 'mensaje' => 'No se pudo validar el producto.'];
        $codigoDuplicado = false;
        $ok = $this->ejecutarTransaccionProducto(
            $pdo,
            'actualizar_producto_completo',
            function () use (
                $id,
                $request,
                $container,
                $actualizarProducto,
                &$datos,
                &$codigoDuplicado
            ): bool {
                $datos = $this->datosProducto($request, $container, $id);
                $codigoDuplicado = $datos['valido']
                    && ! $this->codigoBarrasDisponible(
                        $container,
                        (string) $datos['codigo_barras'],
                        $id
                    );
                $actualizado = ! $codigoDuplicado && $datos['valido']
                    && $actualizarProducto->ejecutar(
                        $id,
                        (string) $datos['nombre'],
                        (string) $datos['codigo_barras'],
                        (int) $datos['id_stock'] > 0 ? (int) $datos['id_stock'] : null,
                        (float) $datos['factor_conversion'],
                        (float) $datos['ganancia'],
                        (float) $datos['precio_final'],
                        (int) $datos['activo']
                    );
                $resultado = $actualizado
                    && $this->guardarPreciosListas($container, $id, $datos);

                return $resultado;
            }
        );
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $codigoDuplicado ? 'El código de barras ya está en uso.' : ($ok ? 'Producto actualizado.' : (string) $datos['mensaje']),
            'producto' => $datos,
        ], $ok ? 200 : 422);

        return $respuesta;
    }

    public function updateActivo(int $id, Request $request, Container $container): JsonResponse
    {
        /** @var BuscarProductoPorId $buscarProductoPorId */
        $buscarProductoPorId = $container->get(BuscarProductoPorId::class);
        $producto = $buscarProductoPorId->ejecutar($id);
        $ok = false;
        $codigo = 404;
        $mensaje = 'Producto no encontrado.';

        if ($producto !== null) {
            /** @var ActualizarProducto $actualizarProducto */
            $actualizarProducto = $container->get(ActualizarProducto::class);
            $ok = $actualizarProducto->ejecutar(
                $id,
                $producto->nombre(),
                (string) $producto->codBarras(),
                $producto->idStock(),
                $producto->factorConversion(),
                $producto->ganancia(),
                $producto->precioFinal(),
                $request->boolean('activo') ? 1 : 0
            );
            $codigo = $ok ? 200 : 422;
            $mensaje = $ok ? 'Producto actualizado.' : 'No se pudo actualizar el producto.';
        }

        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $mensaje,
        ], $codigo);

        return $respuesta;
    }

    private function codigoBarrasDisponible(Container $container, string $codigoBarras, ?int $idActual): bool
    {
        $productos = $codigoBarras !== '' ? $this->buscarProductos($container, $codigoBarras, self::LIMITE_BUSQUEDA) : [];
        $disponible = true;

        foreach ($productos as $producto) {
            $codigo = (string) ($producto['cod_barras'] ?? ($producto['codigo_barras'] ?? ''));
            $id = (int) ($producto['id'] ?? 0);

            if ($codigo === $codigoBarras && ($idActual === null || $id !== $idActual)) {
                $disponible = false;
            }
        }

        return $disponible;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buscarProductos(Container $container, string $texto, int $limite): array
    {
        $productos = [];

        if ($texto !== '') {
            /** @var BuscarProductosParaVenta $buscarProductosParaVenta */
            $buscarProductosParaVenta = $container->get(BuscarProductosParaVenta::class);
            $productos = $buscarProductosParaVenta->ejecutar(
                $texto,
                $this->modoBusqueda($texto),
                $this->idListaPredeterminada($container),
                $limite
            );
        }

        return $productos;
    }

    private function idListaPredeterminada(Container $container): int
    {
        /** @var ObtenerListaPrecioPredeterminada $obtenerListaPrecioPredeterminada */
        $obtenerListaPrecioPredeterminada = $container->get(ObtenerListaPrecioPredeterminada::class);
        $id = $obtenerListaPrecioPredeterminada->ejecutar();

        return $id;
    }

    /**
     * @return array<int, array{id: int, nombre: string, activo: bool}>
     */
    private function listasPrecios(Container $container): array
    {
        /** @var ListarListasPrecios $listarListasPrecios */
        $listarListasPrecios = $container->get(ListarListasPrecios::class);
        $listas = [];

        foreach ($listarListasPrecios->ejecutar(true, 'nombre ASC') as $lista) {
            if ($lista instanceof ListaPrecio) {
                $listas[] = [
                    'id' => (int) $lista->id(),
                    'nombre' => $lista->nombre(),
                    'activo' => $lista->activo(),
                ];
            }
        }

        return $listas;
    }

    private function listasPreciosHabilitadas(Container $container): bool
    {
        /** @var EstadoFuncionalidades $estadoFuncionalidades */
        $estadoFuncionalidades = $container->get(EstadoFuncionalidades::class);
        $habilitadas = $estadoFuncionalidades->habilitada('listasprecios');

        return $habilitadas;
    }

    /**
     * @return array<int, array{id: int, porcentaje: string|null, precio: string|null}>
     */
    private function preciosProductoListas(Container $container, int $idProducto): array
    {
        /** @var ObtenerPrecioProductoCompleto $obtenerPrecioProductoCompleto */
        $obtenerPrecioProductoCompleto = $container->get(ObtenerPrecioProductoCompleto::class);
        $precios = [];

        foreach ($this->listasPrecios($container) as $lista) {
            $precioLista = $obtenerPrecioProductoCompleto->ejecutar($idProducto, (int) $lista['id']);
            $precios[] = [
                'id' => (int) $lista['id'],
                'porcentaje' => is_array($precioLista)
                    ? $this->formatearPorcentajeFormulario((string) $precioLista['porcentaje'])
                    : null,
                'precio' => is_array($precioLista) ? (string) $precioLista['precio'] : null,
            ];
        }

        return $precios;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosConListas(Container $container, array $productos): array
    {
        $productosConListas = [];

        foreach ($productos as $producto) {
            $producto['listas_producto'] = $this->listasProductoVista($container, $producto);
            $productosConListas[] = $producto;
        }

        return $productosConListas;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosConPermisoEliminar(Container $container, array $productos): array
    {
        /** @var PuedeEliminarProducto $puedeEliminarProducto */
        $puedeEliminarProducto = $container->get(PuedeEliminarProducto::class);
        $resultado = [];

        foreach ($productos as $producto) {
            $producto['puede_eliminar'] = $puedeEliminarProducto->ejecutar(
                (int) ($producto['id'] ?? 0)
            );
            $resultado[] = $producto;
        }

        return $resultado;
    }

    /**
     * @param array<int, array<string, mixed>> $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosConFormatoMoneda(Container $container, array $productos): array
    {
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $resultado = [];

        foreach ($productos as $producto) {
            $sinCostoStock = ! array_key_exists('stock_precio_costo_decimal', $producto)
                && ! array_key_exists('stock_precio_costo', $producto);
            $datosStock = $sinCostoStock
                ? $this->productoFormulario($container, (int) ($producto['id'] ?? 0))
                : [];
            $producto = array_replace($datosStock, $producto);
            $costoPrincipal = $this->costoOperativoProducto($container, $producto);
            $producto['costo_principal_valor'] = $costoPrincipal;
            $producto['costo_principal_formateado'] = $formateadorMoneda->formatearPrincipal(
                $costoPrincipal
            );
            $producto['tipo_stock_etiqueta'] = $this->usaStockGeneral($producto)
                ? 'Asociado'
                : 'Único';
            $resultado[] = $producto;
        }

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $producto
     * @return array<int, array{nombre: string, precio: string}>
     */
    private function listasProductoVista(Container $container, array $producto): array
    {
        $listas = [];

        foreach ($this->listasPreciosHabilitadas($container) ? $this->listasPrecios($container) : [] as $lista) {
            $precioLista = $this->precioListaVista($container, (int) ($producto['id'] ?? 0), (int) $lista['id']);
            $listas[] = [
                'nombre' => (string) $lista['nombre'],
                'precio' => $precioLista,
            ];
        }

        return $listas;
    }

    private function precioListaVista(Container $container, int $idProducto, int $idLista): string
    {
        /** @var ObtenerPrecioProductoCompleto $obtenerPrecioProductoCompleto */
        $obtenerPrecioProductoCompleto = $container->get(ObtenerPrecioProductoCompleto::class);
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $precioLista = $obtenerPrecioProductoCompleto->ejecutar($idProducto, $idLista);
        $precio = is_array($precioLista) ? (string) ($precioLista['precio'] ?? '0') : '0';
        $texto = is_array($precioLista)
            ? $formateadorMoneda->formatearPrincipal($precio)
            : 'SIN PRECIO EN ESTA LISTA';

        return $texto;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listarProductos(Container $container, string $sort = 'nombre', string $direction = 'asc'): array
    {
        /** @var ListarProductosVista $listarProductosVista */
        $listarProductosVista = $container->get(ListarProductosVista::class);
        $productos = $listarProductosVista->ejecutar($sort, $direction, $this->idListaPredeterminada($container));

        return $productos;
    }

    /**
     * @return array{sort: string, direction: string}
     */
    private function ordenamiento(
        Request $request,
        bool $stockGeneralHabilitado,
        bool $listasPreciosHabilitadas
    ): array
    {
        $columnas = ['id', 'codigo', 'nombre', 'costo_principal', 'stock', 'activo'];

        if ($listasPreciosHabilitadas) {
            $columnas[] = 'precios';
        }

        if ($stockGeneralHabilitado) {
            $columnas[] = 'tipo';
        }
        $ordenamiento = OrdenamientoListado::resolver(
            (string) $request->query('sort', 'nombre'),
            (string) $request->query('direction', 'asc'),
            $columnas,
            'nombre',
            'asc'
        );

        return $ordenamiento;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function ordenarProductos(array $productos, string $sort, string $direction): array
    {
        $columnas = [
            'id' => static fn (array $producto): int => (int) ($producto['id'] ?? 0),
            'codigo' => static fn (array $producto): string => (string) ($producto['cod_barras'] ?? ''),
            'nombre' => static fn (array $producto): string => (string) ($producto['nombre'] ?? ''),
            'costo_principal' => static fn (array $producto): float => (float) ($producto['costo_principal_valor'] ?? $producto['stock_precio_costo'] ?? 0),
            'precios' => static fn (array $producto): float => (float) ($producto['precio_final'] ?? 0),
            'stock' => static fn (array $producto): float => (float) ($producto['stock_cantidad'] ?? 0),
            'tipo' => static fn (array $producto): string => (string) ($producto['tipo_stock_etiqueta'] ?? ''),
            'activo' => static fn (array $producto): int => (bool) ($producto['activo'] ?? false) ? 1 : 0,
        ];
        $ordenados = OrdenamientoListado::ordenar($productos, $columnas, $sort, $direction);

        return $ordenados;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function filtrarProductos(array $productos, string $codigo, string $stock, string $activo): array
    {
        $filtrados = array_values(array_filter($productos, static function (array $producto) use ($codigo, $stock, $activo): bool {
            $codigoProducto = (string) ($producto['cod_barras'] ?? ($producto['codigo_barras'] ?? ''));

            $cantidad = (float) (
                $producto['stock_cantidad']
                ?? $producto['cantidad_stock']
                ?? $producto['stock_actual']
                ?? $producto['cantidad']
                ?? $producto['stock']
                ?? 0
            );

            $estaActivo = (bool) ($producto['activo'] ?? true);

            $coincideCodigo = $codigo === '' || $codigoProducto === $codigo;
            $coincideStock = $stock === ''
                || ($stock === 'con_stock' && $cantidad > 0)
                || ($stock === 'sin_stock' && $cantidad <= 0);
            $coincideActivo = $activo === ''
                || ($activo === '1' && $estaActivo)
                || ($activo === '0' && ! $estaActivo);

            return $coincideCodigo && $coincideStock && $coincideActivo;
        }));

        return $filtrados;
    }

    private function formatearPorcentajeFormulario(string $porcentaje): string
    {
        $normalizado = trim(str_replace(',', '.', $porcentaje));
        $resultado = $normalizado;
        $decimalValido = preg_match('/^-?\d+(?:\.\d+)?$/D', $normalizado) === 1;

        if ($decimalValido && str_contains($normalizado, '.')) {
            $resultado = rtrim(rtrim($normalizado, '0'), '.');
        }

        if ($resultado === '-0') {
            $resultado = '0';
        }

        return $resultado;
    }

    private function modoBusqueda(string $texto): string
    {
        $modo = preg_match('/^\d+$/', $texto) === 1 ? 'codigo' : 'texto';

        return $modo;
    }

    private function idStock(Request $request): ?int
    {
        $id = (int) $request->input('id_stock', 0);
        $idStock = $id > 0 ? $id : null;

        return $idStock;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosProducto(Request $request, Container $container, ?int $idProducto = null): array
    {
        $nombre = trim((string) $request->input('nombre', ''));
        $precioCostoTexto = trim(str_replace(',', '.', (string) $request->input('precio_costo', '0')));
        $precioCostoValido = preg_match('/^\d+(?:\.\d+)?$/D', $precioCostoTexto) === 1;
        $precioCosto = $precioCostoValido ? (float) $precioCostoTexto : -1.0;
        $monedaPrincipal = $this->monedaPrincipal($container);
        $monedaCosto = strtoupper(trim((string) $request->input('moneda_costo', $monedaPrincipal->codigo())));
        $monedaCostoValida = $this->monedaCostoValida($container, $monedaCosto);
        $gananciaTexto = trim(str_replace(',', '.', (string) $request->input('ganancia', '0')));
        $gananciaValida = preg_match('/^\d+(?:\.\d+)?$/D', $gananciaTexto) === 1;
        $ganancia = $gananciaValida ? (float) $gananciaTexto : -1.0;
        $stockGeneralHabilitado = $this->stockGeneralHabilitado($container);
        $tipoStockProducto = $stockGeneralHabilitado
            ? strtolower(trim((string) $request->input('tipo_stock_producto', '')))
            : 'unico';
        $factorConversionTexto = $stockGeneralHabilitado
            ? trim(str_replace(',', '.', (string) $request->input('factor_conversion', '1')))
            : '1';
        $factorConversionValido = preg_match('/^\d+(?:\.\d+)?$/D', $factorConversionTexto) === 1
            && bccomp($factorConversionTexto, '0', CalculadorCambioBaseMonetaria::ESCALA) > 0;
        $factorConversion = $factorConversionValido ? (float) $factorConversionTexto : 0.0;
        $listasFormulario = $this->listasPreciosHabilitadas($container)
            ? $this->listasFormulario($request)
            : ['validas' => true, 'valores' => [], 'mensaje' => ''];
        $precioCostoPrincipal = $precioCostoValido && $monedaCostoValida
            ? $this->convertirCostoPrincipal($container, $precioCostoTexto, $monedaCosto)
            : '0';
        $tipoStockValido = in_array($tipoStockProducto, ['general', 'unico'], true);
        /** @var CalculadorCambioBaseMonetaria $calculador */
        $calculador = $container->get(CalculadorCambioBaseMonetaria::class);
        $costoProductoPrincipal = $precioCostoValido && $monedaCostoValida && $tipoStockValido && $factorConversionValido
            ? $calculador->calcularCostoProducto(
                $precioCostoPrincipal,
                $factorConversionTexto,
                $tipoStockProducto === 'general'
            )
            : '0';
        $precioFinal = $gananciaValida
            ? $calculador->aplicarPorcentaje($costoProductoPrincipal, $gananciaTexto)
            : '0';
        $valido = $nombre !== ''
            && $precioCosto >= 0
            && $monedaCostoValida
            && $tipoStockValido
            && $listasFormulario['validas']
            && $gananciaValida
            && $factorConversionValido;
        $idStock = $valido ? $this->guardarStockProducto(
            $request,
            $container,
            $nombre,
            $precioCosto,
            $monedaCosto,
            (float) $precioCostoPrincipal,
            $tipoStockProducto,
            $idProducto
        ) : 0;
        $valido = $valido && $idStock > 0;
        $datos = [
            'valido' => $valido,
            'mensaje' => $valido
                ? 'Producto validado.'
                : ($listasFormulario['validas']
                    ? ($tipoStockValido ? 'Revise nombre, costo, moneda, ganancia y factor.' : 'Seleccione el tipo de stock.')
                    : (string) $listasFormulario['mensaje']),
            'nombre' => $nombre,
            'codigo_barras' => trim((string) $request->input('codigo_barras', '')),
            'tipo_stock_producto' => $tipoStockProducto,
            'id_stock' => $idStock,
            'factor_conversion' => $factorConversion,
            'ganancia' => $ganancia,
            'precio_costo' => $precioCosto,
            'moneda_costo' => $monedaCosto,
            'precio_costo_principal' => (float) $precioCostoPrincipal,
            'precio_costo_principal_decimal' => $precioCostoPrincipal,
            'costo_producto_principal_decimal' => $costoProductoPrincipal,
            'factor_conversion_decimal' => $factorConversionTexto,
            'listas_precios' => $listasFormulario['valores'],
            'precio_final' => $precioFinal,
            'activo' => (int) $request->input('activo', 1),
        ];

        return $datos;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardarPreciosListas(Container $container, int $idProducto, array $datos): bool
    {
        /** @var GuardarPrecioProducto $guardarPrecioProducto */
        $guardarPrecioProducto = $container->get(GuardarPrecioProducto::class);
        $ok = true;

        foreach ($this->listasPreciosHabilitadas($container) ? (array) $datos['listas_precios'] : [] as $idLista => $porcentaje) {
            $precio = $this->precioLista(
                $container,
                (string) $datos['costo_producto_principal_decimal'],
                (string) $porcentaje
            );
            $ok = $ok && $guardarPrecioProducto->ejecutar(
                $idProducto,
                (int) $idLista,
                (string) $porcentaje,
                $precio
            );
        }

        return $ok;
    }

    /**
     * @return array{validas: bool, valores: array<int, string>, mensaje: string}
     */
    private function listasFormulario(Request $request): array
    {
        $listasFormulario = $request->input('listas', []);
        $listas = [
            'validas' => true,
            'valores' => [],
            'mensaje' => '',
        ];

        if (is_array($listasFormulario)) {
            foreach ($listasFormulario as $idLista => $datosLista) {
                $porcentaje = is_array($datosLista) ? trim((string) ($datosLista['porcentaje'] ?? '')) : '';
                $porcentaje = str_replace(',', '.', $porcentaje);
                $formatoValido = preg_match('/^-?\d+(?:\.\d+)?$/D', $porcentaje) === 1;
                $minimoValido = $formatoValido
                    && bccomp($porcentaje, '-100', CalculadorCambioBaseMonetaria::ESCALA) >= 0;

                if ($porcentaje === '') {
                    unset($listas['valores'][(int) $idLista]);
                } elseif ($formatoValido && $minimoValido) {
                    $listas['valores'][(int) $idLista] = $porcentaje;
                } else {
                    $listas['validas'] = false;
                    $listas['mensaje'] = 'El porcentaje debe ser un decimal mayor o igual que -100 %.';
                }
            }
        }

        return $listas;
    }

    private function precioLista(
        Container $container,
        string $costoProductoPrincipal,
        string $porcentaje
    ): string {
        /** @var CalculadorCambioBaseMonetaria $calculador */
        $calculador = $container->get(CalculadorCambioBaseMonetaria::class);
        $precio = $calculador->aplicarPorcentaje($costoProductoPrincipal, $porcentaje);

        return $precio;
    }

    private function guardarStockProducto(
        Request $request,
        Container $container,
        string $nombre,
        float $precioCosto,
        string $monedaCosto,
        float $precioCostoPrincipal,
        string $tipoStockProducto,
        ?int $idProducto
    ): int {
        $idStock = (int) $request->input('id_stock', 0);
        $stock = $tipoStockProducto === 'general' && $idStock > 0 ? $this->stockPorId($container, $idStock) : null;

        if ($tipoStockProducto === 'general' && $stock instanceof Stock) {
            $idStock = $stock->tipoStock() === 'general' ? $idStock : 0;
        } elseif ($tipoStockProducto === 'unico') {
            $stockProducto = $idProducto !== null
                ? $this->stockPorProducto($container, $idProducto)
                : null;

            if ($stockProducto instanceof Stock && $stockProducto->esPropio()) {
                /** @var ActualizarStock $actualizarStock */
                $actualizarStock = $container->get(ActualizarStock::class);
                $actualizado = $actualizarStock->ejecutar(
                    (int) $stockProducto->id(),
                    $nombre,
                    $stockProducto->unidad(),
                    $stockProducto->cantidad(),
                    $precioCostoPrincipal,
                    (int) $request->input('activo', 1),
                    $stockProducto->stockMinimo(),
                    $stockProducto->stockMaximo(),
                    Stock::TIPO_PROPIO,
                    $monedaCosto,
                    $precioCosto
                );
                $idStock = $actualizado ? (int) $stockProducto->id() : 0;
            } else {
                /** @var CrearStockRetornandoId $crearStockRetornandoId */
                $crearStockRetornandoId = $container->get(CrearStockRetornandoId::class);
                $idStock = $crearStockRetornandoId->ejecutar(
                    $nombre,
                    'unidad',
                    0,
                    $precioCostoPrincipal,
                    (int) $request->input('activo', 1),
                    0,
                    0,
                    Stock::TIPO_PROPIO,
                    $monedaCosto,
                    $precioCosto
                );
            }
        } else {
            $idStock = 0;
        }

        return $idStock;
    }

    private function stockPorProducto(Container $container, int $idProducto): ?Stock
    {
        /** @var ObtenerStockPorProducto $obtenerStockPorProducto */
        $obtenerStockPorProducto = $container->get(ObtenerStockPorProducto::class);
        $stock = $obtenerStockPorProducto->ejecutar($idProducto);

        return $stock;
    }

    private function stockGeneralHabilitado(Container $container): bool
    {
        /** @var ConsultarStockGeneralHabilitado $consultarStockGeneralHabilitado */
        $consultarStockGeneralHabilitado = $container->get(ConsultarStockGeneralHabilitado::class);
        $habilitado = $consultarStockGeneralHabilitado->ejecutar();

        return $habilitado;
    }

    private function ejecutarTransaccionProducto(PDO $pdo, string $savepoint, callable $operacion): bool
    {
        $transaccionPropia = ! $pdo->inTransaction();
        $savepointCreado = false;
        $resultado = false;

        try {
            if ($transaccionPropia) {
                $pdo->beginTransaction();
            } else {
                $savepointCreado = $pdo->exec('SAVEPOINT ' . $savepoint) !== false;
            }

            $resultado = (bool) $operacion();

            if ($resultado && $transaccionPropia) {
                $pdo->commit();
            } elseif ($resultado && $savepointCreado) {
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            } elseif ($transaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            } elseif ($savepointCreado) {
                $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }
        } catch (\Throwable $throwable) {
            if ($transaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            } elseif ($savepointCreado) {
                $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            }

            report($throwable);
            $resultado = false;
        }

        return $resultado;
    }

    private function stockPorId(Container $container, int $idStock): ?Stock
    {
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $container->get(BuscarStockPorId::class);
        $stock = $buscarStockPorId->ejecutar($idStock);
        $stockEncontrado = $stock instanceof Stock ? $stock : null;

        return $stockEncontrado;
    }

    /**
     * @return array<string, mixed>
     */
    private function configuracionMonedas(Container $container): array
    {
        $principal = $this->monedaPrincipal($container);
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $monedas = [];

        foreach ($this->monedasActivas($container) as $moneda) {
            $monedas[] = [
                'id' => $moneda->id(),
                'nombre' => $moneda->nombre(),
                'codigo' => $moneda->codigo(),
                'simbolo' => $moneda->simbolo(),
                'decimales' => $moneda->decimales(),
                'separador_decimal' => $moneda->separadorDecimal(),
                'separador_miles' => $moneda->separadorMiles(),
                'posicion_simbolo' => $moneda->posicionSimbolo(),
                'valor_conversion' => $moneda->valorConversion(),
                'es_base' => $moneda->esBase(),
            ];
        }

        return [
            'moneda_principal' => $principal->codigo(),
            'simbolo_principal' => $principal->simbolo(),
            'decimales_principal' => $principal->decimales(),
            'separador_decimal_principal' => $principal->separadorDecimal(),
            'separador_miles_principal' => $principal->separadorMiles(),
            'posicion_simbolo_principal' => $principal->posicionSimbolo(),
            'cero_formateado' => $formateadorMoneda->formatearPrincipal('0'),
            'monedas' => $monedas,
        ];
    }

    /** @return Moneda[] */
    private function monedasActivas(Container $container): array
    {
        /** @var ListarMonedasActivas $listarMonedasActivas */
        $listarMonedasActivas = $container->get(ListarMonedasActivas::class);
        $monedas = $listarMonedasActivas->ejecutar();

        return $monedas;
    }

    private function monedaPrincipal(Container $container): Moneda
    {
        /** @var ConversorMonedas $conversorMonedas */
        $conversorMonedas = $container->get(ConversorMonedas::class);
        $principal = $conversorMonedas->principal();

        return $principal;
    }

    private function monedaCostoValida(Container $container, string $codigo): bool
    {
        $valida = false;

        foreach ($this->monedasActivas($container) as $moneda) {
            if ($moneda->codigo() === $codigo) {
                $valida = true;
            }
        }

        return $valida;
    }

    private function convertirCostoPrincipal(
        Container $container,
        string $importe,
        string $codigo
    ): string {
        /** @var ConversorMonedas $conversorMonedas */
        $conversorMonedas = $container->get(ConversorMonedas::class);
        $convertido = $conversorMonedas->convertirAPrincipal($importe, $codigo);

        return $convertido;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosJson(Container $container, array $productos): array
    {
        $datos = [];

        foreach ($productos as $producto) {
            $formulario = $this->productoFormulario($container, (int) ($producto['id'] ?? 0));
            $precio = (float) ($producto['precio'] ?? 0);
            $precio = $precio > 0 ? $precio : (float) ($formulario['precio_final'] ?? ($producto['precio_final'] ?? 0));
            $codigoMoneda = (string) ($formulario['stock_moneda_costo'] ?? $this->monedaPrincipal($container)->codigo());
            $costoPrincipal = $this->costoOperativoProducto($container, $formulario);
            $datos[] = [
                'id' => (int) ($producto['id'] ?? 0),
                'codigo_barras' => (string) ($producto['cod_barras'] ?? ''),
                'nombre' => (string) ($producto['nombre'] ?? ''),
                'precio' => $precio,
                'precio_costo' => (float) ($formulario['stock_costo_origen_decimal'] ?? ($formulario['stock_costo_origen'] ?? 0)),
                'moneda_costo' => $codigoMoneda,
                'precio_costo_principal' => (float) $costoPrincipal,
                'costo_principal_formateado' => $this->formatearCostoPrincipal(
                    $container,
                    $costoPrincipal
                ),
                'tipo_stock' => (string) ($formulario['stock_tipo_stock'] ?? ''),
                'tipo_stock_etiqueta' => $this->usaStockGeneral($formulario)
                    ? 'Asociado'
                    : 'Único',
                'precio_final' => $precio,
                'listas_producto' => (array) ($producto['listas_producto'] ?? []),
                'stock' => (float) ($formulario['stock_cantidad'] ?? ($producto['stock_cantidad'] ?? 0)),
                'activo' => (bool) ($formulario['activo'] ?? ($producto['activo'] ?? true)),
                'puede_eliminar' => (bool) ($producto['puede_eliminar'] ?? false),
            ];
        }

        return $datos;
    }

    private function formatearCostoPrincipal(Container $container, string $importe): string
    {
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $resultado = $formateadorMoneda->formatearPrincipal($importe);

        return $resultado;
    }

    /** @param array<string, mixed> $producto */
    private function costoOperativoProducto(Container $container, array $producto): string
    {
        /** @var CalculadorCambioBaseMonetaria $calculador */
        $calculador = $container->get(CalculadorCambioBaseMonetaria::class);
        $costoStock = (string) (
            $producto['stock_precio_costo_decimal']
            ?? $producto['stock_precio_costo']
            ?? '0'
        );
        $factor = (string) (
            $producto['factor_conversion_decimal']
            ?? $producto['factor_conversion']
            ?? '1'
        );
        $resultado = $calculador->calcularCostoProducto(
            $costoStock,
            $factor,
            $this->usaStockGeneral($producto)
        );

        return $resultado;
    }

    /** @param array<string, mixed> $producto */
    private function usaStockGeneral(array $producto): bool
    {
        $resultado = (string) ($producto['stock_tipo_stock'] ?? $producto['tipo_stock'] ?? '') === Stock::TIPO_GENERAL;

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    private function productoFormulario(Container $container, int $idProducto): array
    {
        /** @var BuscarProductoFormularioPorId $buscarProductoFormularioPorId */
        $buscarProductoFormularioPorId = $container->get(BuscarProductoFormularioPorId::class);
        $producto = $idProducto > 0 ? $buscarProductoFormularioPorId->ejecutar($idProducto) : null;
        $datos = is_array($producto) ? $producto : [];

        return $datos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    /**
     * @param  array<int, array<string, mixed>>  $productos
     * @param  array<string, string>  $query
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginar(array $productos, Request $request, array $query): LengthAwarePaginator
    {
        $pagina = max(1, (int) $request->query('page', 1));
        $porPagina = 10;
        $items = array_slice($productos, ($pagina - 1) * $porPagina, $porPagina);
        $paginador = new LengthAwarePaginator(
            $items,
            count($productos),
            $porPagina,
            $pagina,
            [
                'path' => $request->url(),
                'query' => array_filter($query, static fn (string $valor): bool => $valor !== ''),
            ]
        );

        return $paginador;
    }
}
