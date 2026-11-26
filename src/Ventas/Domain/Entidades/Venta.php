<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Entidades;

use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class Venta
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $fecha,
        private readonly int $idCliente,
        private readonly int $idUsuario,
        private readonly string $total,
        private readonly ContextoMonetario $contextoMonetario
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function idCliente(): int
    {
        return $this->idCliente;
    }

    public function idUsuario(): int
    {
        return $this->idUsuario;
    }

    public function total(): string
    {
        return $this->total;
    }

    public function contextoMonetario(): ContextoMonetario
    {
        return $this->contextoMonetario;
    }
}
