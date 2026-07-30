<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Infrastructure;

use PDO;
use Ventas\CuentasCorrientes\Domain\Repositorios\CuentaCorrienteRepository;

final class MySQLCuentaCorrienteRepository implements CuentaCorrienteRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function cuotasPendientesDetalle(string $buscar = '', string $estado = 'todos', string $orden = 'vencimiento', string $direccion = 'ASC'): array
    {
        $cuotas = [];
        $params = [];
        $where = ['cc.saldo > 0.00001', "q.estado <> 'PAGADA'"];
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
            $where[] = '(c.nombre LIKE ?
                OR cc.concepto LIKE ?
                OR CAST(v.id AS CHAR) LIKE ?
                OR v.tipo_comprobante LIKE ?
                OR CONCAT(\'Venta \', COALESCE(v.id, \'\')) LIKE ?
                OR CONCAT(\'Comprobante \', COALESCE(v.id, \'\')) LIKE ?
                OR CONCAT(COALESCE(v.tipo_comprobante, \'\'), \' \', COALESCE(v.id, \'\')) LIKE ?)';
            $like = '%'.$buscarLimpio.'%';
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
                       c.nombre AS cliente_nombre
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
        $resumen = ['cuentas' => 0, 'saldo' => 0, 'vencidas' => 0, 'proximas' => 0, 'recibos' => 0, 'cobrado' => 0];
        $statementCuentas = $this->pdo->query('SELECT COUNT(*) AS cuentas, COALESCE(SUM(saldo), 0) AS saldo FROM cuentas_corrientes WHERE saldo > 0.00001');
        $filaCuentas = $statementCuentas ? ($statementCuentas->fetch() ?: []) : [];
        $statementCuotas = $this->pdo->query("SELECT
                SUM(CASE WHEN q.estado <> 'PAGADA' AND q.vencimiento < CURDATE() THEN 1 ELSE 0 END) AS vencidas,
                SUM(CASE WHEN q.estado <> 'PAGADA' AND q.vencimiento >= CURDATE() THEN 1 ELSE 0 END) AS proximas
                FROM cuentas_corrientes_cuotas q INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta WHERE cc.saldo > 0.00001");
        $filaCuotas = $statementCuotas ? ($statementCuotas->fetch() ?: []) : [];
        $statementRecibos = $this->pdo->query('SELECT COUNT(*) AS recibos, COALESCE(SUM(monto), 0) AS cobrado FROM cuentas_corrientes_recibos');
        $filaRecibos = $statementRecibos ? ($statementRecibos->fetch() ?: []) : [];

        $resumen['cuentas'] = (int) ($filaCuentas['cuentas'] ?? 0);
        $resumen['saldo'] = (float) ($filaCuentas['saldo'] ?? 0);
        $resumen['vencidas'] = (int) ($filaCuotas['vencidas'] ?? 0);
        $resumen['proximas'] = (int) ($filaCuotas['proximas'] ?? 0);
        $resumen['recibos'] = (int) ($filaRecibos['recibos'] ?? 0);
        $resumen['cobrado'] = (float) ($filaRecibos['cobrado'] ?? 0);

        return $resumen;
    }

    public function listarRecibos(int $limite = 50, string $ordenSql = 'r.fecha DESC'): array
    {
        $recibos = [];
        $limiteSeguro = max(1, min(200, $limite));
        $sql = "SELECT r.*, COALESCE(cc.concepto, CASE WHEN r.tipo = 'ANTICIPO' THEN 'Anticipo a favor' WHEN r.tipo = 'APLICACION' THEN r.observacion ELSE 'Movimiento' END) AS concepto, c.nombre AS cliente_nombre
                FROM cuentas_corrientes_recibos r
                LEFT JOIN cuentas_corrientes cc ON cc.id = r.id_cuenta
                INNER JOIN clientes c ON c.id = COALESCE(r.id_cliente, cc.id_cliente)
                ORDER BY ".$ordenSql.', r.id DESC
                LIMIT '.$limiteSeguro;
        $statement = $this->pdo->query($sql);
        $filas = $statement ? ($statement->fetchAll() ?: []) : [];

        if (is_array($filas)) {
            $recibos = $filas;
        }

        return $recibos;
    }

    public function saldosFavorClientes(): array
    {
        $saldos = [];
        $statement = $this->pdo->query("SELECT id_cliente, COALESCE(SUM(CASE
                    WHEN tipo = 'ANTICIPO' THEN monto
                    WHEN tipo = 'PAGO_CUENTA' THEN saldo_favor_generado
                    WHEN tipo = 'APLICACION' THEN -monto
                    ELSE 0
                END), 0) AS saldo
                FROM cuentas_corrientes_recibos
                WHERE id_cliente IS NOT NULL AND tipo IN ('ANTICIPO', 'PAGO_CUENTA', 'APLICACION')
                GROUP BY id_cliente
                HAVING saldo > 0.00001");
        $filas = $statement ? ($statement->fetchAll() ?: []) : [];

        foreach ($filas as $fila) {
            $saldos[(int) $fila['id_cliente']] = round((float) $fila['saldo'], 2);
        }

        return $saldos;
    }

    public function buscarCuenta(int $id): ?array
    {
        $cuenta = null;

        if ($id > 0) {
            $statement = $this->pdo->prepare('SELECT cc.*, c.nombre AS cliente_nombre, c.numero_documento AS cliente_documento FROM cuentas_corrientes cc INNER JOIN clientes c ON c.id = cc.id_cliente WHERE cc.id = ? LIMIT 1');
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
            $statement = $this->pdo->prepare("SELECT *, GREATEST(0, monto - pagado) AS pendiente FROM cuentas_corrientes_cuotas WHERE id_cuenta = ? AND estado <> 'PAGADA' ORDER BY vencimiento ASC, numero ASC");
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
                        c.nombre AS cliente_nombre,
                        c.numero_documento AS cliente_documento,
                        COALESCE(fp.nombre, r.forma_pago) AS forma_pago_nombre,
                        COALESCE(u.usuario, 'Sistema') AS usuario_nombre
                 FROM cuentas_corrientes_recibos r
                 LEFT JOIN cuentas_corrientes cc ON cc.id = r.id_cuenta
                 INNER JOIN clientes c ON c.id = COALESCE(r.id_cliente, cc.id_cliente)
                 LEFT JOIN formas_pago fp
                    ON fp.codigo COLLATE utf8mb4_unicode_ci = r.forma_pago COLLATE utf8mb4_unicode_ci
                 LEFT JOIN usuarios u ON u.id = r.id_usuario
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

    public function cantidadVencidasNoLeidas(int $idUsuario): int
    {
        $cantidad = 0;

        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) AS total
             FROM cuentas_corrientes_cuotas q
             INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
             LEFT JOIN cuentas_corrientes_vencidas_leidas l
                ON l.id_cuota = q.id AND l.id_usuario = ?
             WHERE cc.saldo > 0.00001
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
                    CASE WHEN l.id IS NULL THEN 0 ELSE 1 END AS leida
             FROM cuentas_corrientes_cuotas q
             INNER JOIN cuentas_corrientes cc ON cc.id = q.id_cuenta
             INNER JOIN clientes c ON c.id = cc.id_cliente
             LEFT JOIN cuentas_corrientes_vencidas_leidas l
                ON l.id_cuota = q.id AND l.id_usuario = ?
             WHERE cc.saldo > 0.00001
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
                   AND cc.saldo > 0.00001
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
                $statement = $this->pdo->prepare('SELECT id_cuenta, monto, pagado FROM cuentas_corrientes_cuotas WHERE id = ? LIMIT 1');
                $statement->execute([$idCuota]);
                $cuota = $statement->fetch();

                if (is_array($cuota)) {
                    $pendiente = max(0, (float) $cuota['monto'] - (float) $cuota['pagado']);
                    $this->pdo->prepare("UPDATE cuentas_corrientes_cuotas SET pagado = monto, estado = 'PAGADA', pagado_en = NOW() WHERE id = ?")->execute([$idCuota]);
                    $this->pdo->prepare('UPDATE cuentas_corrientes SET saldo = GREATEST(0, saldo - ?) WHERE id = ?')->execute([$pendiente, (int) $cuota['id_cuenta']]);
                    $this->pdo->prepare("UPDATE cuentas_corrientes SET estado = 'CERRADA' WHERE id = ? AND saldo <= 0.00001")->execute([(int) $cuota['id_cuenta']]);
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
             WHERE cc.saldo > 0.00001
               AND q.estado <> 'PAGADA'
               AND q.vencimiento < CURDATE()
             ON DUPLICATE KEY UPDATE leido_en = VALUES(leido_en)"
        );
        $statement->execute([max(0, $idUsuario)]);
        $marcadas = $statement->rowCount();

        return $marcadas;
    }

    public function registrarAnticipo(int $idCliente, float $importe, string $observacion, int $idUsuario, string $formaPago = 'contado'): array
    {
        $resultado = ['ok' => false, 'id_recibo' => 0, 'error' => ''];

        if ($idCliente <= 0 || $importe <= 0) {
            $resultado['error'] = 'Datos invalidos.';
        } else {
            try {
                $statementCliente = $this->pdo->prepare('SELECT id FROM clientes WHERE id = ? LIMIT 1');
                $statementCliente->execute([$idCliente]);

                if (is_array($statementCliente->fetch())) {
                    $statement = $this->pdo->prepare("INSERT INTO cuentas_corrientes_recibos (id_cuenta, id_cliente, tipo, monto, forma_pago, observacion) VALUES (NULL, ?, 'ANTICIPO', ?, ?, ?)");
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

    public function registrarPago(int $idCuenta, int $idCuota, float $importe, string $observacion, int $idUsuario, string $formaPago = 'EFECTIVO', ?string $tipoTarjeta = null, ?int $cuotasTarjeta = null): array
    {
        $resultado = ['ok' => false, 'id_recibo' => 0, 'aplicado' => 0, 'saldo_favor' => 0, 'error' => ''];

        if ($idCuenta <= 0 || $idCuota <= 0 || $importe <= 0) {
            $resultado['error'] = 'Datos inválidos.';
        } else {
            try {
                $this->pdo->beginTransaction();
                $statementCuenta = $this->pdo->prepare(
                    'SELECT id_cliente, id_venta, saldo
                     FROM cuentas_corrientes
                     WHERE id = ? AND saldo > 0.00001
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
                    $pendienteCuota = max(0.0, round((float) $cuota['monto'] - (float) $cuota['pagado'], 2));
                    $aplicado = min(round($importe, 2), $pendienteCuota);
                    $saldoFavor = max(0.0, round($importe - $aplicado, 2));
                    $nuevoPagado = round((float) $cuota['pagado'] + $aplicado, 2);
                    $saldoPendiente = max(0.0, round((float) $cuota['monto'] - $nuevoPagado, 2));
                    $estadoCuota = $saldoPendiente <= 0.00001 ? 'PAGADA' : 'PARCIAL';
                    $saldoAnterior = round((float) $cuenta['saldo'], 2);
                    $saldoNuevo = max(0.0, round($saldoAnterior - $aplicado, 2));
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
                         WHERE id = ? AND saldo <= 0.00001"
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
                             saldo_favor_generado, forma_pago, observacion)
                         VALUES (?, ?, ?, ?, 'PAGO_CUENTA', ?, ?, ?, ?)"
                    );
                    $statementRecibo->execute([
                        $idCuenta,
                        (int) $cuenta['id_cliente'],
                        $idPago,
                        max(0, $idUsuario),
                        round($importe, 2),
                        $saldoFavor,
                        $formaPagoNormalizada,
                        $observacion,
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
}
