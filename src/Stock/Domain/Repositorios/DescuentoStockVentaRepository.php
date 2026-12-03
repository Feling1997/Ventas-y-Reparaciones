<?php

declare(strict_types=1);

namespace Ventas\Stock\Domain\Repositorios;

/**
 * Contrato de Catálogo para que Ventas descuente stock al confirmar una venta (ARQ-005).
 * Se ejecuta dentro de la transacción de la venta (misma conexión).
 */
interface DescuentoStockVentaRepository
{
    /**
     * Descuenta $consumo del stock $idStock. Devuelve '' si se descontó o el mensaje de error.
     */
    public function descontar(int $idStock, float $consumo, bool $controlarStock, int $idProducto): string;
}
