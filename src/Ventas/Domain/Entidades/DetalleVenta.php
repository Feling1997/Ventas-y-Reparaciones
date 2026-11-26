<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Entidades;

final class DetalleVenta
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $idVenta,
        private readonly int $idProducto,
        private readonly float $cantidad,
        private readonly string $precioUnit,
        private readonly string $costoUnit,
        private readonly float $descuento,
        private readonly string $subtotal
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function idVenta(): int
    {
        return $this->idVenta;
    }

    public function idProducto(): int
    {
        return $this->idProducto;
    }

    public function cantidad(): float
    {
        return $this->cantidad;
    }

    public function precioUnit(): string
    {
        return $this->precioUnit;
    }

    public function costoUnit(): string
    {
        return $this->costoUnit;
    }

    public function descuento(): float
    {
        return $this->descuento;
    }

    public function subtotal(): string
    {
        return $this->subtotal;
    }
}
