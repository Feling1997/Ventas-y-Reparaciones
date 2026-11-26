<?php

declare(strict_types=1);

namespace Tests\Unit\Presupuestos;

use PHPUnit\Framework\TestCase;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Application\CrearPresupuestoDesdeCarrito;
use Ventas\Presupuestos\Application\ListarPresupuestosVista;
use Ventas\Presupuestos\Domain\Entidades\DetallePresupuesto;
use Ventas\Presupuestos\Domain\Entidades\Presupuesto;
use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class IntegracionMonetariaPresupuestoTest extends TestCase
{
    public function test_calcula_subtotal_descuento_y_total_con_strings_decimales(): void
    {
        $calculadora = new CalculadoraImportesVenta;
        $items = [
            ['cantidad' => '3', 'precio_unit' => '0.33333333', 'descuento' => '10'],
            ['cantidad' => '2', 'precio_unit' => '1.00000001', 'descuento' => '0'],
        ];

        self::assertSame('0.89999999', $calculadora->subtotal('3', '0.33333333', '10', 8));
        self::assertSame('2.90000001', $calculadora->totalCarrito($items, 8));
        self::assertSame('100', $calculadora->normalizarPorcentaje('100'));
    }

    public function test_formatea_jpy_tres_y_ocho_decimales_desde_el_contexto(): void
    {
        $formateador = new FormateadorMoneda($this->createMock(MonedaRepository::class));

        self::assertSame('¥ 1.235', $formateador->formatearContexto('1234.6', $this->contexto('JPY', '¥', 0)));
        self::assertSame('¤ 1.234,568', $formateador->formatearContexto('1234.5678', $this->contexto('TST', '¤', 3)));
        self::assertSame('¤ 1.234,56789012', $formateador->formatearContexto('1234.56789012', $this->contexto('BTC', '¤', 8)));
    }

    public function test_presupuesto_y_detalle_conservan_importes_como_strings_y_contexto(): void
    {
        $contexto = $this->contexto('USD', 'US$', 2);
        $presupuesto = new Presupuesto(10, '2026-08-09 10:00:00', '25.30', 'Cliente', 'sistema', $contexto);
        $detalle = new DetallePresupuesto(1, 10, 3, 'Producto', '2.000', '12.65', '0', '25.30');

        self::assertSame('25.30', $presupuesto->total());
        self::assertSame('USD', $presupuesto->contextoMonetario()->codigo());
        self::assertSame('12.65', $detalle->precioUnit());
        self::assertSame('25.30', $detalle->subtotal());
    }

    public function test_creacion_pasa_contexto_principal_y_no_convierte_el_precio_operativo(): void
    {
        $monedaRepository = $this->createMock(MonedaRepository::class);
        $monedaRepository->expects(self::once())->method('obtenerPrincipal')->willReturn($this->monedaUsd());
        $presupuestoRepository = $this->createMock(PresupuestoRepository::class);
        $presupuestoRepository->expects(self::once())
            ->method('crear')
            ->with(
                1,
                2,
                self::callback(static fn (array $items): bool => $items[0]['precio_unit'] === '10.00'),
                self::callback(static fn (array $condiciones): bool =>
                    $condiciones['contexto_monetario'] instanceof ContextoMonetario
                    && $condiciones['contexto_monetario']->codigo() === 'USD'
                )
            )
            ->willReturn(['ok' => true, 'id_presupuesto' => 50, 'error' => '']);
        $carrito = $this->createMock(CarritoVentaRepository::class);
        $carrito->expects(self::once())->method('obtener')->willReturn([
            ['id_producto' => 1, 'nombre' => 'Producto', 'cantidad' => '1', 'precio_unit' => '10.00', 'descuento' => '0'],
        ]);
        $carrito->expects(self::once())->method('guardar')->with([]);
        $casoUso = new CrearPresupuestoDesdeCarrito(
            $presupuestoRepository,
            $carrito,
            new ObtenerContextoMonedaPrincipal($monedaRepository)
        );

        $resultado = $casoUso->ejecutar(1, 2, ['moneda_id' => 2, 'moneda_codigo' => 'USD']);

        self::assertTrue($resultado['ok']);
        self::assertSame(50, $resultado['id_presupuesto']);
    }

    public function test_cambio_concurrente_rechaza_sin_persistir_ni_vaciar_carrito(): void
    {
        $monedaRepository = $this->createMock(MonedaRepository::class);
        $monedaRepository->method('obtenerPrincipal')->willReturn($this->monedaUsd());
        $presupuestoRepository = $this->createMock(PresupuestoRepository::class);
        $presupuestoRepository->expects(self::never())->method('crear');
        $carrito = $this->createMock(CarritoVentaRepository::class);
        $carrito->method('obtener')->willReturn([
            ['id_producto' => 1, 'nombre' => 'Producto', 'cantidad' => '1', 'precio_unit' => '10', 'descuento' => '0'],
        ]);
        $carrito->expects(self::never())->method('guardar');
        $casoUso = new CrearPresupuestoDesdeCarrito(
            $presupuestoRepository,
            $carrito,
            new ObtenerContextoMonedaPrincipal($monedaRepository)
        );

        $resultado = $casoUso->ejecutar(1, 2, ['moneda_id' => 1, 'moneda_codigo' => 'ARS']);

        self::assertFalse($resultado['ok']);
        self::assertStringContainsString('moneda principal cambió', $resultado['error']);
    }

    public function test_listado_formatea_cada_fila_con_su_snapshot_sin_agregado_multimoneda(): void
    {
        $repository = $this->createMock(PresupuestoRepository::class);
        $repository->method('listarParaVista')->willReturn([
            [...$this->contexto('ARS', '$', 2)->aDatosPersistencia(), 'id' => 1, 'subtotal' => '1000', 'descuento' => '0', 'total' => '1000'],
            [...$this->contexto('USD', 'US$', 2)->aDatosPersistencia(), 'id' => 2, 'subtotal' => '10', 'descuento' => '0', 'total' => '10'],
        ]);
        $formateador = new FormateadorMoneda($this->createMock(MonedaRepository::class));
        $casoUso = new ListarPresupuestosVista($repository, $formateador);

        $filas = $casoUso->ejecutar('', 'id', 'desc');

        self::assertSame('ARS', $filas[0]['moneda_codigo']);
        self::assertSame('$ 1.000,00', $filas[0]['total_formateado']);
        self::assertSame('USD', $filas[1]['moneda_codigo']);
        self::assertSame('US$ 10,00', $filas[1]['total_formateado']);
        self::assertArrayNotHasKey('total_general', $filas[0]);
    }

    private function monedaUsd(): Moneda
    {
        $moneda = new Moneda(2, 'Dólar estadounidense', 'USD', 'US$', 2, ',', '.', 'antes', '1000', true, true);

        return $moneda;
    }

    private function contexto(string $codigo, string $simbolo, int $decimales): ContextoMonetario
    {
        $contexto = new ContextoMonetario(1, $codigo, 'Moneda '.$codigo, $simbolo, $decimales, ',', '.', 'antes');

        return $contexto;
    }
}
