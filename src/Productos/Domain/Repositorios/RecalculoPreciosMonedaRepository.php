<?php

declare(strict_types=1);

namespace Ventas\Productos\Domain\Repositorios;

/**
 * Contrato de Catálogo para que Monedas recalcule costos y precios cuando cambia una
 * cotización o la moneda principal (ARQ-005). Se ejecuta dentro de la transacción de Monedas.
 */
interface RecalculoPreciosMonedaRepository
{
    /**
     * Recalcula stock, productos y listas cuyo costo está en $codigoMoneda.
     */
    public function recalcularPorCotizacion(string $codigoMoneda, string $cotizacionOrigen, string $cotizacionPrincipal): void;

    /**
     * Divide por $divisor todos los precios y costos (cambio de moneda principal).
     *
     * @return array{productos: int, precios_listas: int, stock: int}
     */
    public function convertirAPrincipal(string $divisor): array;
}
