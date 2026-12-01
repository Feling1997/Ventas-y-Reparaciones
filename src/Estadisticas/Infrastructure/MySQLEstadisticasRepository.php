<?php

declare(strict_types=1);

namespace Ventas\Estadisticas\Infrastructure;

use PDO;
use Ventas\Estadisticas\Domain\Repositorios\EstadisticasRepository;
use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;

final class MySQLEstadisticasRepository implements EstadisticasRepository
{
    private const CAMPOS_MONEDA = 'v.moneda_id, v.moneda_codigo, v.moneda_nombre, v.moneda_simbolo,
        v.moneda_decimales, v.moneda_separador_decimal, v.moneda_separador_miles, v.moneda_posicion_simbolo';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function resumenVentas(PeriodoEstadisticas $periodo): array
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(DISTINCT v.id) AS ventas,
                    COUNT(DISTINCT v.id_cliente) AS clientes,
                    COALESCE(SUM(d.cantidad), 0) AS unidades
             FROM ventas v
             LEFT JOIN detalle_venta d ON d.id_venta = v.id
             WHERE v.fecha BETWEEN :desde AND :hasta'
        );
        $statement->execute($this->parametrosPeriodo($periodo));
        $fila = $statement->fetch();

        return is_array($fila) ? $fila : ['ventas' => 0, 'clientes' => 0, 'unidades' => '0'];
    }

    public function importesVentas(PeriodoEstadisticas $periodo): array
    {
        $statement = $this->pdo->prepare(
            'SELECT '.self::CAMPOS_MONEDA.',
                    COUNT(DISTINCT v.id) AS ventas,
                    COALESCE(SUM(v.total), 0) AS facturacion,
                    COALESCE(SUM(d.ganancia), 0) AS ganancia
             FROM ventas v
             LEFT JOIN (
                 SELECT detalle.id_venta, SUM(detalle.subtotal - (detalle.costo_unit * detalle.cantidad)) AS ganancia
                 FROM detalle_venta detalle
                 INNER JOIN ventas filtradas ON filtradas.id = detalle.id_venta
                 WHERE filtradas.fecha BETWEEN :desde_detalle AND :hasta_detalle
                 GROUP BY detalle.id_venta
             ) d ON d.id_venta = v.id
             WHERE v.fecha BETWEEN :desde AND :hasta
             GROUP BY '.self::CAMPOS_MONEDA.'
             ORDER BY v.moneda_codigo ASC'
        );
        $statement->execute(array_merge($this->parametrosPeriodo($periodo), [
            'desde_detalle' => $periodo->desdeSql(), 'hasta_detalle' => $periodo->hastaSql(),
        ]));
        $filas = $statement->fetchAll();

        return is_array($filas) ? $filas : [];
    }

    public function evolucionVentas(PeriodoEstadisticas $periodo): array
    {
        $expresiones = $this->expresionesAgrupacion($periodo->agrupacion());
        $sql = 'SELECT '.$expresiones['indice'].' AS indice,
                       '.$expresiones['etiqueta'].' AS etiqueta,
                       '.self::CAMPOS_MONEDA.',
                       COUNT(DISTINCT v.id) AS ventas,
                       COALESCE(SUM(v.total), 0) AS facturacion
                FROM ventas v
                WHERE v.fecha BETWEEN :desde AND :hasta
                GROUP BY indice, etiqueta, '.self::CAMPOS_MONEDA.'
                ORDER BY indice ASC, v.moneda_codigo ASC';
        $statement = $this->pdo->prepare($sql);
        $parametros = $this->parametrosPeriodo($periodo);

        if (str_contains($sql, ':inicio')) {
            $parametros['inicio'] = $periodo->desdeSql();
        }

        $statement->execute($parametros);
        $filas = $statement->fetchAll();

        return is_array($filas) ? $filas : [];
    }

    public function ventasPorFormaPago(PeriodoEstadisticas $periodo): array
    {
        $statement = $this->pdo->prepare(
            "SELECT CASE
                        WHEN v.plan_pago = 'CUENTA_CORRIENTE' THEN 'Cuenta corriente'
                        ELSE COALESCE(NULLIF(fp.nombre, ''), 'Sin especificar')
                    END AS forma_pago,
                    ".self::CAMPOS_MONEDA.",
                    COUNT(*) AS ventas,
                    COALESCE(SUM(v.total), 0) AS importe
             FROM ventas v
             LEFT JOIN formas_pago fp ON fp.id = v.id_forma_pago
             WHERE v.fecha BETWEEN :desde AND :hasta
             GROUP BY forma_pago, ".self::CAMPOS_MONEDA."
             ORDER BY ventas DESC, forma_pago ASC"
        );
        $statement->execute($this->parametrosPeriodo($periodo));
        $filas = $statement->fetchAll();

        return is_array($filas) ? $filas : [];
    }

    public function productosMasVendidos(PeriodoEstadisticas $periodo, int $limite): array
    {
        $limite = max(1, min(20, $limite));
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.nombre AS producto, p.cod_barras AS codigo,
                    '.self::CAMPOS_MONEDA.',
                    COALESCE(SUM(CASE WHEN v.id IS NOT NULL THEN d.cantidad ELSE 0 END), 0) AS cantidad,
                    COALESCE(SUM(d.subtotal), 0) AS facturacion
             FROM detalle_venta d
             INNER JOIN ventas v ON v.id = d.id_venta
             INNER JOIN productos p ON p.id = d.id_producto
             WHERE v.fecha BETWEEN :desde AND :hasta
             GROUP BY p.id, p.nombre, p.cod_barras, '.self::CAMPOS_MONEDA.'
             ORDER BY cantidad DESC, p.nombre ASC
             LIMIT '.$limite
        );
        $statement->execute($this->parametrosPeriodo($periodo));
        $filas = $statement->fetchAll();

        return is_array($filas) ? $filas : [];
    }

    public function productosMenorMovimiento(PeriodoEstadisticas $periodo, int $limite): array
    {
        $limite = max(1, min(20, $limite));
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.nombre AS producto, p.cod_barras AS codigo, p.creado_en,
                    COUNT(DISTINCT v.id) AS ventas,
                    COALESCE(SUM(d.cantidad), 0) AS cantidad,
                    CASE WHEN p.creado_en BETWEEN :desde_nuevo AND :hasta_nuevo THEN 1 ELSE 0 END AS es_nuevo
             FROM productos p
             LEFT JOIN detalle_venta d ON d.id_producto = p.id
             LEFT JOIN ventas v ON v.id = d.id_venta AND v.fecha BETWEEN :desde AND :hasta
             WHERE p.activo = 1
             GROUP BY p.id, p.nombre, p.cod_barras, p.creado_en, es_nuevo
             ORDER BY ventas ASC, cantidad ASC, p.nombre ASC
             LIMIT '.$limite
        );
        $parametros = $this->parametrosPeriodo($periodo);
        $parametros['desde_nuevo'] = $periodo->desdeSql();
        $parametros['hasta_nuevo'] = $periodo->hastaSql();
        $statement->execute($parametros);
        $filas = $statement->fetchAll();

        return is_array($filas) ? $filas : [];
    }

    public function clientesMayorActividad(PeriodoEstadisticas $periodo, int $limite): array
    {
        $limite = max(1, min(20, $limite));
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.nombre AS cliente,
                    '.self::CAMPOS_MONEDA.',
                    COUNT(v.id) AS compras,
                    COALESCE(SUM(v.total), 0) AS total,
                    MAX(v.fecha) AS ultima_compra
             FROM ventas v
             INNER JOIN clientes c ON c.id = v.id_cliente
             WHERE v.fecha BETWEEN :desde AND :hasta
             GROUP BY c.id, c.nombre, '.self::CAMPOS_MONEDA.'
             ORDER BY compras DESC, total DESC, c.nombre ASC
             LIMIT '.$limite
        );
        $statement->execute($this->parametrosPeriodo($periodo));
        $filas = $statement->fetchAll();

        return is_array($filas) ? $filas : [];
    }

    public function actividadTemporal(PeriodoEstadisticas $periodo): array
    {
        $statementDias = $this->pdo->prepare(
            "SELECT DAYOFWEEK(v.fecha) AS orden,
                    CASE DAYOFWEEK(v.fecha)
                        WHEN 1 THEN 'Domingo' WHEN 2 THEN 'Lunes' WHEN 3 THEN 'Martes'
                        WHEN 4 THEN 'Miércoles' WHEN 5 THEN 'Jueves' WHEN 6 THEN 'Viernes'
                        ELSE 'Sábado'
                    END AS etiqueta,
                    COUNT(*) AS ventas
             FROM ventas v
             WHERE v.fecha BETWEEN :desde AND :hasta
             GROUP BY orden, etiqueta
             ORDER BY ventas DESC, orden ASC"
        );
        $statementHoras = $this->pdo->prepare(
            "SELECT HOUR(v.fecha) AS hora,
                    CONCAT(LPAD(HOUR(v.fecha), 2, '0'), ':00–', LPAD(HOUR(v.fecha) + 1, 2, '0'), ':00') AS etiqueta,
                    COUNT(*) AS ventas
             FROM ventas v
             WHERE v.fecha BETWEEN :desde AND :hasta
             GROUP BY hora, etiqueta
             ORDER BY ventas DESC, hora ASC"
        );
        $parametros = $this->parametrosPeriodo($periodo);
        $statementDias->execute($parametros);
        $statementHoras->execute($parametros);
        $dias = $statementDias->fetchAll();
        $horas = $statementHoras->fetchAll();

        return [
            'dias' => is_array($dias) ? $dias : [],
            'horas' => is_array($horas) ? $horas : [],
        ];
    }

    public function situacionStock(): array
    {
        $statement = $this->pdo->query(
            "SELECT COUNT(DISTINCT CASE WHEN p.activo = 1 AND s.activo = 1 AND s.cantidad <= 0 THEN p.id END) AS productos_sin_stock,
                    COUNT(DISTINCT CASE WHEN p.activo = 1 AND s.activo = 1 AND s.tipo_stock = 'propio' AND s.cantidad <= s.stock_minimo THEN s.id END) AS bajo_minimo,
                    COUNT(DISTINCT CASE WHEN p.activo = 1 AND s.activo = 1 AND s.cantidad <= s.stock_minimo THEN p.id END) AS con_alerta,
                    COUNT(DISTINCT CASE WHEN s.activo = 1 AND s.tipo_stock = 'general' THEN s.id END) AS asociados,
                    COUNT(DISTINCT CASE WHEN s.activo = 1 AND s.tipo_stock = 'propio' THEN s.id END) AS unicos
             FROM stock s
             LEFT JOIN productos p ON p.id_stock = s.id"
        );
        $fila = $statement->fetch();

        return is_array($fila) ? $fila : [];
    }

    public function stockCritico(int $limite): array
    {
        $limite = max(1, min(50, $limite));
        $statement = $this->pdo->query(
            "SELECT s.id, s.nombre, s.unidad, s.tipo_stock, s.cantidad, s.stock_minimo,
                    (s.cantidad - s.stock_minimo) AS diferencia
             FROM stock s
             WHERE s.activo = 1 AND s.cantidad <= s.stock_minimo
             ORDER BY diferencia ASC, s.nombre ASC
             LIMIT ".$limite
        );
        $filas = $statement->fetchAll();

        return is_array($filas) ? $filas : [];
    }

    public function situacionCuentasCorrientes(): array
    {
        $statementResumen = $this->pdo->query(
            "SELECT COUNT(DISTINCT CASE WHEN cc.saldo > 0 THEN cc.id END) AS cuentas_con_deuda,
                    COUNT(DISTINCT CASE WHEN c.saldo_pendiente > 0 AND c.vencimiento < CURRENT_DATE THEN c.id END) AS cuotas_vencidas,
                    COUNT(DISTINCT CASE WHEN c.saldo_pendiente > 0 AND c.vencimiento BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY) THEN c.id END) AS cuotas_proximas
             FROM cuentas_corrientes cc
             LEFT JOIN cuentas_corrientes_cuotas c ON c.id_cuenta = cc.id"
        );
        $statementTotales = $this->pdo->query(
            'SELECT cc.moneda_id, cc.moneda_codigo, cc.moneda_nombre, cc.moneda_simbolo,
                    cc.moneda_decimales, cc.moneda_separador_decimal, cc.moneda_separador_miles,
                    cc.moneda_posicion_simbolo, COALESCE(SUM(cc.saldo), 0) AS saldo
             FROM cuentas_corrientes cc
             WHERE cc.saldo > 0
             GROUP BY cc.moneda_id, cc.moneda_codigo, cc.moneda_nombre, cc.moneda_simbolo,
                      cc.moneda_decimales, cc.moneda_separador_decimal, cc.moneda_separador_miles,
                      cc.moneda_posicion_simbolo
             ORDER BY cc.moneda_codigo ASC'
        );
        $resumen = $statementResumen->fetch();
        $totales = $statementTotales->fetchAll();

        return [
            'resumen' => is_array($resumen) ? $resumen : [],
            'totales' => is_array($totales) ? $totales : [],
        ];
    }

    private function parametrosPeriodo(PeriodoEstadisticas $periodo): array
    {
        return ['desde' => $periodo->desdeSql(), 'hasta' => $periodo->hastaSql()];
    }

    private function expresionesAgrupacion(string $agrupacion): array
    {
        $resultado = [
            'indice' => 'DATEDIFF(DATE(v.fecha), DATE(:inicio))',
            'etiqueta' => "DATE_FORMAT(v.fecha, '%d/%m')",
        ];

        if ($agrupacion === 'hora') {
            $resultado = [
                'indice' => 'HOUR(v.fecha)',
                'etiqueta' => "CONCAT(LPAD(HOUR(v.fecha), 2, '0'), ':00')",
            ];
        } elseif ($agrupacion === 'mes') {
            $resultado = [
                'indice' => 'TIMESTAMPDIFF(MONTH, DATE(:inicio), DATE(v.fecha))',
                'etiqueta' => "DATE_FORMAT(v.fecha, '%m/%Y')",
            ];
        }

        return $resultado;
    }
}
