<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Infrastructure;

use Ventas\Core\Domain\Servicios\Busqueda;
use PDO;
use Ventas\CuentasCorrientes\Domain\Repositorios\CuentaCorrienteRepository;
use Ventas\CuentasCorrientes\Domain\Servicios\CalculadoraPagoCuentaCorriente;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class MySQLCuentaCorrienteRepository implements CuentaCorrienteRepository
{
    private CalculadoraImportesVenta $calculadoraImportes;

    private CalculadoraPagoCuentaCorriente $calculadoraPago;

    public function __construct(
        private readonly PDO $pdo,
        ?CalculadoraImportesVenta $calculadoraImportes = null,
        ?CalculadoraPagoCuentaCorriente $calculadoraPago = null
    )
    {
        $this->calculadoraImportes = $calculadoraImportes ?? new CalculadoraImportesVenta;
        $this->calculadoraPago = $calculadoraPago ?? new CalculadoraPagoCuentaCorriente($this->calculadoraImportes);
    }

    public function cuotasPendientesDetalle(string $buscar = '', string $estado = 'todos', string $orden = 'vencimiento', string $direccion = 'ASC'): array
    {
        $cuotas = [];
        $params = [];
        $where = ['cc.saldo > 0', "q.estado <> 'PAGADA'"];
        $buscarLimpio = trim($buscar);
        $estadoSeguro = in_array($estado, ['todos', 'vencidos', 'proximos'], true) ? $estado : 'todos';
        $direccionSegura = strtoupper($direccion) === 'DESC' ? 'DESC' : 'ASC';
        $ordenes = [
            'vencimiento' => 'q.vencimiento',
            'fecha' => 'q.vencimiento',
            'cliente' => 'c.nombre',
            'nombre' => 'c.nombre',
            'concepto' => 'cc.concepto',
            'monto' => 'q.monto',
            'pendiente' => 'pendiente',
            'saldo' => 'pendiente',
            'stock' => 'q.numero',
            'estado' => 'vencida',
            'precio' => 'pendiente',
        ];
        $ordenSeguro = array_key_exists($orden, $ordenes) ? $orden : 'vencimiento';

        if ($buscarLimpio !== '') {
            $where[] = '(CONCAT(\' \', c.nombre) LIKE ?
                OR CONCAT(\' \', cc.concepto) LIKE ?
                OR CONCAT(\' \', CAST(v.id AS CHAR)) LIKE ?
                OR CONCAT(\' \', v.tipo_comprobante) LIKE ?
                OR CONCAT(\' Venta \', COALESCE(v.id, \'\')) LIKE ?
                OR CONCAT(\' Comprobante \', COALESCE(v.id, \'\')) LIKE ?
                OR CONCAT(\' \', COALESCE(v.tipo_comprobante, \'\'), \' \', COALESCE(v.id, \'\')) LIKE ?)';
            $like = Busqueda::patronSql($buscarLimpio);
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($estadoSeguro === 'vencidos') {
            $where[] = 'q.vencimiento < CURDATE()';
        } elseif ($estadoSeguro === 'proximos') {
            $where[] = 'q.vencimiento >= CURDATE()';
        }

        $orderSql = 'vencida DESC, '.$ordenes[$ordenSeguro].' '.$direccionSegura.', c.nombre ASC, q.numero ASC';
        $sql = 'SELECT q.id, q.id_cuenta, q.numero, q.vencimiento, q.monto, q.pagado,
                       GREATEST(0, q.monto - q.pagado) AS pendiente,
                       CASE WHEN q.vencimiento < CURDATE() THEN 1 ELSE 0 END AS vencida,
                       cc.concepto, cc.total, cc.saldo, cc.estado AS cuenta_estado,
                       cc.id_venta, v.tipo_comprobante,
                       cc.moneda_id, cc.moneda_codigo, cc.moneda_nombre, cc.moneda_simbolo,
                       cc.moneda_decimales, cc.moneda_separador_decimal,
                       cc.moneda_separador_miles, cc.moneda_posicion_simbolo,
                       c.nombre AS cliente_nombre,
                       c.tipo_documento AS cliente_tipo_documento,
                       c.numero_documento AS cliente_documento
                FROM cuentas_corrientes_cuotas q
                INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
                INNER JOIN clientes c ON c.id = cc.id_cliente
                LEFT JOIN ventas v ON v.id = cc.id_venta
                WHERE '.implode(' AND ', $where).'
                ORDER BY '.$orderSql;
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $filas = $statement->fetchAll();

        if (is_array($filas)) {
            $cuotas = $filas;
        }

        return $cuotas;
    }

    public function resumenGeneral(): array
    {
        $resumen = ['cuentas' => 0, 'saldos' => [], 'vencidas' => 0, 'proximas' => 0, 'recibos' => 0, 'cobrados' => []];
        $statementCuentas = $this->pdo->query('SELECT moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales, moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo, COUNT(*) AS cuentas, COALESCE(SUM(saldo), 0) AS saldo FROM cuentas_corrientes WHERE saldo > 0 GROUP BY moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales, moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo');
        $filasCuentas = $statementCuentas ? ($statementCuentas->fetchAll() ?: []) : [];
        $statementCuotas = $this->pdo->query("SELECT
                SUM(CASE WHEN q.estado <> 'PAGADA' AND q.vencimiento < CURDATE() THEN 1 ELSE 0 END) AS vencidas,
                SUM(CASE WHEN q.estado <> 'PAGADA' AND q.vencimiento >= CURDATE() THEN 1 ELSE 0 END) AS proximas
                FROM cuentas_corrientes_cuotas q INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta WHERE cc.saldo > 0");
        $filaCuotas = $statementCuotas ? ($statementCuotas->fetch() ?: []) : [];
        $statementRecibos = $this->pdo->query("SELECT moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales, moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo, COUNT(*) AS recibos, COALESCE(SUM(CASE WHEN estado = 'VIGENTE' THEN monto ELSE 0 END), 0) AS cobrado FROM cuentas_corrientes_recibos GROUP BY moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales, moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo");
        $filasRecibos = $statementRecibos ? ($statementRecibos->fetchAll() ?: []) : [];

        foreach ($filasCuentas as $filaCuenta) {
            $resumen['cuentas'] += (int) ($filaCuenta['cuentas'] ?? 0);
            $resumen['saldos'][] = $filaCuenta;
        }
        $resumen['vencidas'] = (int) ($filaCuotas['vencidas'] ?? 0);
        $resumen['proximas'] = (int) ($filaCuotas['proximas'] ?? 0);
        foreach ($filasRecibos as $filaRecibo) {
            $resumen['recibos'] += (int) ($filaRecibo['recibos'] ?? 0);
            $resumen['cobrados'][] = $filaRecibo;
        }

        return $resumen;
    }

    /** @param array<string, string> $filtros */
    public function listarRecibos(array $filtros = [], string $orden = 'fecha', string $direccion = 'DESC'): array
    {
        $recibos = [];
        $parametros = [];
        $condiciones = ['1 = 1'];
        $buscar = trim((string) ($filtros['q'] ?? ''));
        $estado = strtoupper(trim((string) ($filtros['estado'] ?? '')));
        $desde = trim((string) ($filtros['desde'] ?? ''));
        $hasta = trim((string) ($filtros['hasta'] ?? ''));
        $moneda = strtoupper(trim((string) ($filtros['moneda'] ?? '')));
        $ordenes = [
            'numero' => 'r.id',
            'id' => 'r.id',
            'fecha' => 'r.fecha',
            'cliente' => 'c.nombre',
            'venta' => 'cc.id_venta',
            'importe' => 'r.monto',
            'moneda' => 'r.moneda_codigo',
            'forma_pago' => 'r.forma_pago',
            'estado' => 'r.estado',
        ];
        $ordenSeguro = $ordenes[$orden] ?? $ordenes['fecha'];
        $direccionSegura = strtoupper($direccion) === 'ASC' ? 'ASC' : 'DESC';

        if ($buscar !== '') {
            $condiciones[] = '(CAST(r.id AS CHAR) LIKE ? OR CONCAT(\' \', c.nombre) LIKE ?)';
            $parametros[] = $buscar.'%';
            $parametros[] = Busqueda::patronSql($buscar);
        }

        if (in_array($estado, ['VIGENTE', 'ANULADO'], true)) {
            $condiciones[] = 'r.estado = ?';
            $parametros[] = $estado;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $desde) === 1) {
            $condiciones[] = 'DATE(r.fecha) >= ?';
            $parametros[] = $desde;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hasta) === 1) {
            $condiciones[] = 'DATE(r.fecha) <= ?';
            $parametros[] = $hasta;
        }

        if (preg_match('/^[A-Z0-9]{2,10}$/D', $moneda) === 1) {
            $condiciones[] = 'r.moneda_codigo = ?';
            $parametros[] = $moneda;
        }

        $sql = "SELECT r.*, COALESCE(cc.concepto, CASE WHEN r.tipo = 'ANTICIPO' THEN 'Anticipo a favor' WHEN r.tipo = 'APLICACION' THEN r.observacion ELSE 'Movimiento' END) AS concepto,
                       cc.id_venta, c.nombre AS cliente_nombre,
                       COALESCE(fp.nombre, r.forma_pago) AS forma_pago_nombre,
                       COALESCE(ua.usuario, '') AS usuario_anulacion_nombre
                FROM cuentas_corrientes_recibos r
                LEFT JOIN cuentas_corrientes cc ON cc.id = r.id_cuenta
                INNER JOIN clientes c ON c.id = COALESCE(r.id_cliente, cc.id_cliente)
                LEFT JOIN formas_pago fp
                   ON fp.codigo COLLATE utf8mb4_unicode_ci = r.forma_pago COLLATE utf8mb4_unicode_ci
                LEFT JOIN usuarios ua ON ua.id = r.id_usuario_anulacion
                WHERE ".implode(' AND ', $condiciones)."
                ORDER BY {$ordenSeguro} {$direccionSegura}, r.id DESC";
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parametros);
        $filas = $statement->fetchAll();

        if (is_array($filas)) {
            $recibos = $filas;
        }

        return $recibos;
    }

    public function saldosFavorClientes(): array
    {
        $saldos = [];
        $statement = $this->pdo->query("SELECT id_cliente, moneda_codigo, moneda_id, moneda_nombre,
                    moneda_simbolo, moneda_decimales, moneda_separador_decimal,
                    moneda_separador_miles, moneda_posicion_simbolo,
                    COALESCE(SUM(CASE
                    WHEN tipo = 'ANTICIPO' THEN monto
                    WHEN tipo = 'PAGO_CUENTA' THEN saldo_favor_generado
                    WHEN tipo = 'APLICACION' THEN -monto
                    ELSE 0
                END), 0) AS saldo
                FROM cuentas_corrientes_recibos
                WHERE id_cliente IS NOT NULL AND tipo IN ('ANTICIPO', 'PAGO_CUENTA', 'APLICACION')
                  AND estado = 'VIGENTE'
                GROUP BY id_cliente, moneda_codigo, moneda_id, moneda_nombre, moneda_simbolo,
                    moneda_decimales, moneda_separador_decimal, moneda_separador_miles,
                    moneda_posicion_simbolo
                HAVING saldo > 0");
        $filas = $statement ? ($statement->fetchAll() ?: []) : [];

        foreach ($filas as $fila) {
            $idCliente = (int) $fila['id_cliente'];
            $codigo = (string) ($fila['moneda_codigo'] ?? '');
            $saldos[$idCliente][$codigo] = (string) $fila['saldo'];
        }

        return $saldos;
    }

    public function buscarCuenta(int $id): ?array
    {
        $cuenta = null;

        if ($id > 0) {
            $statement = $this->pdo->prepare('SELECT cc.*, c.nombre AS cliente_nombre, c.tipo_documento AS cliente_tipo_documento, c.numero_documento AS cliente_documento FROM cuentas_corrientes cc INNER JOIN clientes c ON c.id = cc.id_cliente WHERE cc.id = ? LIMIT 1');
            $statement->execute([$id]);
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $cuenta = $fila;
            }
        }

        return $cuenta;
    }

    public function cuotasPendientes(int $idCuenta): array
    {
        $cuotas = [];

        if ($idCuenta > 0) {
            $statement = $this->pdo->prepare(
                "SELECT q.*, GREATEST(0, q.monto - q.pagado) AS pendiente,
                        cc.moneda_id, cc.moneda_codigo, cc.moneda_nombre, cc.moneda_simbolo,
                        cc.moneda_decimales, cc.moneda_separador_decimal,
                        cc.moneda_separador_miles, cc.moneda_posicion_simbolo
                 FROM cuentas_corrientes_cuotas q
                 INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
                 WHERE q.id_cuenta = ? AND q.estado <> 'PAGADA'
                 ORDER BY q.vencimiento ASC, q.numero ASC"
            );
            $statement->execute([$idCuenta]);
            $filas = $statement->fetchAll();

            if (is_array($filas)) {
                $cuotas = $filas;
            }
        }

        return $cuotas;
    }

    public function buscarRecibo(int $id): ?array
    {
        $recibo = null;

        if ($id > 0) {
            $statement = $this->pdo->prepare(
                "SELECT r.*,
                        COALESCE(
                            cc.concepto,
                            CASE
                                WHEN r.tipo = 'ANTICIPO' THEN 'Anticipo a favor'
                                WHEN r.tipo = 'APLICACION' THEN r.observacion
                                ELSE 'Movimiento'
                            END
                        ) AS concepto,
                        cc.id_venta,
                        vp.importe AS monto_aplicado,
                        vp.saldo_anterior,
                        vp.saldo_nuevo,
                        c.nombre AS cliente_nombre,
                        c.tipo_documento AS cliente_tipo_documento,
                        c.numero_documento AS cliente_documento,
                        COALESCE(fp.nombre, r.forma_pago) AS forma_pago_nombre,
                        COALESCE(u.usuario, 'Sistema') AS usuario_nombre,
                        COALESCE(ua.usuario, '') AS usuario_anulacion_nombre
                 FROM cuentas_corrientes_recibos r
                 LEFT JOIN cuentas_corrientes cc ON cc.id = r.id_cuenta
                 LEFT JOIN ventas_pagos vp ON vp.id = r.id_pago
                 INNER JOIN clientes c ON c.id = COALESCE(r.id_cliente, cc.id_cliente)
                 LEFT JOIN formas_pago fp
                    ON fp.codigo COLLATE utf8mb4_unicode_ci = r.forma_pago COLLATE utf8mb4_unicode_ci
                 LEFT JOIN usuarios u ON u.id = r.id_usuario
                 LEFT JOIN usuarios ua ON ua.id = r.id_usuario_anulacion
                 WHERE r.id = ?
                 LIMIT 1"
            );
            $statement->execute([$id]);
            $fila = $statement->fetch();

            if (is_array($fila)) {
                $recibo = $fila;
            }
        }

        return $recibo;
    }

    /** @return array{ok: bool, error: string} */
    public function anularRecibo(int $idRecibo, string $motivo, int $idUsuario): array
    {
        $resultado = ['ok' => false, 'error' => 'No se pudo anular el recibo.'];
        $motivoLimpio = trim($motivo);

        if ($idRecibo <= 0 || $motivoLimpio === '' || mb_strlen($motivoLimpio) > 500) {
            $resultado['error'] = 'El motivo de anulación es obligatorio y admite hasta 500 caracteres.';
        } else {
            try {
                $this->pdo->beginTransaction();
                $statementRecibo = $this->pdo->prepare(
                    'SELECT * FROM cuentas_corrientes_recibos WHERE id = ? LIMIT 1 FOR UPDATE'
                );
                $statementRecibo->execute([$idRecibo]);
                $recibo = $statementRecibo->fetch();

                if (! is_array($recibo)) {
                    $resultado['error'] = 'No se encontró el recibo solicitado.';
                } elseif ((string) ($recibo['estado'] ?? 'VIGENTE') === 'ANULADO') {
                    $resultado['error'] = 'El recibo ya se encuentra anulado.';
                } elseif (! in_array((string) ($recibo['tipo'] ?? ''), ['PAGO_CUENTA', 'ANTICIPO'], true)) {
                    $resultado['error'] = 'Este movimiento no puede anularse como recibo de cobro.';
                } else {
                    $errorSaldoFavor = $this->validarSaldoFavorAnulacion($recibo);

                    if ($errorSaldoFavor !== '') {
                        $resultado['error'] = $errorSaldoFavor;
                    } elseif ((string) $recibo['tipo'] === 'PAGO_CUENTA') {
                        $resultado = $this->revertirPagoRecibo(
                            $recibo,
                            $motivoLimpio,
                            max(0, $idUsuario)
                        );
                    } else {
                        $resultado = ['ok' => true, 'error' => ''];
                    }

                    if ($resultado['ok']) {
                        $statementAnular = $this->pdo->prepare(
                            "UPDATE cuentas_corrientes_recibos
                             SET estado = 'ANULADO', anulado_en = NOW(),
                                 id_usuario_anulacion = ?, motivo_anulacion = ?
                             WHERE id = ? AND estado = 'VIGENTE'"
                        );
                        $statementAnular->execute([max(0, $idUsuario), $motivoLimpio, $idRecibo]);
                        $resultado['ok'] = $statementAnular->rowCount() === 1;

                        if (! $resultado['ok']) {
                            $resultado['error'] = 'El recibo ya se encuentra anulado.';
                        }
                    }
                }

                if ($resultado['ok']) {
                    $this->pdo->commit();
                } else {
                    $this->pdo->rollBack();
                }
            } catch (\Throwable $throwable) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                $resultado = ['ok' => false, 'error' => 'No fue posible completar la anulación.'];
                registrar_log('CuentaCorriente::anularRecibo', $throwable->getMessage());
            }
        }

        return $resultado;
    }

    /** @param array<string, mixed> $recibo */
    private function validarSaldoFavorAnulacion(array $recibo): string
    {
        $error = '';
        $tipo = (string) ($recibo['tipo'] ?? '');
        $saldoGenerado = $tipo === 'ANTICIPO'
            ? (string) ($recibo['monto'] ?? '0')
            : (string) ($recibo['saldo_favor_generado'] ?? '0');

        if ($this->calculadoraImportes->comparar($saldoGenerado, '0') === 1) {
            $statementMovimientos = $this->pdo->prepare(
                "SELECT id, tipo, monto, saldo_favor_generado
                 FROM cuentas_corrientes_recibos
                 WHERE id_cliente = ? AND moneda_codigo = ? AND estado = 'VIGENTE'
                 ORDER BY id ASC
                 FOR UPDATE"
            );
            $statementMovimientos->execute([
                (int) ($recibo['id_cliente'] ?? 0),
                (string) ($recibo['moneda_codigo'] ?? ''),
            ]);
            $movimientos = $statementMovimientos->fetchAll(PDO::FETCH_ASSOC);
            $saldoDisponible = '0';
            $aplicacionPosterior = false;

            foreach ($movimientos as $movimiento) {
                $tipoMovimiento = (string) ($movimiento['tipo'] ?? '');
                $importeMovimiento = $tipoMovimiento === 'PAGO_CUENTA'
                    ? (string) ($movimiento['saldo_favor_generado'] ?? '0')
                    : (string) ($movimiento['monto'] ?? '0');

                if (in_array($tipoMovimiento, ['ANTICIPO', 'PAGO_CUENTA'], true)) {
                    $saldoDisponible = $this->calculadoraImportes->sumar(
                        $saldoDisponible,
                        $importeMovimiento,
                        30
                    );
                } elseif ($tipoMovimiento === 'APLICACION') {
                    $saldoDisponible = $this->calculadoraImportes->sumar(
                        $saldoDisponible,
                        '-'.$importeMovimiento,
                        30
                    );
                    $aplicacionPosterior = $aplicacionPosterior
                        || (int) ($movimiento['id'] ?? 0) > (int) ($recibo['id'] ?? 0);
                }
            }

            if ($aplicacionPosterior) {
                $error = 'No se puede anular este recibo porque el saldo a favor generado ya fue utilizado posteriormente.';
            } elseif ($this->calculadoraImportes->comparar($saldoDisponible, $saldoGenerado) === -1) {
                $error = 'No se puede anular este recibo porque el saldo a favor disponible es insuficiente.';
            }
        }

        return $error;
    }

    /**
     * @param array<string, mixed> $recibo
     * @return array{ok: bool, error: string}
     */
    private function revertirPagoRecibo(array $recibo, string $motivo, int $idUsuario): array
    {
        $resultado = ['ok' => false, 'error' => 'No se encontró el pago asociado al recibo.'];
        $statementPago = $this->pdo->prepare(
            'SELECT * FROM ventas_pagos WHERE id = ? AND id_cuenta = ? LIMIT 1 FOR UPDATE'
        );
        $statementPago->execute([
            (int) ($recibo['id_pago'] ?? 0),
            (int) ($recibo['id_cuenta'] ?? 0),
        ]);
        $pago = $statementPago->fetch();
        $statementCuenta = $this->pdo->prepare(
            'SELECT id, saldo FROM cuentas_corrientes WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        $statementCuenta->execute([(int) ($recibo['id_cuenta'] ?? 0)]);
        $cuenta = $statementCuenta->fetch();

        if (is_array($pago) && is_array($cuenta)) {
            $statementCuota = $this->pdo->prepare(
                'SELECT id, monto, pagado FROM cuentas_corrientes_cuotas
                 WHERE id = ? AND id_cuenta = ? LIMIT 1 FOR UPDATE'
            );
            $statementCuota->execute([
                (int) ($pago['id_cuota'] ?? 0),
                (int) ($recibo['id_cuenta'] ?? 0),
            ]);
            $cuota = $statementCuota->fetch();

            if (is_array($cuota)) {
                $aplicado = (string) ($pago['importe'] ?? '0');
                $nuevoPagado = $this->calculadoraImportes->sumar(
                    (string) ($cuota['pagado'] ?? '0'),
                    '-'.$aplicado,
                    30
                );

                if ($this->calculadoraImportes->comparar($nuevoPagado, '0') === -1) {
                    $resultado['error'] = 'El estado actual de la cuota impide revertir este recibo de forma segura.';
                } else {
                    $nuevoPendiente = $this->calculadoraImportes->sumar(
                        (string) ($cuota['monto'] ?? '0'),
                        '-'.$nuevoPagado,
                        30
                    );
                    $saldoAnterior = (string) ($cuenta['saldo'] ?? '0');
                    $saldoNuevo = $this->calculadoraImportes->sumar($saldoAnterior, $aplicado, 30);
                    $estadoCuota = $this->calculadoraImportes->comparar($nuevoPendiente, '0') === 0
                        ? 'PAGADA'
                        : ($this->calculadoraImportes->comparar($nuevoPagado, '0') === 1
                            ? 'PARCIAL'
                            : 'PENDIENTE');
                    $statementActualizarCuota = $this->pdo->prepare(
                        'UPDATE cuentas_corrientes_cuotas
                         SET pagado = ?, saldo_pendiente = ?, estado = ?,
                             pagado_en = CASE WHEN ? = \'PAGADA\' THEN pagado_en ELSE NULL END
                         WHERE id = ?'
                    );
                    $statementActualizarCuota->execute([
                        $nuevoPagado,
                        $nuevoPendiente,
                        $estadoCuota,
                        $estadoCuota,
                        (int) $cuota['id'],
                    ]);
                    $statementActualizarCuenta = $this->pdo->prepare(
                        "UPDATE cuentas_corrientes SET saldo = ?, estado = 'ABIERTA' WHERE id = ?"
                    );
                    $statementActualizarCuenta->execute([$saldoNuevo, (int) $cuenta['id']]);
                    $statementHistorial = $this->pdo->prepare(
                        "INSERT INTO cuentas_corrientes_historial
                            (id_cuenta, id_pago, evento, importe, saldo_anterior, saldo_nuevo,
                             id_usuario, id_forma_pago, observacion)
                         VALUES (?, ?, 'ANULACION_RECIBO', ?, ?, ?, ?, ?, ?)"
                    );
                    $statementHistorial->execute([
                        (int) $cuenta['id'],
                        (int) $pago['id'],
                        '-'.$aplicado,
                        $saldoAnterior,
                        $saldoNuevo,
                        $idUsuario,
                        (int) ($pago['id_forma_pago'] ?? 0),
                        'Anulación del recibo Nº '.(int) $recibo['id'].'. Motivo: '.$motivo,
                    ]);
                    $resultado = ['ok' => true, 'error' => ''];
                }
            }
        }

        return $resultado;
    }

    public function cantidadVencidasNoLeidas(int $idUsuario): int
    {
        $cantidad = 0;

        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) AS total
             FROM cuentas_corrientes_cuotas q
             INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
             LEFT JOIN cuentas_corrientes_vencidas_leidas l
                ON l.id_cuota = q.id AND l.id_usuario = ?
             WHERE cc.saldo > 0
               AND q.estado <> 'PAGADA'
               AND q.vencimiento < CURDATE()
               AND l.id IS NULL"
        );
        $statement->execute([max(0, $idUsuario)]);
        $fila = $statement->fetch();
        $cantidad = (int) ($fila['total'] ?? 0);

        return $cantidad;
    }

    public function cuentasVencidas(int $idUsuario): array
    {
        $cuentas = [];
        $statement = $this->pdo->prepare(
            "SELECT q.id AS id_cuota,
                    q.id_cuenta,
                    q.vencimiento,
                    GREATEST(0, q.monto - q.pagado) AS importe,
                    cc.concepto,
                    c.nombre AS cliente,
                    cc.moneda_id, cc.moneda_codigo, cc.moneda_nombre, cc.moneda_simbolo,
                    cc.moneda_decimales, cc.moneda_separador_decimal,
                    cc.moneda_separador_miles, cc.moneda_posicion_simbolo,
                    CASE WHEN l.id IS NULL THEN 0 ELSE 1 END AS leida
             FROM cuentas_corrientes_cuotas q
             INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
             INNER JOIN clientes c ON c.id = cc.id_cliente
             LEFT JOIN cuentas_corrientes_vencidas_leidas l
                ON l.id_cuota = q.id AND l.id_usuario = ?
             WHERE cc.saldo > 0
               AND q.estado <> 'PAGADA'
               AND q.vencimiento < CURDATE()
             ORDER BY leida ASC, q.vencimiento ASC, c.nombre ASC, q.numero ASC"
        );
        $statement->execute([max(0, $idUsuario)]);
        $filas = $statement->fetchAll();

        if (is_array($filas)) {
            $cuentas = $filas;
        }

        return $cuentas;
    }

    public function marcarAlertaLeida(int $idCuota, int $idUsuario): bool
    {
        $ok = false;

        if ($idCuota > 0) {
            $statement = $this->pdo->prepare(
                "INSERT INTO cuentas_corrientes_vencidas_leidas (id_cuota, id_usuario, leido_en)
                 SELECT q.id, ?, NOW()
                 FROM cuentas_corrientes_cuotas q
                 INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
                 WHERE q.id = ?
                   AND cc.saldo > 0
                   AND q.estado <> 'PAGADA'
                   AND q.vencimiento < CURDATE()
                 ON DUPLICATE KEY UPDATE leido_en = VALUES(leido_en)"
            );
            $ok = $statement->execute([max(0, $idUsuario), $idCuota]);
        }

        return $ok;
    }

    public function marcarCuotaPagada(int $idCuota): bool
    {
        $ok = false;

        if ($idCuota > 0) {
            try {
                $this->pdo->beginTransaction();
                $statement = $this->pdo->prepare('SELECT id_cuenta, monto, pagado FROM cuentas_corrientes_cuotas WHERE id = ? LIMIT 1 FOR UPDATE');
                $statement->execute([$idCuota]);
                $cuota = $statement->fetch();

                if (is_array($cuota)) {
                    $pendiente = $this->mayorQueCero(
                        $this->calculadoraImportes->sumar(
                            (string) $cuota['monto'],
                            '-'.(string) $cuota['pagado'],
                            30
                        )
                    );
                    $this->pdo->prepare("UPDATE cuentas_corrientes_cuotas SET pagado = monto, estado = 'PAGADA', pagado_en = NOW() WHERE id = ?")->execute([$idCuota]);
                    $this->pdo->prepare('UPDATE cuentas_corrientes SET saldo = GREATEST(0, saldo - ?) WHERE id = ?')->execute([$pendiente, (int) $cuota['id_cuenta']]);
                    $this->pdo->prepare("UPDATE cuentas_corrientes SET estado = 'CERRADA' WHERE id = ? AND saldo <= 0")->execute([(int) $cuota['id_cuenta']]);
                    $this->pdo->commit();
                    $ok = true;
                } else {
                    $this->pdo->rollBack();
                }
            } catch (\Throwable $throwable) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
            }
        }

        return $ok;
    }

    public function cancelarCuenta(int $idCuenta): bool
    {
        $ok = false;

        if ($idCuenta > 0) {
            try {
                $this->pdo->beginTransaction();
                $this->pdo->prepare("UPDATE cuentas_corrientes SET saldo = 0, estado = 'CANCELADA' WHERE id = ?")->execute([$idCuenta]);
                $this->pdo->prepare("UPDATE cuentas_corrientes_cuotas SET estado = 'CANCELADA' WHERE id_cuenta = ? AND estado <> 'PAGADA'")->execute([$idCuenta]);
                $this->pdo->commit();
                $ok = true;
            } catch (\Throwable $throwable) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
            }
        }

        return $ok;
    }

    public function marcarAlertasLeidas(int $idUsuario): int
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO cuentas_corrientes_vencidas_leidas (id_cuota, id_usuario, leido_en)
             SELECT q.id, ?, NOW()
             FROM cuentas_corrientes_cuotas q
             INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
             WHERE cc.saldo > 0
               AND q.estado <> 'PAGADA'
               AND q.vencimiento < CURDATE()
             ON DUPLICATE KEY UPDATE leido_en = VALUES(leido_en)"
        );
        $statement->execute([max(0, $idUsuario)]);
        $marcadas = $statement->rowCount();

        return $marcadas;
    }

    public function registrarAnticipo(int $idCliente, string $importe, string $observacion, int $idUsuario, string $formaPago = 'contado'): array
    {
        $resultado = ['ok' => false, 'id_recibo' => 0, 'error' => ''];

        if ($idCliente <= 0 || $this->calculadoraImportes->comparar($importe, '0') !== 1) {
            $resultado['error'] = 'Datos invalidos.';
        } else {
            try {
                $statementCliente = $this->pdo->prepare('SELECT id FROM clientes WHERE id = ? LIMIT 1');
                $statementCliente->execute([$idCliente]);

                if (is_array($statementCliente->fetch())) {
                    $statement = $this->pdo->prepare(
                        "INSERT INTO cuentas_corrientes_recibos
                            (id_cuenta, id_cliente, tipo, monto, forma_pago, observacion, moneda_id,
                             moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                             moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo)
                         SELECT NULL, ?, 'ANTICIPO', ?, ?, ?, id, codigo, nombre, simbolo, decimales,
                                separador_decimal, separador_miles, posicion_simbolo
                         FROM monedas
                         WHERE es_base = 1 AND activa = 1
                         LIMIT 1"
                    );
                    $statement->execute([$idCliente, $importe, $formaPago, $observacion]);
                    $resultado = ['ok' => true, 'id_recibo' => (int) $this->pdo->lastInsertId(), 'error' => ''];
                } else {
                    $resultado['error'] = 'Cliente invalido.';
                }
            } catch (\Throwable $throwable) {
                $resultado = ['ok' => false, 'id_recibo' => 0, 'error' => $throwable->getMessage()];
            }
        }

        return $resultado;
    }

    public function registrarPago(int $idCuenta, int $idCuota, string $importe, string $observacion, int $idUsuario, string $formaPago = 'EFECTIVO', ?string $tipoTarjeta = null, ?int $cuotasTarjeta = null): array
    {
        $resultado = ['ok' => false, 'id_recibo' => 0, 'aplicado' => 0, 'saldo_favor' => 0, 'error' => ''];

        if ($idCuenta <= 0 || $idCuota <= 0 || $this->calculadoraImportes->comparar($importe, '0') !== 1) {
            $resultado['error'] = 'Datos inválidos.';
        } else {
            try {
                $this->pdo->beginTransaction();
                $statementCuenta = $this->pdo->prepare(
                    'SELECT id_cliente, id_venta, saldo, moneda_id, moneda_codigo, moneda_nombre,
                            moneda_simbolo, moneda_decimales, moneda_separador_decimal,
                            moneda_separador_miles, moneda_posicion_simbolo
                     FROM cuentas_corrientes
                     WHERE id = ? AND saldo > 0
                     LIMIT 1
                     FOR UPDATE'
                );
                $statementCuenta->execute([$idCuenta]);
                $cuenta = $statementCuenta->fetch();
                $statementCuota = $this->pdo->prepare(
                    "SELECT id, monto, pagado
                     FROM cuentas_corrientes_cuotas
                     WHERE id = ? AND id_cuenta = ? AND estado <> 'PAGADA'
                     LIMIT 1
                     FOR UPDATE"
                );
                $statementCuota->execute([$idCuota, $idCuenta]);
                $cuota = $statementCuota->fetch();

                if (! is_array($cuenta) || ! is_array($cuota)) {
                    $this->pdo->rollBack();
                    $resultado['error'] = 'La cuota no posee saldo pendiente.';
                } else {
                    $distribucion = $this->calculadoraPago->distribuir(
                        (string) $cuota['monto'],
                        (string) $cuota['pagado'],
                        (string) $cuenta['saldo'],
                        $importe
                    );
                    $aplicado = $distribucion['aplicado'];
                    $saldoFavor = $distribucion['saldo_favor'];
                    $nuevoPagado = $distribucion['nuevo_pagado'];
                    $saldoPendiente = $distribucion['saldo_pendiente'];
                    $estadoCuota = $distribucion['estado_cuota'];
                    $saldoAnterior = $distribucion['saldo_anterior'];
                    $saldoNuevo = $distribucion['saldo_nuevo'];
                    $formaPagoNormalizada = $this->normalizarFormaPago($formaPago);
                    $idFormaPago = $this->obtenerIdFormaPago($formaPagoNormalizada);
                    $tipoTarjetaNormalizado = $formaPagoNormalizada === 'TARJETA'
                        && in_array($tipoTarjeta, ['DEBITO', 'CREDITO'], true)
                        ? $tipoTarjeta
                        : null;
                    $cuotasTarjetaNormalizadas = $tipoTarjetaNormalizado === 'CREDITO'
                        ? max(1, (int) $cuotasTarjeta)
                        : null;

                    $this->pdo->prepare(
                        "UPDATE cuentas_corrientes_cuotas
                         SET pagado = ?,
                             saldo_pendiente = ?,
                             estado = ?,
                             pagado_en = CASE WHEN ? = 'PAGADA' THEN NOW() ELSE pagado_en END
                         WHERE id = ?"
                    )->execute([$nuevoPagado, $saldoPendiente, $estadoCuota, $estadoCuota, $idCuota]);
                    $this->pdo->prepare(
                        'UPDATE cuentas_corrientes SET saldo = ? WHERE id = ?'
                    )->execute([$saldoNuevo, $idCuenta]);
                    $this->pdo->prepare(
                        "UPDATE cuentas_corrientes
                         SET estado = 'CERRADA'
                         WHERE id = ? AND saldo <= 0"
                    )->execute([$idCuenta]);
                    $idVenta = (int) ($cuenta['id_venta'] ?? 0);
                    $idVentaPago = $idVenta > 0 ? $idVenta : null;
                    $statementPago = $this->pdo->prepare(
                        'INSERT INTO ventas_pagos
                            (id_venta, id_cuenta, id_cuota, id_forma_pago, importe, saldo_anterior,
                             saldo_nuevo, id_usuario, tipo_tarjeta, cuotas_tarjeta, observacion)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $statementPago->execute([
                        $idVentaPago,
                        $idCuenta,
                        $idCuota,
                        $idFormaPago,
                        $aplicado,
                        $saldoAnterior,
                        $saldoNuevo,
                        max(0, $idUsuario),
                        $tipoTarjetaNormalizado,
                        $cuotasTarjetaNormalizadas,
                        $observacion,
                    ]);
                    $idPago = (int) $this->pdo->lastInsertId();
                    $statementHistorial = $this->pdo->prepare(
                        "INSERT INTO cuentas_corrientes_historial
                            (id_cuenta, id_pago, evento, importe, saldo_anterior, saldo_nuevo,
                             id_usuario, id_forma_pago, observacion)
                         VALUES (?, ?, 'PAGO', ?, ?, ?, ?, ?, ?)"
                    );
                    $statementHistorial->execute([
                        $idCuenta,
                        $idPago,
                        $aplicado,
                        $saldoAnterior,
                        $saldoNuevo,
                        max(0, $idUsuario),
                        $idFormaPago,
                        $observacion,
                    ]);
                    $statementRecibo = $this->pdo->prepare(
                        "INSERT INTO cuentas_corrientes_recibos
                            (id_cuenta, id_cliente, id_pago, id_usuario, tipo, monto,
                             saldo_favor_generado, forma_pago, observacion, moneda_id, moneda_codigo,
                             moneda_nombre, moneda_simbolo, moneda_decimales, moneda_separador_decimal,
                             moneda_separador_miles, moneda_posicion_simbolo)
                         VALUES (?, ?, ?, ?, 'PAGO_CUENTA', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $statementRecibo->execute([
                        $idCuenta,
                        (int) $cuenta['id_cliente'],
                        $idPago,
                        max(0, $idUsuario),
                        $importe,
                        $saldoFavor,
                        $formaPagoNormalizada,
                        $observacion,
                        $cuenta['moneda_id'],
                        $cuenta['moneda_codigo'],
                        $cuenta['moneda_nombre'],
                        $cuenta['moneda_simbolo'],
                        $cuenta['moneda_decimales'],
                        $cuenta['moneda_separador_decimal'],
                        $cuenta['moneda_separador_miles'],
                        $cuenta['moneda_posicion_simbolo'],
                    ]);
                    $idRecibo = (int) $this->pdo->lastInsertId();
                    $this->pdo->commit();
                    $resultado = [
                        'ok' => true,
                        'id_recibo' => $idRecibo,
                        'aplicado' => $aplicado,
                        'saldo_favor' => $saldoFavor,
                        'saldo_pendiente' => $saldoPendiente,
                        'error' => '',
                    ];
                }
            } catch (\Throwable $throwable) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                $resultado = [
                    'ok' => false,
                    'id_recibo' => 0,
                    'aplicado' => 0,
                    'saldo_favor' => 0,
                    'error' => $throwable->getMessage(),
                ];
            }
        }

        return $resultado;
    }

    private function normalizarFormaPago(string $formaPago): string
    {
        $codigo = strtoupper(trim($formaPago));
        $codigo = $codigo === 'CONTADO' ? 'EFECTIVO' : $codigo;
        $normalizado = in_array($codigo, ['EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'QR'], true) ? $codigo : 'EFECTIVO';

        return $normalizado;
    }

    private function obtenerIdFormaPago(string $codigo): int
    {
        $statement = $this->pdo->prepare('SELECT id FROM formas_pago WHERE codigo = ? AND activo = 1 LIMIT 1');
        $statement->execute([$codigo]);
        $fila = $statement->fetch();
        $id = is_array($fila) ? (int) ($fila['id'] ?? 0) : 0;

        return $id;
    }

    private function mayorQueCero(string $importe): string
    {
        $resultado = $this->calculadoraImportes->comparar($importe, '0') === -1 ? '0' : $importe;

        return $resultado;
    }
}
