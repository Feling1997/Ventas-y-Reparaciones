<?php

declare(strict_types=1);

namespace Tests\Feature\Comprobantes;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Configuracion\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Infrastructure\HtmlPdfPresupuestoRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\ConfiguracionVentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;
use Ventas\Ventas\Infrastructure\HtmlPdfComprobanteVentaRepository;

final class IntegracionMonetariaComprobantesTest extends TestCase
{
    #[DataProvider('documentosHistoricos')]
    public function test_documento_comercial_usa_su_snapshot_historico(
        string $tipo,
        string $codigo,
        string $simbolo,
        int $decimales,
        string $importe,
        string $esperado
    ): void {
        $contexto = $this->contexto($codigo, $simbolo, $decimales);
        $html = $tipo === 'venta'
            ? $this->generadorVenta()->renderizarTicket(
                $this->venta($contexto, $importe),
                $this->items($importe),
                false,
                false
            )
            : $this->generadorPresupuesto()->renderizarTicket(
                $this->presupuesto($contexto, $importe),
                $this->items($importe),
                false,
                false
            );

        self::assertStringContainsString($esperado, $html);
        self::assertStringContainsString('Moneda', $html);
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: int, 4: string, 5: string}> */
    public static function documentosHistoricos(): array
    {
        return [
            'ticket ARS' => ['venta', 'ARS', '$', 2, '1234.56', '$ 1.234,56'],
            'ticket USD' => ['venta', 'USD', 'US$', 2, '1234.56', 'US$ 1.234,56'],
            'ticket JPY' => ['venta', 'JPY', '¥', 0, '1234.6', '¥ 1.235'],
            'ticket tres decimales' => ['venta', 'TST', '¤', 3, '1234.567', '¤ 1.234,567'],
            'ticket ocho decimales' => ['venta', 'BTC', 'BTC', 8, '1.23456789', 'BTC 1,23456789'],
            'presupuesto ARS' => ['presupuesto', 'ARS', '$', 2, '1234.56', '$ 1.234,56'],
            'presupuesto USD' => ['presupuesto', 'USD', 'US$', 2, '1234.56', 'US$ 1.234,56'],
            'presupuesto JPY' => ['presupuesto', 'JPY', '¥', 0, '1234.6', '¥ 1.235'],
            'presupuesto tres decimales' => ['presupuesto', 'TST', '¤', 3, '1234.567', '¤ 1.234,567'],
            'presupuesto ocho decimales' => ['presupuesto', 'BTC', 'BTC', 8, '1.23456789', 'BTC 1,23456789'],
        ];
    }

    public function test_ticket_no_consulta_moneda_principal(): void
    {
        $monedas = $this->createMock(MonedaRepository::class);
        $monedas->expects(self::never())->method('obtenerPrincipal');
        $generador = $this->generadorVenta($monedas);

        $html = $generador->renderizarTicket(
            $this->venta($this->contexto('USD', 'US$', 2), '10'),
            $this->items('10'),
            false,
            false
        );

        self::assertStringContainsString('US$ 10,00', $html);
    }

    public function test_presupuesto_no_consulta_moneda_principal(): void
    {
        $monedas = $this->createMock(MonedaRepository::class);
        $monedas->expects(self::never())->method('obtenerPrincipal');
        $generador = $this->generadorPresupuesto($monedas);

        $html = $generador->renderizarTicket(
            $this->presupuesto($this->contexto('USD', 'US$', 2), '10'),
            $this->items('10'),
            false,
            false
        );

        self::assertStringContainsString('US$ 10,00', $html);
    }

    public function test_html_y_pdf_de_venta_comparten_el_mismo_importe(): void
    {
        $generador = $this->generadorVenta();
        $venta = $this->venta($this->contexto('USD', 'US$', 2), '1250.50');
        $items = $this->items('1250.50');

        self::assertStringContainsString('US$ 1.250,50', $generador->renderizarTicket($venta, $items, false, false));
        self::assertStringContainsString('US$ 1.250,50', $generador->renderizarTicket($venta, $items, true, false));
    }

    public function test_html_y_pdf_de_presupuesto_comparten_el_mismo_importe(): void
    {
        $generador = $this->generadorPresupuesto();
        $presupuesto = $this->presupuesto($this->contexto('USD', 'US$', 2), '1250.50');
        $items = $this->items('1250.50');

        self::assertStringContainsString('US$ 1.250,50', $generador->renderizarTicket($presupuesto, $items, false, false));
        self::assertStringContainsString('US$ 1.250,50', $generador->renderizarTicket($presupuesto, $items, true, false));
    }

