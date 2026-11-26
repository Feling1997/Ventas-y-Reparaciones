<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ListarMonedasActivas;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Stock\Application\ActualizarStock;
use Ventas\Stock\Application\AlertasStockBajo;
use Ventas\Stock\Application\BuscarStockPorId;
use Ventas\Stock\Application\ContarProductosAsociadosStock;
use Ventas\Stock\Application\CrearStock;
use Ventas\Stock\Application\EliminarStock;
use Ventas\Stock\Application\InicializarAlertasStock;
use Ventas\Stock\Application\ListarFaltantes;
use Ventas\Stock\Application\ListarStock;
use Ventas\Stock\Application\MarcarAlertaLeida;
use Ventas\Stock\Application\ObtenerStockActivo;
use Ventas\Stock\Application\ResumenAlertasStockBajo;
use Ventas\Stock\Application\SumarCantidadStock;
use Ventas\Stock\Domain\Entidades\Stock;

final class StockController extends Controller
{
    private const LIMITE_BUSQUEDA = 20;

    public function index(Request $request, Container $container): View|Response
    {
        $q = trim((string) $request->query('q', ''));
        $idUsuario = $this->idUsuario($request);
        $stockGeneralHabilitado = $this->stockGeneralHabilitado($container);
        $tipo = $this->tipoFiltro($request, $stockGeneralHabilitado);
        $this->inicializarAlertas($container);
        $ordenamiento = $this->ordenamiento($request, $stockGeneralHabilitado);
        $stocks = $q !== ''
            ? $this->buscarStock($container, $q, self::LIMITE_BUSQUEDA, $ordenamiento['sort'], $ordenamiento['direction'])
            : array_slice($this->listarStock($container, $ordenamiento['sort'], $ordenamiento['direction']), 0, self::LIMITE_BUSQUEDA);
        $stocks = $this->filtrarActivo($stocks, (string) $request->query('activo', ''));
        $stocks = $this->filtrarTipo(
            $container,
            $stocks,
            $tipo,
            $idUsuario
        );
        $stocks = $this->ordenarStock($container, $stocks, $ordenamiento['sort'], $ordenamiento['direction']);
        $paginador = $this->paginar($stocks, $request, [
            'q' => $q,
            'activo' => (string) $request->query('activo', ''),
            'tipo' => $tipo,
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
        ]);
        $vista = view('stock.index', [
            'q' => $q,
            'stocks' => $paginador,
            'resumenAlertas' => $this->resumenAlertas($container, $idUsuario),
            'monedasStock' => $this->monedasStock($container),
            'activo' => (string) $request->query('activo', ''),
            'tipo' => $tipo,
            'costosStock' => $this->costosStock($container, $stocks),
            'monedaPrincipal' => $this->monedaPrincipalDatos($container),
            'stockPuedeEliminar' => $this->permisosEliminarStock($container, $paginador->items()),
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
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
        $idUsuario = $this->idUsuario($request);
        $stockGeneralHabilitado = $this->stockGeneralHabilitado($container);
        $tipo = $this->tipoFiltro($request, $stockGeneralHabilitado);
        $ordenamiento = $this->ordenamiento($request, $stockGeneralHabilitado);
        $stocks = $q !== ''
            ? $this->buscarStock($container, $q, self::LIMITE_BUSQUEDA, $ordenamiento['sort'], $ordenamiento['direction'])
            : array_slice($this->listarStock($container, $ordenamiento['sort'], $ordenamiento['direction']), 0, self::LIMITE_BUSQUEDA);
        $stocks = $this->filtrarActivo($stocks, (string) $request->query('activo', ''));
        $stocks = $this->filtrarTipo(
            $container,
            $stocks,
            $tipo,
            $idUsuario
        );
        $stocks = $this->ordenarStock($container, $stocks, $ordenamiento['sort'], $ordenamiento['direction']);
        $respuesta = response()->json([
            'data' => $this->stocksJson($container, $stocks),
            'limite' => self::LIMITE_BUSQUEDA,
        ]);

        return $respuesta;
    }

    public function store(Request $request, Container $container): JsonResponse
    {
        $principal = $this->monedaPrincipal($container);
        $monedaCosto = strtoupper(trim((string) $request->input('moneda_costo', $principal->codigo())));
        $monedaValida = $this->monedaStockValida($container, $monedaCosto);
        $costoOrigenTexto = trim(str_replace(',', '.', (string) $request->input('precio_costo', '0')));
        $costoValido = preg_match('/^\d+(?:\.\d+)?$/D', $costoOrigenTexto) === 1;
        $costoOrigen = $costoValido ? (float) $costoOrigenTexto : -1.0;
        $precioCosto = $monedaValida && $costoValido
            ? (float) $this->convertirCostoPrincipal($container, $costoOrigenTexto, $monedaCosto)
            : 0.0;
        /** @var CrearStock $crearStock */
        $crearStock = $container->get(CrearStock::class);
        $ok = $monedaValida && $costoValido && $crearStock->ejecutar(
            trim((string) $request->input('nombre', '')),
            trim((string) $request->input('unidad', 'unidad')),
            (float) $request->input('cantidad', 0),
            $precioCosto,
            (int) $request->input('activo', 1),
            (float) $request->input('stock_minimo', 0),
            (float) $request->input('stock_maximo', 0),
            $this->stockGeneralHabilitado($container) ? Stock::TIPO_GENERAL : Stock::TIPO_PROPIO,
            $monedaCosto,
            $costoOrigen
        );
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $ok
                ? 'Stock guardado.'
                : ($monedaValida ? 'No se pudo guardar el stock.' : 'Seleccioná una moneda válida.'),
        ], $ok ? 201 : 422);

        return $respuesta;
    }

