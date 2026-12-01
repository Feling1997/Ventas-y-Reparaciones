<?php

declare(strict_types=1);

namespace Ventas\Stock\UI;

use Ventas\Core\Domain\Servicios\Busqueda;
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
use Ventas\Stock\Application\ListarStock;
use Ventas\Stock\Application\MarcarAlertaLeida;
use Ventas\Stock\Application\ObtenerStockActivo;
use Ventas\Stock\Application\ResumenAlertasStockBajo;
use Ventas\Stock\Application\SumarCantidadStock;
use Ventas\Stock\Domain\Entidades\Stock;

/**
 * Datos y escrituras de la pantalla de Stock (UI-022). Es la lógica que tenía StockController, sin cambios de reglas:
 * listado con búsqueda, tipo, alertas, estado y orden; alta, edición, ajuste de cantidad, eliminación y alertas de stock bajo.
 * La usa el componente Livewire Stock; StockController conserva solo la consulta de alertas del menú del diseño anterior.
 */
final class StockPantalla
{
    private const LIMITE_ALERTAS = 30;

    private const BUSQUEDA_SIN_LIMITE = PHP_INT_MAX;

    public function __construct(private readonly Container $container) {}

    /** @return array<int, Stock> */
    public function listar(string $q, string $activo, string $tipo, string $sort, string $direction, int $idUsuario): array
    {
        $container = $this->container;
        $this->inicializarAlertas($container);
        $stocks = $q !== ''
            ? $this->buscarStock($container, $q, self::BUSQUEDA_SIN_LIMITE, $sort, $direction)
            : $this->listarStock($container, $sort, $direction);
        $stocks = $this->filtrarActivo($stocks, $activo);
        $stocks = $this->filtrarTipo($container, $stocks, $this->tipoFiltro($tipo), $idUsuario);
        $stocks = $this->ordenarStock($container, $stocks, $sort, $direction);

        return $stocks;
    }

    /**
     * Costo formateado y si se puede eliminar, para las filas de la página visible.
     *
     * @param  array<int, Stock>  $stocks
     * @return array<int, array{costo: string, puede_eliminar: bool}>
     */
    public function detallesPagina(array $stocks): array
    {
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $this->container->get(FormateadorMoneda::class);
        /** @var ContarProductosAsociadosStock $contarProductos */
        $contarProductos = $this->container->get(ContarProductosAsociadosStock::class);
        $detalles = [];

        foreach ($stocks as $stock) {
            $detalles[(int) $stock->id()] = [
                'costo' => $formateadorMoneda->formatearPrincipal($this->costoPrincipalStock($this->container, $stock)),
                'puede_eliminar' => $contarProductos->ejecutar((int) $stock->id()) === 0,
            ];
        }

        return $detalles;
    }

    /**
     * @return array{sort: string, direction: string}
     */
    public function ordenamiento(string $sort, string $direction): array
    {
        $columnas = ['id', 'nombre', 'unidad', 'costo', 'cantidad', 'minimo', 'activo'];

        if ($this->stockGeneralHabilitado($this->container)) {
            $columnas[] = 'tipo';
        }
        $ordenamiento = OrdenamientoListado::resolver($sort, $direction, $columnas, 'nombre', 'asc');

        return $ordenamiento;
    }

    public function tipoFiltro(string $tipoSolicitado): string
    {
        $tipo = $this->stockGeneralHabilitado($this->container) || $tipoSolicitado === 'alertas' ? $tipoSolicitado : '';

        return $tipo;
    }

    /**
     * Datos de un stock para el formulario, con la cantidad de productos asociados (antes GET /stock/{id}).
     *
     * @return array<string, mixed>|null
     */
    public function datos(int $id): ?array
    {
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $this->container->get(BuscarStockPorId::class);
        $stock = $buscarStockPorId->ejecutar($id);
        $datos = null;

        if ($stock instanceof Stock) {
            /** @var ContarProductosAsociadosStock $contarProductos */
            $contarProductos = $this->container->get(ContarProductosAsociadosStock::class);
            $datos = [
                'id' => (int) $stock->id(),
                'nombre' => $stock->nombre(),
                'unidad' => $stock->unidad(),
                'cantidad' => $stock->cantidad(),
                'minimo' => $stock->stockMinimo(),
                'maximo' => $stock->stockMaximo(),
                'precio_costo' => $stock->precioCosto(),
                'costo_origen' => $stock->costoOrigen(),
                'moneda_costo' => $stock->monedaCosto(),
                'activo' => $stock->activo(),
                'tipo_stock' => $stock->tipoStock(),
                'productos_asociados' => $contarProductos->ejecutar($id),
            ];
        }

        return $datos;
    }