    public function test_porcentaje_no_recibe_formato_monetario(): void
    {
        $html = $this->generadorVenta()->renderizarTicket(
            $this->venta($this->contexto('USD', 'US$', 2), '90'),
            [['producto_nombre' => 'Producto', 'cantidad' => '1', 'precio_unit' => '100', 'descuento' => '10', 'subtotal' => '90']],
            false,
            false
        );

        self::assertStringContainsString('Desc. 10%', $html);
        self::assertStringNotContainsString('US$ 10,00%', $html);
    }

    public function test_cantidad_no_recibe_formato_monetario(): void
    {
        $html = $this->generadorPresupuesto()->renderizarTicket(
            $this->presupuesto($this->contexto('USD', 'US$', 2), '20'),
            [['producto_nombre' => 'Producto', 'cantidad' => '2', 'precio_unit' => '10', 'descuento' => '0', 'subtotal' => '20']],
            false,
            false
        );

        self::assertStringContainsString("2 x <span class='money'>US$ 10,00</span>", $html);
    }

    public function test_simbolo_despues_funciona(): void
    {
        $contexto = new ContextoMonetario(1, 'CHF', 'Franco', 'CHF', 2, ',', '.', 'despues');
        $formateado = $this->formateador()->formatearContexto('1234.56', $contexto);

        self::assertSame('1.234,56 CHF', $formateado);
    }

    public function test_simbolo_personalizado_funciona(): void
    {
        self::assertSame('U$S 10,00', $this->formateador()->formatearContexto('10', $this->contexto('USD', 'U$S', 2)));
    }

    public function test_separadores_dinamicos_funcionan(): void
    {
        $contexto = new ContextoMonetario(1, 'USD', 'Dolar', 'US$', 2, '.', ',', 'antes');

        self::assertSame('US$ 1,234.56', $this->formateador()->formatearContexto('1234.56', $contexto));
    }

    public function test_ticket_58_mantiene_importes_unidos(): void
    {
        $html = $this->generadorVenta(formato: '58')->renderizarTicket(
            $this->venta($this->contexto('USD', 'US$', 2), '1234.56'),
            $this->items('1234.56'),
            false,
            false
        );

        self::assertStringContainsString('width: 58mm', $html);
        self::assertStringContainsString('white-space: nowrap', $html);
    }

    public function test_ticket_80_conserva_formato_configurado(): void
    {
        $html = $this->generadorVenta(formato: '80')->renderizarTicket(
            $this->venta($this->contexto('USD', 'US$', 2), '10'),
            $this->items('10'),
            false,
            false
        );

        self::assertStringContainsString('width: 80mm', $html);
    }

    public function test_a4_conserva_ancho_util(): void
    {
        $html = $this->generadorPresupuesto(formato: 'a4')->renderizarTicket(
            $this->presupuesto($this->contexto('USD', 'US$', 2), '10'),
            $this->items('10'),
            false,
            false
        );

        self::assertStringContainsString('width: 190mm', $html);
        self::assertStringContainsString('@page { size: A4 portrait', $html);
    }

    public function test_no_hay_moneda_principal_hardcodeada_en_generadores(): void
    {
        $venta = file_get_contents(base_path('src/Ventas/Infrastructure/HtmlPdfComprobanteVentaRepository.php'));
        $presupuesto = file_get_contents(base_path('src/Presupuestos/Infrastructure/HtmlPdfPresupuestoRepository.php'));

        self::assertStringNotContainsString("currency: 'ARS'", (string) $venta.(string) $presupuesto);
        self::assertStringNotContainsString('obtenerPrincipal(', (string) $venta.(string) $presupuesto);
    }

    public function test_no_hay_dos_decimales_fijos_en_javascript_de_impresion(): void
    {
        $directa = file_get_contents(base_path('src/Core/UI/Views/components/impresion-directa.blade.php'));
        $flotante = file_get_contents(base_path('src/Core/UI/Views/components/comprobante-flotante.blade.php'));

        self::assertStringNotContainsString('toFixed(2)', (string) $directa.(string) $flotante);
        self::assertStringNotContainsString('Intl.NumberFormat', (string) $directa.(string) $flotante);
    }

