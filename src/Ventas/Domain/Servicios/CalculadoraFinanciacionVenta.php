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
        float $porcentajeInteres,
        string $modalidadVencimiento = 'INTERVALO',
        int $intervaloCantidad = 1,
        string $intervaloUnidad = 'MESES',
        ?int $diaFijo = null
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
                'vencimiento' => $this->vencimiento(
                    $fecha,
                    $numero,
                    $modalidadVencimiento,
                    $intervaloCantidad,
                    $intervaloUnidad,
                    $diaFijo
                ),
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

    private function vencimiento(
        DateTimeImmutable $fechaInicio,
        int $numero,
        string $modalidad,
        int $intervaloCantidad,
        string $intervaloUnidad,
        ?int $diaFijo
    ): string {
        $indice = max(0, $numero - 1);
        $cantidad = max(1, $intervaloCantidad);
        $unidad = strtoupper($intervaloUnidad);
        $modalidadNormalizada = strtoupper($modalidad);
        $fecha = $fechaInicio;

        if ($indice > 0 && $modalidadNormalizada === 'DIA_FIJO') {
            $fecha = $this->fechaMensual($fechaInicio, $indice, min(31, max(1, (int) $diaFijo)));
        } elseif ($indice > 0 && $unidad === 'DIAS') {
            $fecha = $fechaInicio->modify('+'.($indice * $cantidad).' days');
        } elseif ($indice > 0 && $unidad === 'SEMANAS') {
            $fecha = $fechaInicio->modify('+'.($indice * $cantidad).' weeks');
        } elseif ($indice > 0) {
            $fecha = $this->fechaMensual($fechaInicio, $indice * $cantidad, (int) $fechaInicio->format('j'));
        }

        return $fecha->format('Y-m-d');
    }

    private function fechaMensual(DateTimeImmutable $fechaInicio, int $meses, int $dia): DateTimeImmutable
    {
        $primerDia = $fechaInicio->modify('first day of this month')->modify('+'.$meses.' months');
        $ultimoDia = (int) $primerDia->format('t');
        $diaValido = min($ultimoDia, max(1, $dia));
        $fecha = $primerDia->setDate((int) $primerDia->format('Y'), (int) $primerDia->format('n'), $diaValido);

        return $fecha;
    }
}
