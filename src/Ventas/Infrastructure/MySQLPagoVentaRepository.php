<?php

declare(strict_types=1);

namespace Ventas\Ventas\Infrastructure;

use PDO;
use Ventas\Ventas\Domain\Repositorios\PagoVentaRepository;

final class MySQLPagoVentaRepository implements PagoVentaRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function registrarPagoCuota(
        ?int $idVenta,
        int $idCuenta,
        int $idCuota,
        int $idFormaPago,
        string $importe,
        string $saldoAnterior,
        string $saldoNuevo,
        int $idUsuario,
        ?string $tipoTarjeta,
        ?int $cuotasTarjeta,
        string $observacion
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO ventas_pagos
                (id_venta, id_cuenta, id_cuota, id_forma_pago, importe, saldo_anterior,
                 saldo_nuevo, id_usuario, tipo_tarjeta, cuotas_tarjeta, observacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $idVenta,
            $idCuenta,
            $idCuota,
            $idFormaPago,
            $importe,
            $saldoAnterior,
            $saldoNuevo,
            $idUsuario,
            $tipoTarjeta,
            $cuotasTarjeta,
            $observacion,
        ]);
        $id = (int) $this->pdo->lastInsertId();

        return $id;
    }
}
