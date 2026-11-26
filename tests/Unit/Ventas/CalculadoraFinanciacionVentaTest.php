<?php

declare(strict_types=1);

namespace Tests\Unit\Ventas;

use PHPUnit\Framework\TestCase;
use Ventas\Ventas\Domain\Servicios\CalculadoraFinanciacionVenta;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;
use Ventas\Ventas\Domain\Valores\TipoInteresVenta;

final class CalculadoraFinanciacionVentaTest extends TestCase
{
    public function test_calcula_interes_total_y_ajusta_la_ultima_cuota(): void
    {
        $resultado = (new CalculadoraFinanciacionVenta(new CalculadoraImportesVenta))->calcular(
            '1000',
            3,
            '2026-07-20',
            TipoInteresVenta::TOTAL,
            '10'
        );

        self::assertSame('100.00', $resultado['interes']);
        self::assertSame('1100.00', $resultado['total']);
        self::assertSame(3, count($resultado['cuotas']));
        self::assertSame('366.66', $resultado['cuotas'][2]['monto']);
        self::assertSame('2026-09-20', $resultado['cuotas'][2]['vencimiento']);
    }

    public function test_calcula_interes_mensual_por_cantidad_de_periodos(): void
    {
        $resultado = (new CalculadoraFinanciacionVenta(new CalculadoraImportesVenta))->calcular(
            '1000',
            3,
            '2026-07-20',
            TipoInteresVenta::MENSUAL,
            '3'
        );

        self::assertSame('90.00', $resultado['interes']);
        self::assertSame('1090.00', $resultado['total']);
        self::assertSame('PENDIENTE', $resultado['cuotas'][0]['estado']);
        self::assertSame($resultado['cuotas'][0]['monto'], $resultado['cuotas'][0]['saldo_pendiente']);
    }

    public function test_calcula_el_caso_de_interes_total_con_cuotas_mensuales(): void
    {
        $resultado = (new CalculadoraFinanciacionVenta(new CalculadoraImportesVenta))->calcular(
            '3750',
            3,
            '2026-08-01',
            TipoInteresVenta::TOTAL,
            '10',
            'INTERVALO',
            1,
            'MESES'
        );

        self::assertSame('375.00', $resultado['interes']);
        self::assertSame('4125.00', $resultado['total']);
        self::assertSame(['1375.00', '1375.00', '1375.00'], array_column($resultado['cuotas'], 'monto'));
        self::assertSame(['2026-08-01', '2026-09-01', '2026-10-01'], array_column($resultado['cuotas'], 'vencimiento'));
    }

    public function test_genera_vencimientos_cada_siete_dias(): void
    {
        $resultado = (new CalculadoraFinanciacionVenta(new CalculadoraImportesVenta))->calcular(
            '4000',
            4,
            '2026-07-22',
            TipoInteresVenta::TOTAL,
            '0',
            'INTERVALO',
            7,
            'DIAS'
        );

        self::assertSame(
            ['2026-07-22', '2026-07-29', '2026-08-05', '2026-08-12'],
            array_column($resultado['cuotas'], 'vencimiento')
        );
    }

    public function test_ajusta_el_dia_fijo_al_ultimo_dia_valido_del_mes(): void
    {
        $resultado = (new CalculadoraFinanciacionVenta(new CalculadoraImportesVenta))->calcular(
            '3000',
            3,
            '2027-01-31',
            TipoInteresVenta::TOTAL,
            '0',
            'DIA_FIJO',
            1,
            'MESES',
            31
        );

        self::assertSame(
            ['2027-01-31', '2027-02-28', '2027-03-31'],
            array_column($resultado['cuotas'], 'vencimiento')
        );
    }
}