    /**
     * Alta con los mismos mensajes que POST /stock.
     *
     * @param  array<string, mixed>  $entrada
     * @return array{ok: bool, mensaje: string}
     */
    public function crear(array $entrada): array
    {
        $container = $this->container;
        $principal = $this->monedaPrincipal($container);
        $monedaCosto = strtoupper(trim((string) ($entrada['moneda_costo'] ?? $principal->codigo())));
        $monedaValida = $this->monedaStockValida($container, $monedaCosto);
        $costoOrigenTexto = trim(str_replace(',', '.', (string) ($entrada['precio_costo'] ?? '0')));
        $costoValido = preg_match('/^\d+(?:\.\d+)?$/D', $costoOrigenTexto) === 1;
        $costoOrigen = $costoValido ? (float) $costoOrigenTexto : -1.0;
        $precioCosto = $monedaValida && $costoValido
            ? (float) $this->convertirCostoPrincipal($container, $costoOrigenTexto, $monedaCosto)
            : 0.0;
        /** @var CrearStock $crearStock */
        $crearStock = $container->get(CrearStock::class);
        $ok = $monedaValida && $costoValido && $crearStock->ejecutar(
            trim((string) ($entrada['nombre'] ?? '')),
            trim((string) ($entrada['unidad'] ?? 'unidad')),
            (float) ($entrada['cantidad'] ?? 0),
            $precioCosto,
            (int) ($entrada['activo'] ?? 1),
            (float) ($entrada['stock_minimo'] ?? 0),
            (float) ($entrada['stock_maximo'] ?? 0),
            $this->stockGeneralHabilitado($container) ? Stock::TIPO_GENERAL : Stock::TIPO_PROPIO,
            $monedaCosto,
            $costoOrigen
        );
        $mensaje = $ok ? 'Stock guardado.' : ($monedaValida ? 'No se pudo guardar el stock.' : 'Seleccioná una moneda válida.');

        return ['ok' => $ok, 'mensaje' => $mensaje];
    }

    /**
     * Edición con los mismos mensajes que PUT /stock/{id}. La cantidad no se cambia aquí (se usa el ajuste).
     *
     * @param  array<string, mixed>  $entrada
     * @return array{ok: bool, mensaje: string}
     */
    public function actualizar(int $id, array $entrada): array
    {
        $container = $this->container;
        $principal = $this->monedaPrincipal($container);
        $monedaCosto = strtoupper(trim((string) ($entrada['moneda_costo'] ?? $principal->codigo())));
        $monedaValida = $this->monedaStockValida($container, $monedaCosto);
        $costoOrigenTexto = trim(str_replace(',', '.', (string) ($entrada['precio_costo'] ?? '0')));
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
                trim((string) ($entrada['nombre'] ?? '')),
                trim((string) ($entrada['unidad'] ?? 'unidad')),
                $stockActual->cantidad(),
                $precioCosto,
                (int) ($entrada['activo'] ?? 1),
                (float) ($entrada['stock_minimo'] ?? 0),
                (float) ($entrada['stock_maximo'] ?? 0),
                '',
                $monedaCosto,
                $costoOrigen,
                (bool) ($entrada['activar_productos_asociados'] ?? false)
            );
        $mensaje = $ok ? 'Stock actualizado.' : ($monedaValida ? 'No se pudo actualizar el stock.' : 'Seleccioná una moneda válida.');

