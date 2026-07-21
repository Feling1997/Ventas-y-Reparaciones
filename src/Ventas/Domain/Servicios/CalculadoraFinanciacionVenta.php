<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Servicios;

use DateTimeImmutable;
use Ventas\Ventas\Domain\Valores\TipoInteresVenta;

final class CalculadoraFinanciacionVenta
{
    /**
     * @return array{capital: float, interes: float, total: float, cuotas: array<int, array{numero: int, monto: float, vencimiento: string, saldo_pendiente: float, estado: string}>}
     */
    public function calcular(
        float $capital,
        int $cantidadCuotas,
        string $fechaInicio,
        TipoInteresVenta $tipoInteres,
        float $porcentajeInteres
    ): array {
        $capitalNormalizado = round(max(0.0, $capital), 2);
        $cuotasNormalizadas = max(1, $cantidadCuotas);
        $porcentajeNormalizado = max(0.0, $porcentajeInteres);
        $periodos = $tipoInteres === TipoInteresVenta::MENSUAL ? $cuotasNormalizadas : 1;
        $interes = round($capitalNormalizado * ($porcentajeNormalizado / 100) * $periodos, 2);
        $total = round($capitalNormalizado + $interes, 2);
        $montoBase = round($total / $cuotasNormalizadas, 2);
        $fecha = new DateTimeImmutable($fechaInicio);
        $acumulado = 0.0;
        $cuotas = [];

        for ($numero = 1; $numero <= $cuotasNormalizadas; $numero++) {
            $monto = $numero === $cuotasNormalizadas ? round($total - $acumulado, 2) : $montoBase;
            $acumulado = round($acumulado + $monto, 2);
            $cuotas[] = [
                'numero' => $numero,
                'monto' => $monto,
                'vencimiento' => $fecha->modify('+'.($numero - 1).' months')->format('Y-m-d'),
                'saldo_pendiente' => $monto,
                'estado' => 'PENDIENTE',
            ];
        }

        return [
            'capital' => $capitalNormalizado,
            'interes' => $interes,
            'total' => $total,
            'cuotas' => $cuotas,
        ];
    }
}
