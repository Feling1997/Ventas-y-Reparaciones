<?php

declare(strict_types=1);

namespace App\Http\Controllers\Productos;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Ventas\Configuracion\Application\ObtenerConfiguracionGeneral;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\GuardarPrecioProducto;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Application\ObtenerListaPrecioPredeterminada;
use Ventas\ListasPrecios\Application\ObtenerPrecioProductoCompleto;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;
use Ventas\Productos\Application\ActualizarProducto;
use Ventas\Productos\Application\BuscarProductoFormularioPorId;
use Ventas\Productos\Application\BuscarProductoPorId;
use Ventas\Productos\Application\BuscarProductosParaVenta;
use Ventas\Productos\Application\CrearProductoRetornandoId;
use Ventas\Productos\Application\ListarProductosVista;
use Ventas\Stock\Application\BuscarStockPorId;
use Ventas\Stock\Application\CrearStockRetornandoId;
use Ventas\Stock\Domain\Entidades\Stock;

final class ProductosController extends Controller
{
    private const LIMITE_BUSQUEDA = 20;

    public function index(Request $request, Container $container): View
    {
        $q = trim((string) $request->query('q', ''));
        $codigo = trim((string) $request->query('codigo', ''));
        $stock = trim((string) $request->query('stock', ''));
        $activo = trim((string) $request->query('activo', ''));
        $productos = $q !== '' ? $this->buscarProductos($container, $q, self::LIMITE_BUSQUEDA) : $this->listarProductos($container);
        $productos = $this->filtrarProductos($productos, $codigo, $stock, $activo);
        $productos = $this->productosConListas($container, $productos);
        $paginador = $this->paginar($productos, $request, [
            'q' => $q,
            'codigo' => $codigo,
            'stock' => $stock,
            'activo' => $activo,
        ]);
        $vista = view('productos.index', [
            'q' => $q,
            'codigo' => $codigo,
            'stockFiltro' => $stock,
            'activoFiltro' => $activo,
            'productos' => $paginador,
            'configuracionMonedas' => $this->configuracionMonedas($container),
            'listasPrecios' => $this->listasPrecios($container),
        ]);

        return $vista;
    }

