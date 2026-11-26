<?php

declare(strict_types=1);

namespace Ventas\Estadisticas\Domain\Valores;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

final class PeriodoEstadisticas
{
    private const PERIODOS = [
        'hoy',
        'ayer',
        'ultimos_7_dias',
        'ultimos_30_dias',
        'este_mes',
        'mes_anterior',
        'este_anio',
        'personalizado',
    ];

    public function __construct(
        private readonly string $clave,
        private readonly DateTimeImmutable $desde,
        private readonly DateTimeImmutable $hasta
    ) {
        if ($this->desde > $this->hasta) {
            throw new InvalidArgumentException('La fecha desde no puede ser posterior a la fecha hasta.');
        }
    }

    public static function desdeFiltros(array $filtros, ?DateTimeImmutable $ahora = null): self
    {
        $hoy = ($ahora ?? new DateTimeImmutable('now'))->setTime(0, 0);
        $clave = trim((string) ($filtros['periodo'] ?? 'este_mes'));
        $clave = in_array($clave, self::PERIODOS, true) ? $clave : 'este_mes';
        $desde = $hoy->modify('first day of this month');
        $hasta = $hoy;

        if ($clave === 'hoy') {
            $desde = $hoy;
        } elseif ($clave === 'ayer') {
            $desde = $hoy->sub(new DateInterval('P1D'));
            $hasta = $desde;
        } elseif ($clave === 'ultimos_7_dias') {
            $desde = $hoy->sub(new DateInterval('P6D'));
        } elseif ($clave === 'ultimos_30_dias') {
            $desde = $hoy->sub(new DateInterval('P29D'));
        } elseif ($clave === 'mes_anterior') {
            $desde = $hoy->modify('first day of previous month');
            $hasta = $hoy->modify('last day of previous month');
        } elseif ($clave === 'este_anio') {
            $desde = $hoy->setDate((int) $hoy->format('Y'), 1, 1);
        } elseif ($clave === 'personalizado') {
            $desde = self::fechaValida((string) ($filtros['desde'] ?? ''), $hoy);
            $hasta = self::fechaValida((string) ($filtros['hasta'] ?? ''), $hoy);
        }

        return new self($clave, $desde, $hasta);
    }

    public function anterior(): self
    {
        $dias = ((int) $this->desde->diff($this->hasta)->format('%a')) + 1;
        $hasta = $this->desde->sub(new DateInterval('P1D'));
        $desde = $hasta->sub(new DateInterval('P'.($dias - 1).'D'));

        if ($this->clave === 'este_mes') {
            $desde = $this->desde->modify('first day of previous month');
            $hasta = $desde->add(new DateInterval('P'.($dias - 1).'D'));
        } elseif ($this->clave === 'mes_anterior') {
            $desde = $this->desde->modify('first day of previous month');
            $hasta = $this->desde->modify('last day of previous month');
        } elseif ($this->clave === 'este_anio') {
            $desde = $this->desde->modify('-1 year');
            $hasta = $this->hasta->modify('-1 year');
        }

        return new self('anterior', $desde, $hasta);
    }

    public function clave(): string
    {
        return $this->clave;
    }

    public function desde(): string
    {
        return $this->desde->format('Y-m-d');
    }

    public function hasta(): string
    {
        return $this->hasta->format('Y-m-d');
    }

    public function desdeSql(): string
    {
        return $this->desde->format('Y-m-d 00:00:00');
    }

    public function hastaSql(): string
    {
        return $this->hasta->format('Y-m-d 23:59:59');
    }

    public function cantidadDias(): int
    {
        return ((int) $this->desde->diff($this->hasta)->format('%a')) + 1;
    }

    public function agrupacion(): string
    {
        $agrupacion = 'dia';

        if ($this->cantidadDias() === 1) {
            $agrupacion = 'hora';
        } elseif ($this->cantidadDias() > 92) {
            $agrupacion = 'mes';
        }

        return $agrupacion;
    }

    private static function fechaValida(string $fecha, DateTimeImmutable $predeterminada): DateTimeImmutable
    {
        $resultado = $predeterminada;
        $convertida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $valida = $convertida instanceof DateTimeImmutable && $convertida->format('Y-m-d') === $fecha;

        if ($valida) {
            $resultado = $convertida;
        }

        return $resultado;
    }
}
