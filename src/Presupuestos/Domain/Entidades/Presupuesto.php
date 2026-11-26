<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Domain\Entidades;

use InvalidArgumentException;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class Presupuesto
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $fecha,
        private readonly string $total,
        private readonly string $clienteNombre,
        private readonly string $usuarioNombre,
        private readonly ContextoMonetario $contextoMonetario
    ) {
        $this->validar();
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function fecha(): string
    {
        return $this->fecha;
    }

    public function total(): string
    {
        return $this->total;
    }

    public function clienteNombre(): string
    {
        return $this->clienteNombre;
    }

    public function usuarioNombre(): string
    {
        return $this->usuarioNombre;
    }

    public function contextoMonetario(): ContextoMonetario
    {
        $contexto = $this->contextoMonetario;

        return $contexto;
    }

    private function validar(): void
    {
        if ($this->id !== null && $this->id <= 0) {
            throw new InvalidArgumentException('El ID del presupuesto debe ser positivo.');
        }

        if (trim($this->fecha) === '') {
            throw new InvalidArgumentException('La fecha del presupuesto es obligatoria.');
        }

        if (preg_match('/^\d+(?:\.\d+)?$/D', $this->total) !== 1 || bccomp($this->total, '0', 30) === -1) {
            throw new InvalidArgumentException('El total del presupuesto no puede ser negativo.');
        }
    }
}