    public function test_recibo_presenta_todos_los_importes_ya_formateados(): void
    {
        $html = view('cuentas-corrientes::recibo', [
            'existe' => true,
            'empresa' => [],
            'medidas' => (new FormatoImpresionComprobante)->medidas('58'),
            'recibo' => [
                'id' => 1,
                'id_pago' => 1,
                'fecha' => '2026-08-15',
                'cliente_nombre' => 'Cliente',
                'id_venta' => 1,
                'forma_pago_nombre' => 'Efectivo',
                'usuario_nombre' => 'sistema',
                'observacion' => '',
                'monto' => '30',
                'monto_formateado' => 'US$ 30,00',
                'monto_aplicado_formateado' => 'US$ 25,00',
                'saldo_anterior_formateado' => 'US$ 100,00',
                'saldo_nuevo_formateado' => 'US$ 75,00',
                'saldo_favor_generado' => '5',
                'saldo_favor_generado_formateado' => 'US$ 5,00',
            ],
        ])->render();

        self::assertStringContainsString('US$ 30,00', $html);
        self::assertStringContainsString('US$ 25,00', $html);
        self::assertStringContainsString('US$ 100,00', $html);
        self::assertStringContainsString('US$ 75,00', $html);
        self::assertStringContainsString('US$ 5,00', $html);
    }

    public function test_venta_y_presupuesto_reutilizan_encabezado_comercial(): void
    {
        $contexto = $this->contexto('ARS', '$', 2);
        $venta = $this->generadorVenta()->renderizarTicket($this->venta($contexto, '10'), $this->items('10'), false, false);
        $presupuesto = $this->generadorPresupuesto()->renderizarTicket($this->presupuesto($contexto, '10'), $this->items('10'), false, false);

        self::assertStringContainsString('encabezado-comercio-ventas', $venta);
        self::assertStringContainsString('encabezado-comercio-ventas', $presupuesto);
    }

    private function generadorVenta(?MonedaRepository $monedas = null, string $formato = '80'): HtmlPdfComprobanteVentaRepository
    {
        $configuracion = $this->createMock(ConfiguracionVentaRepository::class);
        $configuracion->method('configuracionFiscal')->willReturn(['empresa' => ['formato_impresion_ticket' => $formato]]);
        $generador = new HtmlPdfComprobanteVentaRepository(
            $configuracion,
            new FormatoImpresionComprobante,
            $this->formateador($monedas),
            new CalculadoraImportesVenta
        );

        return $generador;
    }

    private function generadorPresupuesto(?MonedaRepository $monedas = null, string $formato = '80'): HtmlPdfPresupuestoRepository
    {
        $configuracion = $this->createMock(ConfiguracionRepository::class);
        $configuracion->method('obtenerFiscal')->willReturn(['empresa' => ['formato_impresion_ticket' => $formato]]);
        $generador = new HtmlPdfPresupuestoRepository(
            $configuracion,
            new FormatoImpresionComprobante,
            $this->formateador($monedas)
        );

        return $generador;
    }

    private function formateador(?MonedaRepository $monedas = null): FormateadorMoneda
    {
        $formateador = new FormateadorMoneda($monedas ?? $this->createMock(MonedaRepository::class));

        return $formateador;
    }

    private function contexto(string $codigo, string $simbolo, int $decimales): ContextoMonetario
    {
        $contexto = new ContextoMonetario(1, $codigo, $codigo, $simbolo, $decimales, ',', '.', 'antes');

        return $contexto;
    }

    /** @return array<string, mixed> */
    private function venta(ContextoMonetario $contexto, string $total): array
    {
        $venta = [
            ...$contexto->aDatosPersistencia(),
            'id' => 1,
            'fecha' => '2026-08-15',
            'cliente_nombre' => 'Cliente',
            'tipo_documento' => 'DNI',
            'cliente_documento' => '1',
            'total' => $total,
            'plan_pago' => 'CONTADO',
            'forma_pago_nombre' => 'Efectivo',
            'tipo_comprobante' => 97,
            'pago_importe' => $total,
            'pago_saldo' => '0',
            'importe_interes' => '0',
        ];

        return $venta;
    }

    /** @return array<string, mixed> */
    private function presupuesto(ContextoMonetario $contexto, string $total): array
    {
        $presupuesto = [
            ...$contexto->aDatosPersistencia(),
            'id' => 1,
            'fecha' => '2026-08-15',
            'cliente_nombre' => 'Cliente',
            'usuario_nombre' => 'sistema',
            'total' => $total,
            'plan_pago' => 'CONTADO',
            'forma_pago_nombre' => 'Efectivo',
        ];

        return $presupuesto;
    }

    /** @return array<int, array<string, string>> */
    private function items(string $importe): array
    {
        $items = [[
            'producto_nombre' => 'Producto',
            'cantidad' => '1',
            'precio_unit' => $importe,
            'descuento' => '0',
            'subtotal' => $importe,
        ]];

        return $items;
    }
}