    public function buscar(Request $request, Container $container): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $codigo = trim((string) $request->query('codigo', ''));
        $stock = trim((string) $request->query('stock', ''));
        $activo = trim((string) $request->query('activo', ''));
        $productos = $q !== '' ? $this->buscarProductos($container, $q, self::LIMITE_BUSQUEDA) : $this->listarProductos($container);
        $productos = array_slice($this->filtrarProductos($productos, $codigo, $stock, $activo), 0, self::LIMITE_BUSQUEDA);
        $productos = $this->productosConListas($container, $productos);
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
            $datos['listas_precios'] = $this->preciosProductoListas($container, $id);
        }

        $respuesta = response()->json(['producto' => $datos], $datos !== null ? 200 : 404);

        return $respuesta;
    }

    public function store(Request $request, Container $container): JsonResponse
    {
        /** @var CrearProductoRetornandoId $crearProductoRetornandoId */
        $crearProductoRetornandoId = $container->get(CrearProductoRetornandoId::class);
        $datos = $this->datosProducto($request, $container);
        $codigoDuplicado = $datos['valido'] && !$this->codigoBarrasDisponible($container, (string) $datos['codigo_barras'], null);
        $idProducto = !$codigoDuplicado && $datos['valido'] ? $crearProductoRetornandoId->ejecutar(
            (string) $datos['nombre'],
            (string) $datos['codigo_barras'],
            (int) $datos['id_stock'] > 0 ? (int) $datos['id_stock'] : null,
            (float) $datos['factor_conversion'],
            (float) $datos['ganancia'],
            (float) $datos['precio_final'],
            (int) $datos['activo']
        ) : 0;
        $ok = false;
        $mensaje = '';

        if (!$datos['valido']) {
            $mensaje = (string)$datos['mensaje'];
        } elseif ($idProducto <= 0) {
            $mensaje = 'No se pudo crear el producto.';
        } elseif (!$this->guardarPreciosListas($request,$container,$idProducto,$datos)) {
            $mensaje = 'No se pudieron guardar las listas de precios.';
        } else {
            $ok = true;
            $mensaje = 'Producto guardado.';
        }
        $respuesta = response()->json([
            'ok'=>$ok,
            'mensaje'=>$mensaje,
            'producto'=>$datos
        ], $ok ? 201 : 422);

        return $respuesta;
    }

    public function update(int $id, Request $request, Container $container): JsonResponse
    {
        /** @var ActualizarProducto $actualizarProducto */
        $actualizarProducto = $container->get(ActualizarProducto::class);
        $datos = $this->datosProducto($request, $container);
        $codigoDuplicado = $datos['valido'] && !$this->codigoBarrasDisponible($container, (string) $datos['codigo_barras'], $id);
        $ok = !$codigoDuplicado && $datos['valido'] && $actualizarProducto->ejecutar(
            $id,
            (string) $datos['nombre'],
            (string) $datos['codigo_barras'],
            (int) $datos['id_stock'] > 0 ? (int) $datos['id_stock'] : null,
            (float) $datos['factor_conversion'],
            (float) $datos['ganancia'],
            (float) $datos['precio_final'],
            (int) $datos['activo']
        );
        $ok = $ok && $this->guardarPreciosListas($request, $container, $id, $datos);
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $codigoDuplicado ? 'El código de barras ya está en uso.' : ($ok ? 'Producto actualizado.' : (string) $datos['mensaje']),
            'producto' => $datos,
        ], $ok ? 200 : 422);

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

    /**
     * @return array<int, array{id: int, porcentaje: float|null, precio: float|null}>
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
                'porcentaje' => is_array($precioLista) ? (float) $precioLista['porcentaje'] : null,
                'precio' => is_array($precioLista) ? (float) $precioLista['precio'] : null,
            ];
        }

        return $precios;
    }

    /**
     * @param array<int, array<string, mixed>> $productos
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
     * @param array<string, mixed> $producto
     * @return array<int, array{nombre: string, precio: string}>
     */
    private function listasProductoVista(Container $container, array $producto): array
    {
        $listas = [];

        foreach ($this->listasPrecios($container) as $lista) {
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
        $precioLista = $obtenerPrecioProductoCompleto->ejecutar($idProducto, $idLista);
        $precio = is_array($precioLista) ? (float) ($precioLista['precio'] ?? 0) : 0.0;

        $texto = $precio > 0 ? '$ ' . number_format($precio, 2, ',', '.') : 'SIN PRECIO EN ESTA LISTA';

        return $texto;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listarProductos(Container $container): array
    {
        /** @var ListarProductosVista $listarProductosVista */
        $listarProductosVista = $container->get(ListarProductosVista::class);
        $productos = $listarProductosVista->ejecutar('nombre', 'ASC', $this->idListaPredeterminada($container));

        return $productos;
    }

    /**
     * @param array<int, array<string, mixed>> $productos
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

            $coincideCodigo = $codigo === '' || stripos($codigoProducto, $codigo) !== false;
            $coincideStock = $stock === ''
                || ($stock === 'con_stock' && $cantidad > 0)
                || ($stock === 'sin_stock' && $cantidad <= 0);
            $coincideActivo = $activo === ''
                || ($activo === '1' && $estaActivo)
                || ($activo === '0' && !$estaActivo);

            return $coincideCodigo && $coincideStock && $coincideActivo;
        }));

        return $filtrados;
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
    private function datosProducto(Request $request, Container $container): array
    {
        $nombre = trim((string) $request->input('nombre', ''));
        $precioCosto = (float) $request->input('precio_costo', 0);
        $monedaCosto = strtoupper(trim((string) $request->input('moneda_costo', 'ARS')));
        $ganancia = (float) $request->input('ganancia', 0);
        $factorConversion = (float) $request->input('factor_conversion', 1);
        $tipoStockProducto = strtolower(trim((string) $request->input('tipo_stock_producto', '')));
        $dolarVenta = (float) $request->input('dolar_venta', $this->dolarVenta($container));
        $precioCostoArs = $this->precioCostoArs($precioCosto, $monedaCosto, $dolarVenta);
        $tipoStockValido = in_array($tipoStockProducto, ['general', 'unico'], true);
        $valido = $nombre !== ''
            && $precioCosto >= 0
            && in_array($monedaCosto, ['ARS', 'USD'], true)
            && $tipoStockValido
            && $dolarVenta > 0
            && $ganancia >= 0
            && $factorConversion > 0;
        $idStock = $valido ? $this->guardarStockProducto($request, $container, $nombre, $precioCosto, $monedaCosto, $precioCostoArs, $tipoStockProducto) : 0;
        $valido = $valido && $idStock > 0;
        $datos = [
            'valido' => $valido,
            'mensaje' => $valido ? 'Producto validado.' : ($tipoStockValido ? 'Revise nombre, costo, moneda, dolar, ganancia y factor.' : 'Seleccione el tipo de stock.'),
            'nombre' => $nombre,
            'codigo_barras' => trim((string) $request->input('codigo_barras', '')),
            'tipo_stock_producto' => $tipoStockProducto,
            'id_stock' => $idStock,
            'factor_conversion' => $factorConversion,
            'ganancia' => $ganancia,
            'precio_costo' => $precioCosto,
            'moneda_costo' => $monedaCosto,
            'dolar_venta' => $dolarVenta,
            'precio_costo_ars' => $precioCostoArs,
            'precio_final' => round(($precioCostoArs * $factorConversion) * (1 + ($ganancia / 100)), 2),
            'activo' => (int) $request->input('activo', 1),
        ];

        return $datos;
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function guardarPreciosListas(Request $request, Container $container, int $idProducto, array $datos): bool
    {
        /** @var GuardarPrecioProducto $guardarPrecioProducto */
        $guardarPrecioProducto = $container->get(GuardarPrecioProducto::class);
        $ok = true;

        foreach ($this->listasFormulario($request) as $idLista => $porcentaje) {
            if ($porcentaje > 0) {
                $precio = $this->precioLista(
                    (float) $datos['precio_costo_ars'],
                    (float) $datos['factor_conversion'],
                    $porcentaje
                );
                $ok = $ok && $guardarPrecioProducto->ejecutar($idProducto, $idLista, $porcentaje, $precio);
            }
        }

        return $ok;
    }

    /**
     * @return array<int, float>
     */
    private function listasFormulario(Request $request): array
    {
        $listasFormulario = $request->input('listas', []);
        $listas = [];

        if (is_array($listasFormulario)) {
            foreach ($listasFormulario as $idLista => $datosLista) {
                $porcentaje = is_array($datosLista) ? trim((string) ($datosLista['porcentaje'] ?? '')) : '';

                if ($porcentaje !== '') {
                    $listas[(int) $idLista] = max(0.0, (float) str_replace(',', '.', $porcentaje));
                }
            }
        }

        return $listas;
    }

    private function precioLista(float $precioCostoArs, float $factorConversion, float $porcentaje): float
    {
        $precio = round(($precioCostoArs * $factorConversion) * (1 + ($porcentaje / 100)), 2);

        return $precio;
    }

    private function guardarStockProducto(
        Request $request,
        Container $container,
        string $nombre,
        float $precioCosto,
        string $monedaCosto,
        float $precioCostoArs,
        string $tipoStockProducto
    ): int {
        $idStock = (int) $request->input('id_stock', 0);
        $stock = $tipoStockProducto === 'general' && $idStock > 0 ? $this->stockPorId($container, $idStock) : null;

        if ($tipoStockProducto === 'general' && $stock instanceof Stock) {
            $idStock = $stock->tipoStock() === 'general' ? $idStock : 0;
        } elseif ($tipoStockProducto === 'unico') {
            /** @var CrearStockRetornandoId $crearStockRetornandoId */
            $crearStockRetornandoId = $container->get(CrearStockRetornandoId::class);
            $idStock = $crearStockRetornandoId->ejecutar(
                $nombre,
                'unidad',
                0,
                $precioCostoArs,
                (int) $request->input('activo', 1),
                0,
                0,
                'propio',
                $monedaCosto,
                $precioCosto
            );
        } else {
            $idStock = 0;
        }

        return $idStock;
    }

    private function precioCostoArs(float $precioCosto, string $monedaCosto, float $dolarVenta): float
    {
        $precioCostoArs = $monedaCosto === 'USD' ? $precioCosto * $dolarVenta : $precioCosto;

        return round($precioCostoArs, 2);
    }

    private function stockPorId(Container $container, int $idStock): ?Stock
    {
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $container->get(BuscarStockPorId::class);
        $stock = $buscarStockPorId->ejecutar($idStock);
        $stockEncontrado = $stock instanceof Stock ? $stock : null;

        return $stockEncontrado;
    }

    private function dolarVenta(Container $container): float
    {
        $configuracion = $this->configuracionMonedas($container);
        $dolarVenta = (float) ($configuracion['dolar_venta'] ?? 1220);

        return $dolarVenta;
    }

    /**
     * @return array<string, mixed>
     */
    private function configuracionMonedas(Container $container): array
    {
        /** @var ObtenerConfiguracionGeneral $obtenerConfiguracionGeneral */
        $obtenerConfiguracionGeneral = $container->get(ObtenerConfiguracionGeneral::class);
        $configuracion = $obtenerConfiguracionGeneral->ejecutar();

        return [
            'moneda_principal' => (string) ($configuracion['moneda_principal'] ?? 'ARS'),
            'dolar_compra' => (float) ($configuracion['dolar_compra'] ?? 1220),
            'dolar_venta' => (float) ($configuracion['dolar_venta'] ?? ($configuracion['productos_cotizacion_dolar'] ?? 1220)),
            'dolar_fecha_actualizacion' => (string) ($configuracion['dolar_fecha_actualizacion'] ?? ''),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $productos
     * @return array<int, array<string, mixed>>
     */
    private function productosJson(Container $container, array $productos): array
    {
        $datos = [];

        foreach ($productos as $producto) {
            $formulario = $this->productoFormulario($container, (int) ($producto['id'] ?? 0));
            $precio = (float) ($producto['precio'] ?? 0);
            $precio = $precio > 0 ? $precio : (float) ($formulario['precio_final'] ?? ($producto['precio_final'] ?? 0));
            $datos[] = [
                'id' => (int) ($producto['id'] ?? 0),
                'codigo_barras' => (string) ($producto['cod_barras'] ?? ''),
                'nombre' => (string) ($producto['nombre'] ?? ''),
                'precio' => $precio,
                'precio_costo' => (float) ($formulario['stock_costo_origen'] ?? ($formulario['stock_precio_costo'] ?? 0)),
                'moneda_costo' => (string) ($formulario['stock_moneda_costo'] ?? 'ARS'),
                'precio_costo_ars' => (float) ($formulario['stock_precio_costo'] ?? 0),
                'precio_final' => $precio,
                'listas_producto' => (array) ($producto['listas_producto'] ?? []),
                'stock' => (float) ($formulario['stock_cantidad'] ?? ($producto['stock_cantidad'] ?? 0)),
                'activo' => (bool) ($formulario['activo'] ?? ($producto['activo'] ?? true)),
            ];
        }

        return $datos;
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
     * @param array<int, array<string, mixed>> $productos
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    /**
     * @param array<int, array<string, mixed>> $productos
     * @param array<string, string> $query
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
