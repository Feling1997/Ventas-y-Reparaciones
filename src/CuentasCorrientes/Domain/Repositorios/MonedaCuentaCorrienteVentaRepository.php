<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Domain\Repositorios;

/**
 * Contrato de Cuentas corrientes para que Ventas copie la moneda de la venta
 * a la cuenta corriente que se abrió con ella (ARQ-005).
 */
interface MonedaCuentaCorrienteVentaRepository
{
    public function copiarMonedaDeVenta(int $idVenta): void;
}
