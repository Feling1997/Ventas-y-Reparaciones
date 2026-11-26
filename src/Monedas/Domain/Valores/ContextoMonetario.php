<?php

declare(strict_types=1);

namespace Ventas\Monedas\Domain\Valores;

use InvalidArgumentException;
use Ventas\Monedas\Domain\Entidades\Moneda;

final readonly class ContextoMonetario
{
    public function __construct(
        private ?int $monedaId,
        private string $codigo,
        private string $nombre,
        private string $simbolo,
        private int $decimales,
        private string $separadorDecimal,
        private string $separadorMiles,
        private string $posicionSimbolo
    ) {
        $this->validar();
    }

    public static function desdeMoneda(Moneda $moneda): self
    {
        $contexto = new self(
            $moneda->id(),
            $moneda->codigo(),
            $moneda->nombre(),
            $moneda->simbolo(),
            $moneda->decimales(),
            $moneda->separadorDecimal(),
            $moneda->separadorMiles(),
            $moneda->posicionSimbolo()
        );

        return $contexto;
    }

    /** @param array<string, mixed> $datos */
    public static function desdeDatosPersistidos(array $datos): self
    {
        $monedaId = isset($datos['moneda_id']) ? (int) $datos['moneda_id'] : null;
        $contexto = new self(
            $monedaId,
            (string) ($datos['moneda_codigo'] ?? ''),
            (string) ($datos['moneda_nombre'] ?? ''),
            (string) ($datos['moneda_simbolo'] ?? ''),
            (int) ($datos['moneda_decimales'] ?? -1),
            (string) ($datos['moneda_separador_decimal'] ?? ''),
            (string) ($datos['moneda_separador_miles'] ?? ''),
            (string) ($datos['moneda_posicion_simbolo'] ?? '')
        );

        return $contexto;
    }

    public function monedaId(): ?int
    {
        $resultado = $this->monedaId;

        return $resultado;
    }

    public function codigo(): string
    {
        $resultado = $this->codigo;

        return $resultado;
    }

    public function nombre(): string
    {
        $resultado = $this->nombre;

        return $resultado;
    }

    public function simbolo(): string
    {
        $resultado = $this->simbolo;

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

    /** @return array<string, int|string|null> */
    public function aDatosPersistencia(): array
    {
        $datos = [
            'moneda_id' => $this->monedaId,
            'moneda_codigo' => $this->codigo,
            'moneda_nombre' => $this->nombre,
            'moneda_simbolo' => $this->simbolo,
            'moneda_decimales' => $this->decimales,
            'moneda_separador_decimal' => $this->separadorDecimal,
            'moneda_separador_miles' => $this->separadorMiles,
            'moneda_posicion_simbolo' => $this->posicionSimbolo,
        ];

        return $datos;
    }

    private function validar(): void
    {
        if ($this->monedaId !== null && $this->monedaId <= 0) {
            throw new InvalidArgumentException('El identificador monetario debe ser positivo.');
        }

        if (strlen($this->codigo) !== 3) {
            throw new InvalidArgumentException('El contexto monetario requiere un codigo de tres caracteres.');
        }

        if (trim($this->nombre) === '') {
            throw new InvalidArgumentException('El contexto monetario requiere el nombre de la moneda.');
        }

        if ($this->decimales < 0 || $this->decimales > 8) {
            throw new InvalidArgumentException('Los decimales del contexto monetario no son validos.');
        }

        if (mb_strlen($this->separadorDecimal) !== 1 || mb_strlen($this->separadorMiles) !== 1) {
            throw new InvalidArgumentException('Los separadores del contexto monetario no son validos.');
        }

        if (! in_array($this->posicionSimbolo, ['antes', 'despues'], true)) {
            throw new InvalidArgumentException('La posicion del simbolo monetario no es valida.');
        }
    }
}
