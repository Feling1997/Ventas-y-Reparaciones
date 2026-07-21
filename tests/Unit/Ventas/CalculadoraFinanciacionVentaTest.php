<?php

declare(strict_types=1);

namespace Tests\Unit\Ventas;

use PHPUnit\Framework\TestCase;
use Ventas\Ventas\Domain\Servicios\CalculadoraFinanciacionVenta;
use Ventas\Ventas\Domain\Valores\TipoInteresVenta;

final class CalculadoraFinanciacionVentaTest extends TestCase
{
    public function test_calcula_interes_total_y_ajusta_la_ultima_cuota(): void
    {
        $resultado = (new CalculadoraFinanciacionVenta)->calcular(
            1000,
            3,
            '2026-07-20',
            TipoInteresVenta::TOTAL,
            10
        );

        self::assertSame(100.0, $resultado['interes']);
        self::assertSame(1100.0, $resultado['total']);
        self::assertSame(3, count($resultado['cuotas']));
        self::assertSame(366.66, $resultado['cuotas'][2]['monto']);
        self::assertSame('2026-09-20', $resultado['cuotas'][2]['vencimiento']);
    }

    public function test_calcula_interes_mensual_por_cantidad_de_periodos(): void
    {
        $resultado = (new CalculadoraFinanciacionVenta)->calcular(
            1000,
            3,
            '2026-07-20',
            TipoInteresVenta::MENSUAL,
            3
        );

        self::assertSame(90.0, $resultado['interes']);
        self::assertSame(1090.0, $resultado['total']);
        self::assertSame('PENDIENTE', $resultado['cuotas'][0]['estado']);
        self::assertSame($resultado['cuotas'][0]['monto'], $resultado['cuotas'][0]['saldo_pendiente']);
    }
}