        return ['ok' => $ok, 'mensaje' => $mensaje];
    }

    /**
     * Cambio de estado con los datos actuales del stock (antes el navegador reenviaba el formulario completo).
     *
     * @return array{ok: bool, mensaje: string}
     */
    public function cambiarActivo(int $id, bool $activo, bool $activarProductosAsociados): array
    {
        $stock = $this->datos($id);
        $resultado = $stock === null
            ? ['ok' => false, 'mensaje' => 'No se pudo actualizar el stock.']
            : $this->actualizar($id, [
                'nombre' => $stock['nombre'],
                'unidad' => $stock['unidad'] ?: 'unidad',
                'precio_costo' => (string) ($stock['costo_origen'] ?: $stock['precio_costo']),
                'stock_minimo' => $stock['minimo'],
                'stock_maximo' => $stock['maximo'],
                'moneda_costo' => $stock['moneda_costo'] ?: $this->codigoMonedaPrincipal(),
                'activo' => $activo ? 1 : 0,
                'activar_productos_asociados' => $activarProductosAsociados,
            ]);

        return $resultado;
    }

    /**
     * Ajuste de cantidad con los mismos mensajes que PATCH /stock/{id}/sumar.
     *
     * @return array{ok: bool, mensaje: string}
     */
    public function sumar(int $id, string $cantidad, string $motivo, int $idUsuario): array
    {
        /** @var BuscarStockPorId $buscarStockPorId */
        $buscarStockPorId = $this->container->get(BuscarStockPorId::class);
        $stock = $buscarStockPorId->ejecutar($id);
        $ajuste = is_numeric($cantidad) ? (float) $cantidad : 0;
        $ajusteValido = is_numeric($cantidad) && $ajuste !== 0.0;
        $stockNegativo = $stock instanceof Stock && ($stock->cantidad() + $ajuste) < 0;
        /** @var SumarCantidadStock $sumarCantidadStock */
        $sumarCantidadStock = $this->container->get(SumarCantidadStock::class);
        $ok = $stock instanceof Stock
            && $ajusteValido
            && ! $stockNegativo
            && $sumarCantidadStock->ejecutar($id, $ajuste, $idUsuario, trim($motivo));
        $mensaje = $stockNegativo
            ? 'El stock no puede quedar negativo.'
            : (! $ajusteValido
                ? 'Ingresá una cantidad de ajuste distinta de cero.'
                : ($ok ? 'Stock actualizado correctamente.' : 'No se pudo actualizar el stock.'));

        return ['ok' => $ok, 'mensaje' => $mensaje];
    }

    /** @return array{ok: bool, mensaje: string} */
    public function eliminar(int $id): array
    {
        /** @var EliminarStock $eliminarStock */
        $eliminarStock = $this->container->get(EliminarStock::class);
        $resultado = $eliminarStock->ejecutar($id);
        $ok = (bool) $resultado['eliminado'];
        $mensaje = 'No se pudo eliminar el stock.';

        if ($resultado['protegido']) {
            $mensaje = 'No se puede eliminar el stock porque posee productos o información histórica relacionada. Solo puede editarse.';
        } elseif ($ok) {
            $mensaje = 'Stock eliminado.';
        }

        return ['ok' => $ok, 'mensaje' => $mensaje];
    }

    /** @return array<string, int> */
    public function resumen(int $idUsuario): array
    {
        $this->inicializarAlertas($this->container);
        $resumen = $this->resumenAlertas($this->container, $idUsuario);

        return $resumen;
    }

    /** @return array<int, array<string, mixed>> */
    public function alertas(int $idUsuario): array
    {
        $this->inicializarAlertas($this->container);
        /** @var AlertasStockBajo $alertasStockBajo */
        $alertasStockBajo = $this->container->get(AlertasStockBajo::class);
        $alertas = array_slice($this->filasAlertaJson($alertasStockBajo->ejecutar($idUsuario, true, 'bajo')), 0, self::LIMITE_ALERTAS);

        return $alertas;
    }

    public function marcarAlertaLeida(int $idProducto, int $idUsuario): bool
    {
        $this->inicializarAlertas($this->container);
        /** @var MarcarAlertaLeida $marcarAlertaLeida */
        $marcarAlertaLeida = $this->container->get(MarcarAlertaLeida::class);
        $ok = $marcarAlertaLeida->ejecutar($idProducto, $idUsuario);

        return $ok;
    }

    public function marcarTodasLeidas(int $idUsuario): int
    {
        $this->inicializarAlertas($this->container);
        /** @var AlertasStockBajo $alertasStockBajo */
        $alertasStockBajo = $this->container->get(AlertasStockBajo::class);
        /** @var MarcarAlertaLeida $marcarAlertaLeida */
        $marcarAlertaLeida = $this->container->get(MarcarAlertaLeida::class);
        $marcadas = 0;

        foreach ($alertasStockBajo->ejecutar($idUsuario, false, 'bajo') as $alerta) {
            $idProducto = (int) ($alerta['id_producto'] ?? 0);

            if ($idProducto > 0 && $marcarAlertaLeida->ejecutar($idProducto, $idUsuario)) {
                $marcadas++;
            }
        }

        return $marcadas;
    }

    public function stockGeneralActivo(): bool
    {
        $activo = $this->stockGeneralHabilitado($this->container);

        return $activo;
    }

    /** @return array<int, array<string, bool|int|string|null>> */
    public function monedas(): array
    {
        $monedas = $this->monedasStock($this->container);

        return $monedas;
    }

    public function codigoMonedaPrincipal(): string
    {
        $codigo = $this->monedaPrincipal($this->container)->codigo();

        return $codigo;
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
                && (Busqueda::coincide($stock->nombre(), $texto) || (string) $stock->id() === $texto);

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
}
