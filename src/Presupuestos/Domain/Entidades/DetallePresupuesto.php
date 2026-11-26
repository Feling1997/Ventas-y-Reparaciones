<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Domain\Entidades;

use InvalidArgumentException;

final class DetallePresupuesto
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $idPresupuesto,
        private readonly int $idProducto,
        private readonly string $productoNombre,
        private readonly string $cantidad,
        private readonly string $precioUnit,
        private readonly string $descuento,
        private readonly string $subtotal
    ) {
        $this->validar();
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function idPresupuesto(): int
    {
        return $this->idPresupuesto;
    }

    public function idProducto(): int
    {
        return $this->idProducto;
    }

    public function productoNombre(): string
    {
        return $this->productoNombre;
    }

    public function cantidad(): string
    {
        return $this->cantidad;
    }

    public function precioUnit(): string
    {
        return $this->precioUnit;
    }

    public function descuento(): string
    {
        return $this->descuento;
    }

    public function subtotal(): string
    {
        return $this->subtotal;
    }

    private function validar(): void
    {
        if ($this->id !== null && $this->id <= 0) {
            throw new InvalidArgumentException('El ID del detalle de presupuesto debe ser positivo.');
        }

        if ($this->idPresupuesto <= 0) {
            throw new InvalidArgumentException('El ID del presupuesto debe ser positivo.');
        }

        if ($this->idProducto <= 0) {
            throw new InvalidArgumentException('El ID del producto debe ser positivo.');
        }

        if (trim($this->productoNombre) === '') {
            throw new InvalidArgumentException('El nombre del producto es obligatorio.');
        }

        if (! $this->decimalNoNegativo($this->cantidad)) {
            throw new InvalidArgumentException('La cantidad no puede ser negativa.');
        }

        if (! $this->decimalNoNegativo($this->precioUnit)) {
            throw new InvalidArgumentException('El precio unitario no puede ser negativo.');
        }

        if (! $this->decimalNoNegativo($this->descuento)) {
            throw new InvalidArgumentException('El descuento no puede ser negativo.');
        }

        if (! $this->decimalNoNegativo($this->subtotal)) {
            throw new InvalidArgumentException('El subtotal no puede ser negativo.');
        }
    }

    private function decimalNoNegativo(string $valor): bool
    {
        $valido = preg_match('/^\d+(?:\.\d+)?$/D', $valor) === 1
            && bccomp($valor, '0', 30) !== -1;

        return $valido;
    }
}
