<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Servicios;

use DateTimeImmutable;
use Ventas\Ventas\Domain\Valores\TipoInteresVenta;

final class CalculadoraFinanciacionVenta
{
    public function __construct(private readonly CalculadoraImportesVenta $calculadoraImportes)
    {
    }

    /**
     * @return array{capital: string, interes: string, total: string, cuotas: array<int, array{numero: int, monto: string, vencimiento: string, saldo_pendiente: string, estado: string}>}
     */
    public function calcular(
        string $capital,
        int $cantidadCuotas,
        string $fechaInicio,
        TipoInteresVenta $tipoInteres,
        string $porcentajeInteres,
        string $modalidadVencimiento = 'INTERVALO',
        int $intervaloCantidad = 1,
        string $intervaloUnidad = 'MESES',
        ?int $diaFijo = null,
        int $decimales = 2
    ): array {
        $capitalNormalizado = $this->calculadoraImportes->redondear(
            $this->calculadoraImportes->normalizarImporte($capital),
            $decimales
        );
        $cuotasNormalizadas = max(1, $cantidadCuotas);
        $porcentajeNormalizado = $this->calculadoraImportes->normalizarPorcentaje($porcentajeInteres);
        $periodos = $tipoInteres === TipoInteresVenta::MENSUAL ? $cuotasNormalizadas : 1;
        $factor = $this->calculadoraImportes->dividir($porcentajeNormalizado, '100', 30);
        $factorPeriodos = $this->calculadoraImportes->multiplicar($factor, (string) $periodos, 30);
        $interes = $this->calculadoraImportes->multiplicar($capitalNormalizado, $factorPeriodos, $decimales);
        $total = $this->calculadoraImportes->sumar($capitalNormalizado, $interes, $decimales);
        $montoBase = $this->calculadoraImportes->dividir($total, (string) $cuotasNormalizadas, $decimales);
        $fecha = new DateTimeImmutable($fechaInicio);
        $acumulado = $this->calculadoraImportes->redondear('0', $decimales);
        $cuotas = [];

        for ($numero = 1; $numero <= $cuotasNormalizadas; $numero++) {
            $monto = $numero === $cuotasNormalizadas
                ? $this->calculadoraImportes->sumar($total, '-'.$acumulado, $decimales)
                : $montoBase;
            $acumulado = $this->calculadoraImportes->sumar($acumulado, $monto, $decimales);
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
