<?php

declare(strict_types=1);

namespace Tests\Unit\CuentasCorrientes;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ventas\CuentasCorrientes\Domain\Servicios\CalculadoraPagoCuentaCorriente;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class IntegracionMonetariaCuentaCorrienteTest extends TestCase
{
    #[DataProvider('pagos')]
    public function test_distribuye_pago_sin_perder_precision(
        string $monto,
        string $pagado,
        string $saldoCuenta,
        string $recibido,
        string $aplicado,
        string $pendiente,
        string $favor,
        string $estado
    ): void {
        $resultado = (new CalculadoraPagoCuentaCorriente)->distribuir(
            $monto,
            $pagado,
            $saldoCuenta,
            $recibido
        );

        self::assertSame($aplicado, $resultado['aplicado']);
        self::assertSame($pendiente, $resultado['saldo_pendiente']);
        self::assertSame($favor, $resultado['saldo_favor']);
        self::assertSame($estado, $resultado['estado_cuota']);
    }

    /** @return array<string, array<int, string>> */
    public static function pagos(): array
    {
        return [
            'parcial ARS' => ['100', '0', '100', '30', '30', '70.000000000000000000000000000000', '0.000000000000000000000000000000', 'PARCIAL'],
            'total USD' => ['100', '0', '100', '100', '100', '0.000000000000000000000000000000', '0.000000000000000000000000000000', 'PAGADA'],
            'excedente USD' => ['100', '0', '100', '150', '100.000000000000000000000000000000', '0.000000000000000000000000000000', '50.000000000000000000000000000000', 'PAGADA'],
            'segundo pago parcial' => ['100', '30', '70', '20', '20', '50.000000000000000000000000000000', '0.000000000000000000000000000000', 'PARCIAL'],
            'ocho decimales' => ['0.12345678', '0', '0.12345678', '0.00000001', '0.00000001', '0.123456770000000000000000000000', '0.000000000000000000000000000000', 'PARCIAL'],
            'excedente ocho decimales' => ['0.12345678', '0', '0.12345678', '0.22345678', '0.123456780000000000000000000000', '0.000000000000000000000000000000', '0.100000000000000000000000000000', 'PAGADA'],
        ];
    }

    public function test_pago_excedente_no_se_aplica_a_otra_cuota(): void
    {
        $resultado = (new CalculadoraPagoCuentaCorriente)->distribuir('100', '0', '200', '150');

        self::assertSame('100.000000000000000000000000000000', $resultado['aplicado']);
        self::assertSame('100.000000000000000000000000000000', $resultado['saldo_nuevo']);
        self::assertSame('50.000000000000000000000000000000', $resultado['saldo_favor']);
    }

    public function test_contexto_ars_historico_se_formatea_sin_consultar_principal(): void
    {
        $resultado = $this->formateador()->formatearContexto('1234.56', $this->contexto('ARS', '$', 2));

        self::assertSame('$ 1.234,56', $resultado);
    }

    public function test_contexto_usd_historico_se_formatea_sin_consultar_principal(): void
    {
        $resultado = $this->formateador()->formatearContexto('1234.56', $this->contexto('USD', 'US$', 2));

        self::assertSame('US$ 1.234,56', $resultado);
    }

    public function test_jpy_respeta_cero_decimales(): void
    {
        $resultado = $this->formateador()->formatearContexto('1234.6', $this->contexto('JPY', '¥', 0));

        self::assertSame('¥ 1.235', $resultado);
    }

    public function test_moneda_de_ocho_decimales_conserva_formato(): void
    {
        $resultado = $this->formateador()->formatearContexto('0.123456789', $this->contexto('BTC', 'BTC', 8));

        self::assertSame('BTC 0,12345679', $resultado);
    }

    public function test_contextos_de_distintas_monedas_no_se_mezclan(): void
    {
        $ars = $this->contexto('ARS', '$', 2);
        $usd = $this->contexto('USD', 'US$', 2);

        self::assertNotSame($ars->codigo(), $usd->codigo());
        self::assertSame('$ 20.000,00', $this->formateador()->formatearContexto('20000', $ars));
        self::assertSame('US$ 15,00', $this->formateador()->formatearContexto('15', $usd));
    }

    #[DataProvider('formatosHistoricos')]
    public function test_formatea_importes_historicos_segun_cada_snapshot(
        string $codigo,
        string $simbolo,
        int $decimales,
        string $importe,
        string $esperado
    ): void {
        $resultado = $this->formateador()->formatearContexto(
            $importe,
            $this->contexto($codigo, $simbolo, $decimales)
        );

        self::assertSame($esperado, $resultado);
    }

    /** @return array<string, array{0: string, 1: string, 2: int, 3: string, 4: string}> */
    public static function formatosHistoricos(): array
    {
        return [
            'ARS cero' => ['ARS', '$', 2, '0', '$ 0,00'],
            'ARS miles' => ['ARS', '$', 2, '125000', '$ 125.000,00'],
            'USD centavos' => ['USD', 'US$', 2, '10.5', 'US$ 10,50'],
            'USD negativo' => ['USD', 'US$', 2, '-1.5', 'US$ -1,50'],
            'BRL' => ['BRL', 'R$', 2, '1234.56', 'R$ 1.234,56'],
            'PYG' => ['PYG', '₲', 0, '1234.4', '₲ 1.234'],
            'EUR' => ['EUR', '€', 2, '999.99', '€ 999,99'],
            'JPY redondeo' => ['JPY', '¥', 0, '99.5', '¥ 100'],
            'tres decimales' => ['TST', '¤', 3, '1.2345', '¤ 1,235'],
            'ocho decimales' => ['BTC', 'BTC', 8, '0.00000001', 'BTC 0,00000001'],
            'ocho decimales redondeados' => ['ETH', 'ETH', 8, '1.234567895', 'ETH 1,23456790'],
        ];
    }

    private function formateador(): FormateadorMoneda
    {
        $formateador = new FormateadorMoneda($this->createMock(MonedaRepository::class));

        return $formateador;
    }

    private function contexto(string $codigo, string $simbolo, int $decimales): ContextoMonetario
    {
        $contexto = new ContextoMonetario(1, $codigo, $codigo, $simbolo, $decimales, ',', '.', 'antes');

        return $contexto;
    }
}
