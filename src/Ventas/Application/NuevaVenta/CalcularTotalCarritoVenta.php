<?php

declare(strict_types=1);

namespace Ventas\Ventas\Application\NuevaVenta;

use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class CalcularTotalCarritoVenta
{
    public function __construct(private readonly CalculadoraImportesVenta $calculadoraImportes)
    {
    }

    public function ejecutar(array $carrito, int $decimales = 2): string
    {
        $total = $this->calculadoraImportes->totalCarrito($carrito, $decimales);

        return $total;
    }
}