    public function update(int $id, Request $request, Container $container): JsonResponse
    {
        $principal = $this->monedaPrincipal($container);
        $monedaCosto = strtoupper(trim((string) $request->input('moneda_costo', $principal->codigo())));
        $monedaValida = $this->monedaStockValida($container, $monedaCosto);
        $costoOrigenTexto = trim(str_replace(',', '.', (string) $request->input('precio_costo', '0')));
        $costoValido = preg_match('/^\d+(?:\.\d+)?$/D', $costoOrigenTexto) === 1;
        $costoOrigen = $costoValido ? (float) $costoOrigenTexto : -1.0;
        $precioCosto = $monedaValida && $costoValido
            ? (float) $this->convertirCostoPrincipal($container, $costoOrigenTexto, $monedaCosto)
            : 0.0;
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $container->get(BuscarStockPorId::class);
        $stockActual = $buscarStockPorId->ejecutar($id);
        /** @var ActualizarStock $actualizarStock */
        $actualizarStock = $container->get(ActualizarStock::class);
        $ok = $stockActual instanceof Stock
            && $monedaValida
            && $costoValido
            && $actualizarStock->ejecutar(
                $id,
                trim((string) $request->input('nombre', '')),
                trim((string) $request->input('unidad', 'unidad')),
                $stockActual->cantidad(),
                $precioCosto,
                (int) $request->input('activo', 1),
                (float) $request->input('stock_minimo', 0),
                (float) $request->input('stock_maximo', 0),
                '',
                $monedaCosto,
                $costoOrigen,
                $request->boolean('activar_productos_asociados')
            );
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $ok
                ? 'Stock actualizado.'
                : ($monedaValida ? 'No se pudo actualizar el stock.' : 'Seleccioná una moneda válida.'),
        ], $ok ? 200 : 422);

        return $respuesta;
    }

    public function sumar(int $id, Request $request, Container $container): JsonResponse
    {
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $container->get(BuscarStockPorId::class);
        $stock = $buscarStockPorId->ejecutar($id);
        $ajusteRaw = $request->input('cantidad');
        $ajuste = is_numeric($ajusteRaw) ? (float) $ajusteRaw : 0;
        $ajusteValido = is_numeric($ajusteRaw) && $ajuste !== 0.0;
        $stockAnterior = $stock instanceof Stock ? $stock->cantidad() : null;
        $stockNegativo = $stock instanceof Stock && ($stock->cantidad() + $ajuste) < 0;
        /** @var SumarCantidadStock $sumarCantidadStock */
        $sumarCantidadStock = $container->get(SumarCantidadStock::class);
        $ok = $stock instanceof Stock
            && $ajusteValido
            && ! $stockNegativo
            && $sumarCantidadStock->ejecutar(
                $id,
                $ajuste,
                $this->idUsuario($request),
                trim((string) $request->input('motivo', ''))
            );
        $stockActualizado = $ok ? $buscarStockPorId->ejecutar($id) : null;
        $mensaje = $stockNegativo
            ? 'El stock no puede quedar negativo.'
            : (! $ajusteValido
                ? 'Ingresá una cantidad de ajuste distinta de cero.'
                : ($ok ? 'Stock actualizado correctamente.' : 'No se pudo actualizar el stock.'));
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $mensaje,
            'cantidad' => $stockActualizado instanceof Stock ? $stockActualizado->cantidad() : null,
            'stock_anterior' => $stockAnterior,
            'ajuste' => $ajuste,
            'stock_final' => $stockActualizado instanceof Stock
                ? $stockActualizado->cantidad()
                : $stockAnterior,
        ], $ok ? 200 : 422);

        return $respuesta;
    }

    public function destroy(int $id, Container $container): JsonResponse
    {
        /** @var EliminarStock $eliminarStock */
        $eliminarStock = $container->get(EliminarStock::class);
        $resultado = $eliminarStock->ejecutar($id);
        $ok = $resultado['eliminado'];
        $mensaje = 'No se pudo eliminar el stock.';

        if ($resultado['protegido']) {
            $mensaje = 'No se puede eliminar el stock porque posee productos o información histórica relacionada. Solo puede editarse.';
        } elseif ($ok) {
            $mensaje = 'Stock eliminado.';
        }

        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $mensaje,
        ], $ok ? 200 : 409);

        return $respuesta;
    }

    public function autocompletar(Request $request, Container $container): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $stocks = $q !== '' ? $this->buscarStock($container, $q, self::LIMITE_BUSQUEDA) : array_slice($this->listarStock($container), 0, self::LIMITE_BUSQUEDA);
        $respuesta = response()->json(
            $this->stocksJson($container, $stocks)
        );

        return $respuesta;
    }

    public function faltantes(Container $container): JsonResponse
    {
        /** @var ListarFaltantes $listarFaltantes */
        $listarFaltantes = $container->get(ListarFaltantes::class);
        $faltantes = $listarFaltantes->ejecutar(true);
        $respuesta = response()->json([
            'data' => array_slice($this->filasStockJson($faltantes), 0, self::LIMITE_BUSQUEDA),
            'limite' => self::LIMITE_BUSQUEDA,
        ]);

        return $respuesta;
    }

    public function alertas(Request $request, Container $container): JsonResponse
    {
        $this->inicializarAlertas($container);
        $idUsuario = $this->idUsuario($request);
        /** @var AlertasStockBajo $alertasStockBajo */
        $alertasStockBajo = $container->get(AlertasStockBajo::class);
        $alertas = $alertasStockBajo->ejecutar($idUsuario, true, 'bajo');
        $respuesta = response()->json([
            'resumen' => $this->resumenAlertas($container, $idUsuario),
            'data' => array_slice($this->filasAlertaJson($alertas), 0, self::LIMITE_BUSQUEDA),
            'limite' => self::LIMITE_BUSQUEDA,
        ]);

        return $respuesta;
    }

    public function marcarAlertaLeida(
        int $idProducto,
        Request $request,
        Container $container
    ): JsonResponse {
        $this->inicializarAlertas($container);
        /** @var MarcarAlertaLeida $marcarAlertaLeida */
        $marcarAlertaLeida = $container->get(MarcarAlertaLeida::class);
        $ok = $marcarAlertaLeida->ejecutar($idProducto, $this->idUsuario($request));
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $ok ? 'Alerta marcada como leída.' : 'No se pudo actualizar la alerta.',
        ], $ok ? 200 : 422);

        return $respuesta;
    }

    public function marcarTodasAlertasLeidas(Request $request, Container $container): JsonResponse
    {
        $this->inicializarAlertas($container);
        $idUsuario = $this->idUsuario($request);
        /** @var AlertasStockBajo $alertasStockBajo */
        $alertasStockBajo = $container->get(AlertasStockBajo::class);
        /** @var MarcarAlertaLeida $marcarAlertaLeida */
        $marcarAlertaLeida = $container->get(MarcarAlertaLeida::class);
        $marcadas = 0;

        foreach ($alertasStockBajo->ejecutar($idUsuario, false, 'bajo') as $alerta) {
            $idProducto = (int) ($alerta['id_producto'] ?? 0);

            if ($idProducto > 0 && $marcarAlertaLeida->ejecutar($idProducto, $idUsuario)) {
                $marcadas++;
            }
        }

        $respuesta = response()->json([
            'ok' => true,
            'mensaje' => $marcadas === 1
                ? 'Se marcó una alerta como leída.'
                : "Se marcaron {$marcadas} alertas como leídas.",
            'marcadas' => $marcadas,
        ]);

        return $respuesta;
    }

    public function mostrar(int $id, Container $container): JsonResponse
    {
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $container->get(BuscarStockPorId::class);
        $stock = $buscarStockPorId->ejecutar($id);
        $datos = $stock instanceof Stock ? $this->stockJson($container, $stock) : null;

        if (is_array($datos)) {
            /** @var ContarProductosAsociadosStock $contarProductos */
            $contarProductos = $container->get(ContarProductosAsociadosStock::class);
            $datos['productos_asociados'] = $contarProductos->ejecutar($id);
            $datos['puede_eliminar'] = $datos['productos_asociados'] === 0;
        }

        $respuesta = response()->json(['stock' => $datos], $datos !== null ? 200 : 404);

        return $respuesta;
    }

    /**
     * @return array<int, Stock>
     */
    private function buscarStock(
        Container $container,
        string $texto,
        int $limite,
        string $sort = 'nombre',
        string $direction = 'asc'
    ): array {
        $stocks = [];

        if ($texto !== '') {
            $stocks = $this->buscarPorTexto($container, mb_strtolower($texto), $limite, $sort, $direction);
        }

        return $stocks;
    }

    /**
     * @return array<int, Stock>
     */
    private function listarStock(Container $container, string $sort = 'nombre', string $direction = 'asc'): array
    {
        /** @var ListarStock $listarStock */
        $listarStock = $container->get(ListarStock::class);
        $stocks = $listarStock->ejecutar($sort, $direction);

        return $stocks;
    }

    /**
     * @return array<int, Stock>
     */
    private function buscarPorTexto(
        Container $container,
        string $texto,
        int $limite,
        string $sort,
        string $direction
    ): array {
        /** @var ListarStock $listarStock */
        $listarStock = $container->get(ListarStock::class);
        $stocks = [];

        foreach ($listarStock->ejecutar($sort, $direction) as $stock) {
            $coincide = $stock instanceof Stock
                && (str_contains(mb_strtolower($stock->nombre()), $texto) || (string) $stock->id() === $texto);

            if ($coincide && count($stocks) < $limite) {
                $stocks[] = $stock;
            }
        }

        return $stocks;
    }

    /**
     * @param  array<int, Stock>  $stocks
     * @return array<int, Stock>
     */
    private function filtrarActivo(array $stocks, string $activo): array
    {
        $filtrados = $stocks;

        if ($activo !== '') {
            $esperado = $activo === '1';
            $filtrados = array_values(array_filter(
                $stocks,
                static fn (Stock $stock): bool => $stock->activo() === $esperado
            ));
        }

        return $filtrados;
    }

    /**
     * @param array<int, Stock> $stocks
     * @return array<int, Stock>
     */
    private function filtrarTipo(
        Container $container,
        array $stocks,
        string $tipo,
        int $idUsuario
    ): array
    {
        $filtrados = $stocks;
        $tiposRelacion = [
            'asociado' => Stock::TIPO_GENERAL,
            Stock::TIPO_GENERAL => Stock::TIPO_GENERAL,
            'unico' => Stock::TIPO_PROPIO,
            Stock::TIPO_PROPIO => Stock::TIPO_PROPIO,
        ];
        $tipoStock = $tiposRelacion[$tipo] ?? '';

        if ($tipoStock !== '') {
            $filtrados = array_values(array_filter(
                $stocks,
                static fn (Stock $stock): bool => $stock->tipoStock() === $tipoStock
            ));
        }

        if ($tipo === 'alertas') {
            /** @var AlertasStockBajo $alertasStockBajo */
            $alertasStockBajo = $container->get(AlertasStockBajo::class);
            $idsConAlerta = array_map(
                static fn (array $alerta): int => (int) ($alerta['id_stock'] ?? 0),
                $alertasStockBajo->ejecutar($idUsuario, true, 'bajo')
            );
            $filtrados = array_values(array_filter(
                $stocks,
                static fn (Stock $stock): bool => in_array((int) $stock->id(), $idsConAlerta, true)
            ));
        }

        return $filtrados;
    }

    /**
     * @param  array<int, Stock>  $stocks
     * @return array<int, array<string, mixed>>
     */
    private function stocksJson(
        Container $container,
        array $stocks
    ): array {
        /** @var ContarProductosAsociadosStock $contarProductos */
        $contarProductos = $container->get(ContarProductosAsociadosStock::class);
        $datos = [];

        foreach ($stocks as $stock) {
            if ($stock instanceof Stock) {
                $cantidadProductos = $contarProductos->ejecutar((int) $stock->id());
                $fila = $this->stockJson($container, $stock);
                $fila['productos_asociados'] = $cantidadProductos;
                $fila['puede_eliminar'] = $cantidadProductos === 0;
                $datos[] = $fila;
            }
        }

        return $datos;
    }

    /**
     * @param  Stock[]  $stocks
     * @return array<int, bool>
     */
    private function permisosEliminarStock(Container $container, array $stocks): array
    {
        /** @var ContarProductosAsociadosStock $contarProductos */
        $contarProductos = $container->get(ContarProductosAsociadosStock::class);
        $permisos = [];

        foreach ($stocks as $stock) {
            $permisos[(int) $stock->id()] = $contarProductos->ejecutar((int) $stock->id()) === 0;
        }

        return $permisos;
    }

    /**
     * @return array<string, mixed>
     */
    private function stockJson(Container $container, Stock $stock): array
    {
        $costoPrincipal = $this->costoPrincipalStock($container, $stock);
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $datos = [
            'id' => $stock->id(),
            'nombre' => $stock->nombre(),
            'cantidad' => $stock->cantidad(),
            'minimo' => $stock->stockMinimo(),
            'maximo' => $stock->stockMaximo(),
            'precio_costo' => $stock->precioCosto(),
            'costo_principal' => (float) $costoPrincipal,
            'costo_formateado' => $formateadorMoneda->formatearPrincipal($costoPrincipal),
            'moneda_costo' => $stock->monedaCosto(),
            'costo_origen' => $stock->costoOrigen(),
            'activo' => $stock->activo(),
            'unidad' => $stock->unidad(),
            'tipo_stock' => $stock->tipoStock(),
        ];

        return $datos;
    }

    /**
     * @param  array<int, Stock>  $stocks
     * @return array<int, string>
     */
    private function costosStock(Container $container, array $stocks): array
    {
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $costos = [];

        foreach ($stocks as $stock) {
            if ($stock instanceof Stock) {
                $costos[(int) $stock->id()] = $formateadorMoneda->formatearPrincipal(
                    $this->costoPrincipalStock($container, $stock)
                );
            }
        }

        return $costos;
    }

    private function costoPrincipalStock(Container $container, Stock $stock): string
    {
        $costoOrigen = $stock->costoOrigen() > 0 ? $stock->costoOrigen() : $stock->precioCosto();
        $costoPrincipal = $this->convertirCostoPrincipal(
            $container,
            (string) $costoOrigen,
            $stock->monedaCosto()
        );

        return $costoPrincipal;
    }

    /**
     * @return array{sort: string, direction: string}
     */
    private function ordenamiento(Request $request, bool $stockGeneralHabilitado): array
    {
        $columnas = ['id', 'nombre', 'unidad', 'costo', 'cantidad', 'minimo', 'activo'];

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

    private function tipoFiltro(Request $request, bool $stockGeneralHabilitado): string
    {
        $tipoSolicitado = (string) $request->query('tipo', '');
        $tipo = $stockGeneralHabilitado || $tipoSolicitado === 'alertas'
            ? $tipoSolicitado
            : '';

        return $tipo;
    }

    private function stockGeneralHabilitado(Container $container): bool
    {
        /** @var ConsultarStockGeneralHabilitado $consultarStockGeneralHabilitado */
        $consultarStockGeneralHabilitado = $container->get(ConsultarStockGeneralHabilitado::class);
        $habilitado = $consultarStockGeneralHabilitado->ejecutar();

        return $habilitado;
    }

    /**
     * @param  array<int, Stock>  $stocks
     * @return array<int, Stock>
     */
    private function ordenarStock(
        Container $container,
        array $stocks,
        string $sort,
        string $direction
    ): array
    {
        $columnas = [
            'id' => static fn (Stock $stock): int => (int) $stock->id(),
            'nombre' => static fn (Stock $stock): string => $stock->nombre(),
            'unidad' => static fn (Stock $stock): string => $stock->unidad(),
            'tipo' => static fn (Stock $stock): string => $stock->tipoStock(),
            'costo' => fn (Stock $stock): float => (float) $this->costoPrincipalStock($container, $stock),
            'cantidad' => static fn (Stock $stock): float => $stock->cantidad(),
            'minimo' => static fn (Stock $stock): float => $stock->stockMinimo(),
            'activo' => static fn (Stock $stock): int => $stock->activo() ? 1 : 0,
        ];
        $ordenados = OrdenamientoListado::ordenar($stocks, $columnas, $sort, $direction);

        return $ordenados;
    }

    /**
     * @param  array<int, array<string, mixed>>  $filas
     * @return array<int, array<string, mixed>>
     */
    private function filasStockJson(array $filas): array
    {
        $datos = [];

        foreach ($filas as $fila) {
            $datos[] = [
                'id' => (int) ($fila['id'] ?? 0),
                'nombre' => (string) ($fila['nombre'] ?? ''),
                'cantidad' => (float) ($fila['cantidad'] ?? 0),
                'minimo' => (float) ($fila['stock_minimo'] ?? 0),
                'activo' => true,
                'unidad' => (string) ($fila['unidad'] ?? ''),
                'tipo_stock' => (string) ($fila['tipo_stock'] ?? ''),
                'cantidad_sugerida' => (float) ($fila['cantidad_sugerida'] ?? 0),
            ];
        }

        return $datos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $filas
     * @return array<int, array<string, mixed>>
     */
    private function filasAlertaJson(array $filas): array
    {
        $datos = [];

        foreach ($filas as $fila) {
            $datos[] = [
                'id_producto' => (int) ($fila['id_producto'] ?? 0),
                'producto' => (string) ($fila['producto'] ?? ''),
                'id_stock' => (int) ($fila['id_stock'] ?? 0),
                'nombre' => (string) ($fila['stock_nombre'] ?? ''),
                'cantidad' => (float) ($fila['cantidad'] ?? 0),
                'minimo' => (float) ($fila['stock_minimo'] ?? 0),
                'pendiente' => (bool) ((int) ($fila['pendiente'] ?? 0) === 1),
                'unidad' => (string) ($fila['unidad'] ?? ''),
                'fecha' => (string) ($fila['ultimo_movimiento'] ?? ''),
                'fecha_lectura' => (string) ($fila['fecha_lectura'] ?? ''),
            ];
        }

        return $datos;
    }

    /**
     * @return array<string, int>
     */
    private function resumenAlertas(Container $container, int $idUsuario): array
    {
        /** @var ResumenAlertasStockBajo $resumenAlertasStockBajo */
        $resumenAlertasStockBajo = $container->get(ResumenAlertasStockBajo::class);
        /** @var ObtenerStockActivo $obtenerStockActivo */
        $obtenerStockActivo = $container->get(ObtenerStockActivo::class);
        $resumen = $resumenAlertasStockBajo->ejecutar($idUsuario);

        return [
            'total' => (int) ($resumen['total'] ?? 0),
            'pendientes' => (int) ($resumen['pendientes'] ?? 0),
            'leidas' => (int) ($resumen['leidas'] ?? 0),
            'activos' => count($obtenerStockActivo->ejecutar()),
        ];
    }

    private function inicializarAlertas(Container $container): void
    {
        /** @var InicializarAlertasStock $inicializarAlertasStock */
        $inicializarAlertasStock = $container->get(InicializarAlertasStock::class);
        $inicializarAlertasStock->ejecutar();
    }

    private function idUsuario(Request $request): int
    {
        $usuario = $request->session()->get('usuario_logueado', []);

        if (! is_array($usuario) || $usuario === []) {
            $usuario = isset($_SESSION['usuario_logueado']) && is_array($_SESSION['usuario_logueado'])
                ? $_SESSION['usuario_logueado']
                : [];
        }

        $idUsuario = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;

        return max(0, $idUsuario);
    }

    /** @return array<int, array<string, bool|int|string|null>> */
    private function monedasStock(Container $container): array
    {
        /** @var ListarMonedasActivas $listarMonedasActivas */
        $listarMonedasActivas = $container->get(ListarMonedasActivas::class);
        $monedas = [];

        foreach ($listarMonedasActivas->ejecutar() as $moneda) {
            if ($moneda instanceof Moneda) {
                $monedas[] = [
                    'id' => $moneda->id(),
                    'codigo' => $moneda->codigo(),
                    'nombre' => $moneda->nombre(),
                    'simbolo' => $moneda->simbolo(),
                    'valor_conversion' => $moneda->valorConversion(),
                    'es_base' => $moneda->esBase(),
                ];
            }
        }

        return $monedas;
    }

    private function monedaStockValida(Container $container, string $moneda): bool
    {
        $codigos = array_column($this->monedasStock($container), 'codigo');
        $valida = in_array($moneda, $codigos, true);

        return $valida;
    }

    private function monedaPrincipal(Container $container): Moneda
    {
        /** @var ConversorMonedas $conversorMonedas */
        $conversorMonedas = $container->get(ConversorMonedas::class);
        $principal = $conversorMonedas->principal();

        return $principal;
    }

    /** @return array{codigo: string, nombre: string, simbolo: string, decimales: int, separador_decimal: string, separador_miles: string, posicion_simbolo: string} */
    private function monedaPrincipalDatos(Container $container): array
    {
        $principal = $this->monedaPrincipal($container);
        $datos = [
            'codigo' => $principal->codigo(),
            'nombre' => $principal->nombre(),
            'simbolo' => $principal->simbolo(),
            'decimales' => $principal->decimales(),
            'separador_decimal' => $principal->separadorDecimal(),
            'separador_miles' => $principal->separadorMiles(),
            'posicion_simbolo' => $principal->posicionSimbolo(),
        ];

        return $datos;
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
     * @param  array<int, Stock>  $stocks
     * @return LengthAwarePaginator<int, Stock>
     */
    private function paginar(array $stocks, Request $request, array $query): LengthAwarePaginator
    {
        $pagina = max(1, (int) $request->query('page', 1));
        $porPagina = 10;
        $items = array_slice($stocks, ($pagina - 1) * $porPagina, $porPagina);
        $paginador = new LengthAwarePaginator(
            $items,
            count($stocks),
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
