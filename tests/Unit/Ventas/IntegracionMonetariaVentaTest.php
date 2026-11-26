<?php

declare(strict_types=1);

namespace Tests\Unit\Ventas;

use PHPUnit\Framework\TestCase;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Ventas\Application\ConfirmarVenta;
use Ventas\Ventas\Application\ConsultarVentas;
use Ventas\Ventas\Application\ObtenerComprobanteVenta;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\ConfiguracionVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\FormularioVentaRepository;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraFinanciacionVenta;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class IntegracionMonetariaVentaTest extends TestCase
{
    public function test_calcula_subtotal_descuento_y_total_con_strings_decimales(): void
    {
        $calculadora = new CalculadoraImportesVenta;
        $subtotal = $calculadora->subtotal('3', '0.10000000', '10', 8);
        $total = $calculadora->totalCarrito([
            ['cantidad' => '3', 'precio_unit' => '0.10000000', 'descuento' => '10'],
            ['cantidad' => '2', 'precio_unit' => '1.25000000', 'descuento' => '0'],
        ], 8);

        self::assertSame('0.27000000', $subtotal);
        self::assertSame('2.77000000', $total);
        self::assertSame('10', $calculadora->normalizarPorcentaje('10'));
    }

    public function test_respeta_cero_y_ocho_decimales_en_presentacion(): void
    {
        $formateador = new FormateadorMoneda($this->createMock(MonedaRepository::class));
        $jpy = $this->contexto(2, 'JPY', 'Yen japones', '¥', 0, '.', ',', 'antes');
        $btc = $this->contexto(3, 'BTC', 'Bitcoin', 'BTC', 8, '.', ',', 'antes');

        self::assertSame('¥ 1,235', $formateador->formatearContexto('1234.5', $jpy));
        self::assertSame('BTC 0.12345679', $formateador->formatearContexto('0.123456789', $btc));
    }

    public function test_consulta_formatea_cada_venta_con_su_snapshot_sin_sumar_monedas(): void
    {
        $repository = $this->createMock(VentaRepository::class);
        $repository->expects(self::once())->method('consultar')->willReturn([
            'items' => [
                $this->ventaPersistida('ARS', '$', 2, ',', '.', '10000.00'),
                $this->ventaPersistida('USD', 'US$', 2, '.', ',', '10.00'),
            ],
            'total' => 2,
        ]);
        $casoUso = new ConsultarVentas(
            $repository,
            new FormateadorMoneda($this->createMock(MonedaRepository::class))
        );
        $resultado = $casoUso->ejecutar([]);

        self::assertSame('$ 10.000,00', $resultado['items'][0]['total_formateado']);
        self::assertSame('US$ 10.00', $resultado['items'][1]['total_formateado']);
        self::assertArrayNotHasKey('total_monetario', $resultado);
    }

    public function test_detalle_usa_el_snapshot_historico_para_items_pagos_y_cuotas(): void
    {
        $repository = $this->createMock(VentaRepository::class);
        $venta = $this->ventaPersistida('USD', 'US$', 2, '.', ',', '10.00');
        $venta['importe_financiado'] = '10.00';
        $venta['importe_interes'] = '1.00';
        $venta['saldo_inicial'] = '11.00';
        $venta['cuotas_financiacion'] = [['monto' => '11.00', 'saldo_pendiente' => '11.00']];
        $repository->method('obtenerComprobante')->willReturn([
            'venta' => $venta,
            'items' => [['precio_unit' => '10.00', 'costo_unit' => '5.00', 'subtotal' => '10.00']],
            'pagos' => [['importe' => '4.00', 'importe_aplicado' => '4.00', 'saldo_favor' => '0.00']],
        ]);
        $casoUso = new ObtenerComprobanteVenta(
            $repository,
            new FormateadorMoneda($this->createMock(MonedaRepository::class))
        );
        $resultado = $casoUso->ejecutar(1);

        self::assertSame('US$ 10.00', $resultado['venta']['total_formateado']);
        self::assertSame('US$ 10.00', $resultado['items'][0]['precio_unit_formateado']);
        self::assertSame('US$ 4.00', $resultado['pagos'][0]['importe_formateado']);
        self::assertSame('US$ 11.00', $resultado['venta']['cuotas_financiacion'][0]['monto_formateado']);
    }

    public function test_NuevaVenta_recalcula_total_y_entrega_snapshot_completo_al_repositorio(): void
    {
        $monedaRepository = $this->createMock(MonedaRepository::class);
        $monedaRepository->expects(self::once())->method('obtenerPrincipal')->willReturn($this->monedaUsd());
        $ventaRepository = $this->createMock(VentaRepository::class);
        $ventaRepository->expects(self::once())->method('confirmarVenta')->with(
            1,
            2,
            self::isType('array'),
            true,
            self::callback(static function (array $condiciones): bool {
                $contexto = $condiciones['contexto_monetario'] ?? null;

                return $contexto instanceof ContextoMonetario
                    && $contexto->codigo() === 'USD'
                    && ($condiciones['financiacion']['capital'] ?? '') === '0.30';
            })
        )->willReturn(['ok' => true, 'id_venta' => 77, 'error' => '']);
        $carrito = $this->createMock(CarritoVentaRepository::class);
        $carrito->method('obtener')->willReturn([
            ['cantidad' => '3', 'precio_unit' => '0.10', 'descuento' => '0'],
        ]);
        $carrito->expects(self::once())->method('guardar')->with([]);
        $formulario = $this->createMock(FormularioVentaRepository::class);
        $formulario->expects(self::once())->method('guardar')->with([]);
        $configuracion = $this->configuracionVenta();
        $calculadora = new CalculadoraImportesVenta;
        $casoUso = new ConfirmarVenta(
            $ventaRepository,
            $carrito,
            $formulario,
            $configuracion,
            new CalculadoraFinanciacionVenta($calculadora),
            $calculadora,
            new ObtenerContextoMonedaPrincipal($monedaRepository)
        );
        $resultado = $casoUso->ejecutar($this->datosConfirmacion(2, 'USD'));

        self::assertTrue($resultado['ok']);
        self::assertSame(77, $resultado['id_venta']);
    }

    public function test_rechaza_la_confirmacion_si_cambio_la_moneda_principal_y_conserva_carrito(): void
    {
        $monedaRepository = $this->createMock(MonedaRepository::class);
        $monedaRepository->method('obtenerPrincipal')->willReturn($this->monedaUsd());
        $ventaRepository = $this->createMock(VentaRepository::class);
        $ventaRepository->expects(self::never())->method('confirmarVenta');
        $carrito = $this->createMock(CarritoVentaRepository::class);
        $carrito->method('obtener')->willReturn([
            ['cantidad' => '1', 'precio_unit' => '10.00', 'descuento' => '0'],
        ]);
        $carrito->expects(self::never())->method('guardar');
        $calculadora = new CalculadoraImportesVenta;
        $casoUso = new ConfirmarVenta(
            $ventaRepository,
            $carrito,
            $this->createMock(FormularioVentaRepository::class),
            $this->configuracionVenta(),
            new CalculadoraFinanciacionVenta($calculadora),
            $calculadora,
            new ObtenerContextoMonedaPrincipal($monedaRepository)
        );
        $resultado = $casoUso->ejecutar($this->datosConfirmacion(1, 'ARS'));

        self::assertFalse($resultado['ok']);
        self::assertStringContainsString('moneda principal cambio', $resultado['error']);
    }

    private function configuracionVenta(): ConfiguracionVentaRepository
    {
        $repository = $this->createMock(ConfiguracionVentaRepository::class);
        $repository->method('controlarStockVentas')->willReturn(true);
        $repository->method('configuracionFinanciacion')->willReturn([
            'interes' => '0',
            'tipo_interes' => 'TOTAL',
            'cuotas_maximas' => 12,
            'aviso_vencimiento_dias' => 3,
        ]);

        return $repository;
    }

    /** @return array<string, mixed> */
    private function datosConfirmacion(int $monedaId, string $codigo): array
    {
        $datos = [
            'id_cliente' => 1,
            'id_usuario' => 2,
            'tipo_comprobante' => 97,
            'plan_pago' => 'CONTADO',
            'medio_pago' => 'EFECTIVO',
            'moneda_id' => $monedaId,
            'moneda_codigo' => $codigo,
        ];

        return $datos;
    }

    private function monedaUsd(): Moneda
    {
        $moneda = new Moneda(2, 'Dolar estadounidense', 'USD', 'US$', 2, '.', ',', 'antes', '1000', true, true);

        return $moneda;
    }

    private function contexto(
        int $id,
        string $codigo,
        string $nombre,
        string $simbolo,
        int $decimales,
        string $separadorDecimal,
        string $separadorMiles,
        string $posicion
    ): ContextoMonetario {
        $contexto = new ContextoMonetario(
            $id,
            $codigo,
            $nombre,
            $simbolo,
            $decimales,
            $separadorDecimal,
            $separadorMiles,
            $posicion
        );

        return $contexto;
    }

    /** @return array<string, mixed> */
    private function ventaPersistida(
        string $codigo,
        string $simbolo,
        int $decimales,
        string $separadorDecimal,
        string $separadorMiles,
        string $total
    ): array {
        $venta = [
            'id' => 1,
            'fecha' => '2026-08-09',
            'tipo_comprobante' => 97,
            'plan_pago' => 'CONTADO',
            'total' => $total,
            'moneda_id' => $codigo === 'ARS' ? 1 : 2,
            'moneda_codigo' => $codigo,
            'moneda_nombre' => $codigo,
            'moneda_simbolo' => $simbolo,
            'moneda_decimales' => $decimales,
            'moneda_separador_decimal' => $separadorDecimal,
            'moneda_separador_miles' => $separadorMiles,
            'moneda_posicion_simbolo' => 'antes',
        ];

        return $venta;
    }
}
