<?php

declare(strict_types=1);

namespace Ventas\Monedas\Domain\Entidades;

use InvalidArgumentException;

final class Moneda
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $nombre,
        private readonly string $codigo,
        private readonly string $simbolo,
        private readonly int $decimales,
        private readonly string $separadorDecimal,
        private readonly string $separadorMiles,
        private readonly string $posicionSimbolo,
        private readonly string $valorConversion,
        private readonly bool $activa,
        private readonly bool $esBase
    ) {
        $this->validar();
    }

    public function id(): ?int
    {
        $resultado = $this->id;

        return $resultado;
    }

    public function nombre(): string
    {
        $resultado = $this->nombre;

        return $resultado;
    }

    public function codigo(): string
    {
        $resultado = $this->codigo;

        return $resultado;
    }

    public function simbolo(): string
    {
        $resultado = $this->simbolo;

        return $resultado;
    }

    public function valorConversion(): string
    {
        $resultado = $this->valorConversion;

        return $resultado;
    }

    public function decimales(): int
    {
        $resultado = $this->decimales;

        return $resultado;
    }

    public function separadorDecimal(): string
    {
        $resultado = $this->separadorDecimal;

        return $resultado;
    }

    public function separadorMiles(): string
    {
        $resultado = $this->separadorMiles;

        return $resultado;
    }

    public function posicionSimbolo(): string
    {
        $resultado = $this->posicionSimbolo;

        return $resultado;
    }

    public function activa(): bool
    {
        $resultado = $this->activa;

        return $resultado;
    }

    public function esBase(): bool
    {
        $resultado = $this->esBase;

        return $resultado;
    }

    private function validar(): void
    {
        if ($this->id !== null && $this->id <= 0) {
            throw new InvalidArgumentException('El identificador de la moneda debe ser positivo.');
        }

        if (trim($this->nombre) === '') {
            throw new InvalidArgumentException('El nombre de la moneda es obligatorio.');
        }

        if (strlen($this->codigo) !== 3) {
            throw new InvalidArgumentException('El codigo de la moneda debe tener tres caracteres.');
        }

        if ($this->decimales < 0 || $this->decimales > 8) {
            throw new InvalidArgumentException('La cantidad de decimales debe estar entre 0 y 8.');
        }

        if (mb_strlen($this->separadorDecimal) !== 1 || mb_strlen($this->separadorMiles) !== 1) {
            throw new InvalidArgumentException('Los separadores monetarios deben tener un carácter.');
        }

        if (! in_array($this->posicionSimbolo, ['antes', 'despues'], true)) {
            throw new InvalidArgumentException('La posición del símbolo monetario no es válida.');
        }

        $valorValido = preg_match('/^\d+(?:\.\d+)?$/D', $this->valorConversion) === 1
            && bccomp($this->valorConversion, '0', 30) === 1;

        if (! $valorValido) {
            throw new InvalidArgumentException('El valor de conversion debe ser mayor que cero.');
        }
    }
}
