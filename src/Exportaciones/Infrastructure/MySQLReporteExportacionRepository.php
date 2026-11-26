<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Infrastructure;

use PDO;
use Ventas\Exportaciones\Domain\Repositorios\ReporteExportacionRepository;

final class MySQLReporteExportacionRepository implements ReporteExportacionRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function obtener(string $reporte, array $filtros): array
    {
        $filas = match ($reporte) {
            'catalogo-comercial' => $this->catalogoComercial(),
            'lista-precios' => $this->listaPrecios((string) $filtros['tipo_lista_precio']),
            'productos-completos',
            'productos-sin-stock',
            'productos-con-stock',
            'productos-inactivos',
            'productos-sin-precio' => $this->productos($reporte),
            'inventario-completo' => $this->inventarioCompleto(),
            'stock-valorizado' => $this->stockValorizado(),
            'stock-bajo-minimo' => $this->stockBajoMinimo(),
            'movimientos-stock' => $this->movimientosStock($filtros),
            'hoja-pedidos' => $this->hojaPedidos(),
            'clientes',
            'clientes-sin-compras',
            'todos-clientes' => $this->clientes($reporte),
            'clientes-con-deuda' => $this->clientesConDeuda(),
            'cuentas-vencidas' => $this->cuentasVencidas(),
            'proximos-vencimientos' => $this->proximosVencimientos(),
            'saldos-pendientes' => $this->saldosPendientes(),
            'saldos-a-favor' => $this->saldosAFavor(),
            'cobros-realizados' => $this->cobrosRealizados($filtros),
            'ventas-periodo' => $this->ventasPeriodo($filtros),
            'ventas-cliente' => $this->ventasCliente($filtros),
            'ventas-producto' => $this->ventasProducto($filtros),
            'ventas-anuladas' => $this->ventasAnuladas(),
            'ventas-forma-pago' => $this->ventasFormaPago($filtros),
            'productos-mas-vendidos' => $this->productosMasVendidos($filtros),
            default => [],
        };

        return $filas;
    }

    public function productosBalanza(): array
    {
        $sql = "SELECT '' AS categoria,
                       p.cod_barras AS codigo,
                       p.nombre AS producto,
                       p.precio_final AS precio,
                       p.activo,
                       COALESCE(NULLIF(s.unidad, ''), 'unidad') AS unidad
                FROM productos p
                LEFT JOIN stock s ON s.id = p.id_stock
                WHERE p.activo = 1
                ORDER BY p.nombre ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function catalogoComercial(): array
    {
        $sql = "SELECT COALESCE(NULLIF(p.cod_barras, ''), '') AS codigo,
                       p.nombre AS producto,
                       COALESCE(NULLIF(s.unidad, ''), '') AS unidad,
                       p.precio_final AS precio
                FROM productos p
                LEFT JOIN stock s ON s.id = p.id_stock
                WHERE p.activo = 1
                ORDER BY p.nombre ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function listaPrecios(string $tipoListaPrecio): array
    {
        $condiciones = [
            'publica' => " AND LOWER(lp.nombre) LIKE '%public%'",
            'mayorista' => " AND LOWER(lp.nombre) LIKE '%mayor%'",
            'todas' => '',
        ];
        $condicion = $condiciones[$tipoListaPrecio] ?? $condiciones['todas'];
        $sql = "SELECT lp.nombre AS lista,
                       COALESCE(NULLIF(p.cod_barras, ''), '—') AS codigo,
                       p.nombre AS producto,
                       COALESCE(NULLIF(s.unidad, ''), 'u') AS unidad,
                       COALESCE(pp.precio, p.precio_final, 0) AS precio
                FROM productos p
                INNER JOIN stock s ON s.id = p.id_stock
                INNER JOIN listas_precios lp ON lp.activo = 1
                LEFT JOIN producto_precios pp
                    ON pp.id_producto = p.id
                   AND pp.id_lista = lp.id
                WHERE p.activo = 1
                  AND LOWER(lp.nombre) NOT LIKE '%costo%'
                  AND LOWER(lp.nombre) NOT LIKE '%coste%'{$condicion}
                ORDER BY lp.nombre ASC, p.nombre ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function productos(string $reporte): array
    {
        $condiciones = [
            'productos-completos' => '1 = 1',
            'productos-sin-stock' => 'COALESCE(s.cantidad, 0) <= 0',
            'productos-con-stock' => 'COALESCE(s.cantidad, 0) > 0',
            'productos-inactivos' => 'p.activo = 0',
            'productos-sin-precio' => 'COALESCE(p.precio_final, 0) <= 0',
        ];
        $condicion = $condiciones[$reporte] ?? '1 = 0';
        $sql = "SELECT COALESCE(NULLIF(p.cod_barras, ''), '—') AS codigo,
                       p.nombre AS producto,
                       '—' AS rubro,
                       '—' AS marca,
                       COALESCE(NULLIF(s.unidad, ''), 'u') AS unidad,
                       COALESCE(s.cantidad, 0) AS stock_actual,
                       COALESCE(p.precio_final, 0) AS precio,
                       CASE WHEN p.activo = 1 THEN 'Activo' ELSE 'Inactivo' END AS estado
                FROM productos p
                LEFT JOIN stock s ON s.id = p.id_stock
                WHERE {$condicion}
                ORDER BY p.nombre ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function inventarioCompleto(): array
    {
        $sql = "SELECT s.nombre AS stock,
                       s.unidad,
                       s.cantidad,
                       s.stock_minimo AS minimo,
                       s.stock_maximo AS maximo,
                       CASE WHEN s.activo = 1 THEN 'Activo' ELSE 'Inactivo' END AS estado
                FROM stock s
                ORDER BY s.nombre ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function stockValorizado(): array
    {
        $sql = "SELECT '' AS moneda,
                       SUM(GREATEST(s.cantidad, 0) * s.precio_costo) AS valor_total
                FROM stock s
                WHERE s.activo = 1";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function stockBajoMinimo(): array
    {
        $sql = 'SELECT s.nombre AS stock,
                       s.unidad,
                       s.cantidad AS actual,
                       s.stock_minimo AS minimo,
                       GREATEST(s.stock_minimo - s.cantidad, 0) AS faltante
                FROM stock s
                WHERE s.activo = 1
                  AND s.stock_minimo > 0
                  AND s.cantidad < s.stock_minimo
                ORDER BY faltante DESC, s.nombre ASC';
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function movimientosStock(array $filtros): array
    {
        $sql = 'SELECT sm.creado_en AS fecha,
                       s.nombre AS stock,
                       sm.stock_anterior AS anterior,
                       sm.ajuste,
                       sm.stock_final AS final,
                       COALESCE(NULLIF(sm.motivo, \'\'), \'—\') AS motivo
                FROM stock_movimientos sm
                INNER JOIN stock s ON s.id = sm.id_stock
                WHERE DATE(sm.creado_en) BETWEEN :desde AND :hasta
                ORDER BY sm.creado_en DESC';
        $filas = $this->consultar($sql, $this->parametrosFechas($filtros));

        return $filas;
    }

    private function hojaPedidos(): array
    {
        $sql = 'SELECT s.nombre AS producto,
                       s.unidad,
                       s.cantidad AS actual,
                       s.stock_minimo AS minimo,
                       s.stock_maximo AS maximo,
                       GREATEST(s.stock_maximo - s.cantidad, 0) AS sugerido
                FROM stock s
                WHERE s.activo = 1
                  AND s.stock_maximo > s.cantidad
                ORDER BY sugerido DESC, s.nombre ASC';
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function clientes(string $reporte): array
    {
        $condiciones = [
            'clientes' => 'c.activo = 1',
            'clientes-sin-compras' => 'NOT EXISTS (SELECT 1 FROM ventas v WHERE v.id_cliente = c.id)',
            'todos-clientes' => '1 = 1',
        ];
        $condicion = $condiciones[$reporte] ?? '1 = 0';
        $sql = "SELECT TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       CONCAT(c.tipo_documento, ' ', COALESCE(NULLIF(c.numero_documento, ''), '—')) AS documento,
                       COALESCE(NULLIF(c.telefono, ''), '—') AS telefono,
                       COALESCE(NULLIF(c.email, ''), '—') AS email,
                       TRIM(CONCAT_WS(', ',
                           NULLIF(c.direccion, ''),
                           NULLIF(c.ciudad, ''),
                           NULLIF(c.provincia, '')
                       )) AS direccion,
                       CASE WHEN c.activo = 1 THEN 'Activo' ELSE 'Inactivo' END AS estado
                FROM clientes c
                WHERE c.es_sistema = 0
                  AND {$condicion}
                ORDER BY c.nombre ASC, c.apellido ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function clientesConDeuda(): array
    {
        $contexto = $this->seleccionContexto('cc');
        $grupoContexto = $this->grupoContexto('cc');
        $sql = "SELECT TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       CONCAT(c.tipo_documento, ' ', COALESCE(NULLIF(c.numero_documento, ''), '—')) AS documento,
                       COALESCE(NULLIF(c.telefono, ''), '—') AS telefono,
                       SUM(cc.saldo) AS saldo,
                       {$contexto}
                FROM clientes c
                INNER JOIN cuentas_corrientes cc ON cc.id_cliente = c.id
                WHERE c.es_sistema = 0
                  AND cc.saldo > 0.00001
                GROUP BY c.id, c.nombre, c.apellido, c.tipo_documento, c.numero_documento, c.telefono,
                         {$grupoContexto}
                ORDER BY saldo DESC, cliente ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function cuentasVencidas(): array
    {
        $sql = $this->sqlCuotas(
            'q.vencimiento < CURDATE()
             AND GREATEST(q.monto - q.pagado, 0) > 0.00001'
        );
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function proximosVencimientos(): array
    {
        $sql = $this->sqlCuotas(
            'q.vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
             AND GREATEST(q.monto - q.pagado, 0) > 0.00001'
        );
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function saldosPendientes(): array
    {
        $contexto = $this->seleccionContexto('cc');
        $sql = "SELECT TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       cc.concepto,
                       CASE WHEN cc.id_venta IS NULL THEN '—' ELSE CONCAT('#', cc.id_venta) END AS comprobante,
                       cc.fecha_inicio AS fecha,
                       cc.saldo,
                       {$contexto}
                FROM cuentas_corrientes cc
                INNER JOIN clientes c ON c.id = cc.id_cliente
                WHERE cc.saldo > 0.00001
                ORDER BY cc.fecha_inicio ASC, cliente ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function cobrosRealizados(array $filtros): array
    {
        $contexto = $this->seleccionContexto('r');
        $sql = "SELECT r.fecha,
                       CONCAT('R-', LPAD(r.id, 8, '0')) AS recibo,
                       TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       r.forma_pago,
                       r.monto AS importe,
                       COALESCE(NULLIF(r.observacion, ''), '—') AS observacion,
                       {$contexto}
                FROM cuentas_corrientes_recibos r
                LEFT JOIN clientes c ON c.id = r.id_cliente
                WHERE DATE(r.fecha) BETWEEN :desde AND :hasta
                ORDER BY r.fecha DESC";
        $filas = $this->consultar($sql, $this->parametrosFechas($filtros));

        return $filas;
    }

    private function saldosAFavor(): array
    {
        $contexto = $this->seleccionContexto('r');
        $grupoContexto = $this->grupoContexto('r');
        $sql = "SELECT TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       SUM(CASE
                           WHEN r.tipo = 'PAGO_CUENTA' THEN r.saldo_favor_generado
                           WHEN r.tipo = 'APLICACION' THEN -r.monto
                           ELSE 0
                       END) AS saldo,
                       {$contexto}
                FROM cuentas_corrientes_recibos r
                INNER JOIN clientes c ON c.id = r.id_cliente
                GROUP BY c.id, c.nombre, c.apellido, {$grupoContexto}
                HAVING saldo > 0.00001
                ORDER BY saldo DESC, cliente ASC";
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function ventasPeriodo(array $filtros): array
    {
        $sql = $this->sqlVentas(
            "DATE(v.fecha) BETWEEN :desde AND :hasta
             AND (:cliente = '' OR CONCAT_WS(' ', c.nombre, c.apellido) LIKE :cliente_busqueda)"
        );
        $parametros = $this->parametrosFechas($filtros);
        $parametros['cliente'] = (string) $filtros['cliente'];
        $parametros['cliente_busqueda'] = '%'.(string) $filtros['cliente'].'%';
        $filas = $this->consultar($sql, $parametros);

        return $filas;
    }

    private function ventasCliente(array $filtros): array
    {
        $contexto = $this->seleccionContexto('v');
        $grupoContexto = $this->grupoContexto('v');
        $sql = "SELECT TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       COUNT(v.id) AS ventas,
                       SUM(v.total) AS total,
                       {$contexto}
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.id_cliente
                WHERE DATE(v.fecha) BETWEEN :desde AND :hasta
                  AND (:cliente = '' OR CONCAT_WS(' ', c.nombre, c.apellido) LIKE :cliente_busqueda)
                GROUP BY c.id, c.nombre, c.apellido, {$grupoContexto}
                ORDER BY total DESC, cliente ASC";
        $parametros = $this->parametrosFechas($filtros);
        $parametros['cliente'] = (string) $filtros['cliente'];
        $parametros['cliente_busqueda'] = '%'.(string) $filtros['cliente'].'%';
        $filas = $this->consultar($sql, $parametros);

        return $filas;
    }

    private function ventasProducto(array $filtros): array
    {
        $contexto = $this->seleccionContexto('v');
        $grupoContexto = $this->grupoContexto('v');
        $sql = "SELECT COALESCE(NULLIF(p.cod_barras, ''), '—') AS codigo,
                       p.nombre AS producto,
                       SUM(dv.cantidad) AS cantidad,
                       SUM(dv.subtotal) AS total,
                       {$contexto}
                FROM detalle_venta dv
                INNER JOIN ventas v ON v.id = dv.id_venta
                INNER JOIN productos p ON p.id = dv.id_producto
                WHERE DATE(v.fecha) BETWEEN :desde AND :hasta
                  AND (:producto = '' OR CONCAT_WS(' ', p.cod_barras, p.nombre) LIKE :producto_busqueda)
                GROUP BY p.id, p.cod_barras, p.nombre, {$grupoContexto}
                ORDER BY total DESC, producto ASC";
        $parametros = $this->parametrosFechas($filtros);
        $parametros['producto'] = (string) $filtros['producto'];
        $parametros['producto_busqueda'] = '%'.(string) $filtros['producto'].'%';
        $filas = $this->consultar($sql, $parametros);

        return $filas;
    }

    private function ventasAnuladas(): array
    {
        $sql = $this->sqlVentas('1 = 0');
        $filas = $this->consultar($sql);

        return $filas;
    }

    private function ventasFormaPago(array $filtros): array
    {
        $contexto = $this->seleccionContexto('v');
        $grupoContexto = $this->grupoContexto('v');
        $sql = "SELECT COALESCE(fp.nombre,
                               CASE WHEN v.plan_pago = 'CUENTA_CORRIENTE' THEN 'Cuenta Corriente' ELSE 'Sin especificar' END
                       ) AS forma_pago,
                       COUNT(v.id) AS ventas,
                       SUM(v.total) AS total,
                       {$contexto}
                FROM ventas v
                LEFT JOIN formas_pago fp ON fp.id = v.id_forma_pago
                WHERE DATE(v.fecha) BETWEEN :desde AND :hasta
                GROUP BY forma_pago, {$grupoContexto}
                ORDER BY total DESC, forma_pago ASC";
        $filas = $this->consultar($sql, $this->parametrosFechas($filtros));

        return $filas;
    }

    private function productosMasVendidos(array $filtros): array
    {
        $sql = "SELECT COALESCE(NULLIF(p.cod_barras, ''), '—') AS codigo,
                       p.nombre AS producto,
                       SUM(dv.cantidad) AS cantidad
                FROM detalle_venta dv
                INNER JOIN ventas v ON v.id = dv.id_venta
                INNER JOIN productos p ON p.id = dv.id_producto
                WHERE DATE(v.fecha) BETWEEN :desde AND :hasta
                  AND (:producto = '' OR CONCAT_WS(' ', p.cod_barras, p.nombre) LIKE :producto_busqueda)
                GROUP BY p.id, p.cod_barras, p.nombre
                ORDER BY cantidad DESC, producto ASC
                LIMIT 100";
        $parametros = $this->parametrosFechas($filtros);
        $parametros['producto'] = (string) $filtros['producto'];
        $parametros['producto_busqueda'] = '%'.(string) $filtros['producto'].'%';
        $filas = $this->consultar($sql, $parametros);
        $posicion = 1;

        foreach ($filas as &$fila) {
            $fila['posicion'] = $posicion;
            $posicion++;
        }
        unset($fila);

        return $filas;
    }

    private function sqlCuotas(string $condicion): string
    {
        $contexto = $this->seleccionContexto('cc');
        $sql = "SELECT TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       cc.concepto,
                       CASE WHEN cc.id_venta IS NULL THEN '—' ELSE CONCAT('#', cc.id_venta) END AS comprobante,
                       q.vencimiento,
                       GREATEST(q.monto - q.pagado, 0) AS importe,
                       {$contexto}
                FROM cuentas_corrientes_cuotas q
                INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
                INNER JOIN clientes c ON c.id = cc.id_cliente
                WHERE {$condicion}
                ORDER BY q.vencimiento ASC, cliente ASC";

        return $sql;
    }

    private function sqlVentas(string $condicion): string
    {
        $contexto = $this->seleccionContexto('v');
        $sql = "SELECT v.fecha,
                       CONCAT('#', v.id) AS comprobante,
                       TRIM(CONCAT_WS(' ', c.nombre, NULLIF(c.apellido, ''))) AS cliente,
                       CASE WHEN v.plan_pago = 'CUENTA_CORRIENTE' THEN 'Cuenta Corriente' ELSE 'Contado' END AS plan,
                       COALESCE(fp.nombre, 'Sin especificar') AS forma_pago,
                       v.total,
                       {$contexto}
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.id_cliente
                LEFT JOIN formas_pago fp ON fp.id = v.id_forma_pago
                WHERE {$condicion}
                ORDER BY v.fecha DESC";

        return $sql;
    }

    private function seleccionContexto(string $alias): string
    {
        $columnas = $this->columnasContexto();
        $seleccion = implode(', ', array_map(
            static fn (string $columna): string => $alias.'.'.$columna.' AS '.$columna,
            $columnas
        ));

        return $seleccion;
    }

    private function grupoContexto(string $alias): string
    {
        $columnas = $this->columnasContexto();
        $grupo = implode(', ', array_map(
            static fn (string $columna): string => $alias.'.'.$columna,
            $columnas
        ));

        return $grupo;
    }

    /** @return string[] */
    private function columnasContexto(): array
    {
        $columnas = [
            'moneda_id',
            'moneda_codigo',
            'moneda_nombre',
            'moneda_simbolo',
            'moneda_decimales',
            'moneda_separador_decimal',
            'moneda_separador_miles',
            'moneda_posicion_simbolo',
        ];

        return $columnas;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, string>
     */
    private function parametrosFechas(array $filtros): array
    {
        $parametros = [
            'desde' => (string) $filtros['desde'],
            'hasta' => (string) $filtros['hasta'],
        ];

        return $parametros;
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @return array<int, array<string, mixed>>
     */
    private function consultar(string $sql, array $parametros = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parametros);
        $filas = $statement->fetchAll(PDO::FETCH_ASSOC);

        return is_array($filas) ? $filas : [];
    }
}
