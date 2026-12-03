<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Repositorios;

/**
 * Contrato de Ventas para que Cuentas corrientes registre el pago de una cuota
 * en los pagos de la venta (ARQ-005). Se ejecuta dentro de la transacción del cobro.
 */
interface PagoVentaRepository
{
    /**
     * Devuelve el id del pago registrado.
     */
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
    ): int;
}
