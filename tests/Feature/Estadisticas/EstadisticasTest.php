<?php

declare(strict_types=1);

namespace Tests\Feature\Estadisticas;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Ventas\Estadisticas\Application\ConsultarEstadisticas;
use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;
use Ventas\Estadisticas\Infrastructure\MySQLEstadisticasRepository;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

/** Las ventas de prueba van en enero de 2001: así no se mezclan con datos reales o de ejemplo (datos:ejemplo carga los últimos 12 meses). */
final class EstadisticasTest extends TestCase
{
    use DatabaseTransactions;

    public function test_periodos_son_deterministas_y_el_anterior_tiene_igual_duracion(): void
    {
        $ahora = new \DateTimeImmutable('2026-08-29 15:30:00');
        $periodo = PeriodoEstadisticas::desdeFiltros(['periodo' => 'ultimos_7_dias'], $ahora);
        $anterior = $periodo->anterior();

        self::assertSame('2026-08-23', $periodo->desde());
        self::assertSame('2026-08-29', $periodo->hasta());
        self::assertSame(7, $periodo->cantidadDias());
        self::assertSame('2026-08-16', $anterior->desde());
        self::assertSame('2026-08-22', $anterior->hasta());
    }

    public function test_resumen_no_suma_ars_y_usd_y_usa_costos_historicos(): void
    {
        $fixture = $this->crearFixtureComercial();
        $repository = new MySQLEstadisticasRepository(DB::connection()->getPdo());
        $caso = new ConsultarEstadisticas(
            $repository,
            new FormateadorMoneda(new EloquentMonedaRepository)
        );
        $datos = $caso->ejecutar([
            'periodo' => 'personalizado',
            'desde' => '2001-01-01',
            'hasta' => '2001-01-31',
            'top' => 5,
        ]);
        $monedas = collect($datos['resumen']['monedas'])->keyBy('codigo');

        self::assertSame(3, $datos['resumen']['ventas']);
        self::assertSame(2, $datos['resumen']['clientes']);
        self::assertSame('5', rtrim(rtrim($datos['resumen']['unidades'], '0'), '.'));
        self::assertCount(2, $monedas);
        self::assertSame('$ 300,00', $monedas['ARS']['facturacion']);
        self::assertSame('US$ 10,00', $monedas['USD']['facturacion']);
        self::assertSame('$ 160,00', $monedas['ARS']['ganancia']);
        self::assertSame('US$ 6,00', $monedas['USD']['ganancia']);
        self::assertArrayNotHasKey('facturacion', $datos['resumen']);
        self::assertSame($fixture['producto_uno'], (int) $datos['productos_top'][0]['id']);

        $evolucionHoraria = $repository->evolucionVentas(
            PeriodoEstadisticas::desdeFiltros([
                'periodo' => 'personalizado',
                'desde' => '2001-01-10',
                'hasta' => '2001-01-10',
            ])
        );

        self::assertCount(1, $evolucionHoraria);
        self::assertSame('10:00', $evolucionHoraria[0]['etiqueta']);
    }

    public function test_periodo_vacio_no_divide_por_cero_y_ajax_devuelve_solo_el_panel(): void
    {
        $repository = new MySQLEstadisticasRepository(DB::connection()->getPdo());
        $caso = new ConsultarEstadisticas(
            $repository,
            new FormateadorMoneda(new EloquentMonedaRepository)
        );
        $datos = $caso->ejecutar([
            'periodo' => 'personalizado',
            'desde' => '1990-01-01',
            'hasta' => '1990-01-02',
        ]);

        self::assertSame(0, $datos['resumen']['ventas']);
        self::assertSame([], $datos['resumen']['monedas']);
        self::assertSame('igual', $datos['resumen']['comparacion_ventas']['direccion']);

        // UI-016: la pantalla es Livewire; al cambiar el período se vuelve a dibujar el panel sin recargar.
        \Livewire\Livewire::withQueryParams(['periodo' => 'personalizado', 'desde' => '1990-01-01', 'hasta' => '1990-01-02'])
            ->test(\Ventas\Estadisticas\UI\Livewire\Estadisticas::class)
            ->assertSet('periodo', 'personalizado')
            ->assertSeeHtml('data-panel-estadisticas')
            ->assertSee('Sin ventas')
            ->set('hasta', '1989-12-31')
            ->assertSee('La fecha desde no puede ser posterior a la fecha hasta.')
            ->call('limpiar')
            ->assertSet('periodo', 'este_mes');
    }

    public function test_consultas_agregadas_cubren_rankings_formas_clientes_stock_y_cuentas(): void
    {
        $fixture = $this->crearFixtureComercial();
        // Lo más crítico de toda la base (la lista muestra 50 y puede haber datos reales o de ejemplo con alerta).
        DB::table('stock')->where('id', $fixture['stock_uno'])->update(['cantidad' => '0', 'stock_minimo' => '99999']);
        $this->crearCuentaControlada($fixture['cliente_uno']);
        $repository = new MySQLEstadisticasRepository(DB::connection()->getPdo());
        $periodo = PeriodoEstadisticas::desdeFiltros([
            'periodo' => 'personalizado',
            'desde' => '2001-01-01',
            'hasta' => '2001-01-31',
        ]);
        $formas = $repository->ventasPorFormaPago($periodo);
        $productos = $repository->productosMasVendidos($periodo, 5);
        $clientes = $repository->clientesMayorActividad($periodo, 10);
        $actividad = $repository->actividadTemporal($periodo);
        $criticos = $repository->stockCritico(50);
        $cuentas = $repository->situacionCuentasCorrientes();
        $totalControl = collect($cuentas['totales'])->firstWhere('moneda_codigo', 'XTS');

        self::assertNotEmpty($formas);
        self::assertSame(3, array_sum(array_map(static fn (array $fila): int => (int) $fila['ventas'], $formas)));
        self::assertSame($fixture['producto_uno'], (int) $productos[0]['id']);
        self::assertNotNull(collect($clientes)->firstWhere('id', $fixture['cliente_uno']));
        self::assertNotEmpty($actividad['dias']);
        self::assertNotEmpty($actividad['horas']);
        self::assertNotNull(collect($criticos)->firstWhere('id', $fixture['stock_uno']));
        self::assertNotNull($totalControl);
        self::assertSame(0, bccomp('33.333', (string) $totalControl['saldo'], 3));
    }

    public function test_ruta_esta_protegida_por_el_middleware_del_sistema(): void
    {
        $ruta = app('router')->getRoutes()->getByName('estadisticas.index');
        $middlewares = $ruta?->gatherMiddleware() ?? [];

        self::assertContains(\Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema::class, $middlewares);
        self::assertContains(\Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema::class, $middlewares);
    }

    /** @return array{producto_uno: int, producto_dos: int, stock_uno: int, cliente_uno: int} */
    private function crearFixtureComercial(): array
    {
        $sufijo = bin2hex(random_bytes(5));
        $idUsuario = (int) DB::table('usuarios')->insertGetId([
            'nombre' => 'Estadísticas',
            'usuario' => 'estadisticas_'.$sufijo,
            'clave' => password_hash('Temporal123', PASSWORD_DEFAULT),
            'rol' => 'ADMIN',
            'activo' => 1,
        ]);
        $idClienteUno = (int) DB::table('clientes')->insertGetId([
            'nombre' => 'Cliente Uno '.$sufijo,
            'apellido' => '',
            'tipo_documento' => 'DNI',
            'numero_documento' => '91'.$sufijo,
        ]);
        $idClienteDos = (int) DB::table('clientes')->insertGetId([
            'nombre' => 'Cliente Dos '.$sufijo,
            'apellido' => '',
            'tipo_documento' => 'DNI',
            'numero_documento' => '92'.$sufijo,
        ]);
        $idStockUno = $this->crearStock('Producto Uno '.$sufijo);
        $idStockDos = $this->crearStock('Producto Dos '.$sufijo);
        $idProductoUno = $this->crearProducto('Producto Uno '.$sufijo, 'E1'.$sufijo, $idStockUno);
        $idProductoDos = $this->crearProducto('Producto Dos '.$sufijo, 'E2'.$sufijo, $idStockDos);
        $ars = $this->contexto('ARS', 'Peso argentino', '$');
        $usd = $this->contexto('USD', 'Dólar estadounidense', 'US$');
        $ventaUno = $this->crearVenta($idClienteUno, $idUsuario, '2001-01-10 10:00:00', '100', $ars);
        $ventaDos = $this->crearVenta($idClienteUno, $idUsuario, '2001-01-11 11:00:00', '200', $ars);
        $ventaTres = $this->crearVenta($idClienteDos, $idUsuario, '2001-01-12 12:00:00', '10', $usd);
        $this->crearDetalle($ventaUno, $idProductoUno, '1', '100', '40', '100');
        $this->crearDetalle($ventaDos, $idProductoUno, '2', '100', '50', '200');
        $this->crearDetalle($ventaTres, $idProductoDos, '2', '5', '2', '10');

        return [
            'producto_uno' => $idProductoUno,
            'producto_dos' => $idProductoDos,
            'stock_uno' => $idStockUno,
            'cliente_uno' => $idClienteUno,
        ];
    }

    private function crearCuentaControlada(int $idCliente): void
    {
        $contexto = $this->contexto('XTS', 'Moneda de prueba', 'T$');
        $idCuenta = (int) DB::table('cuentas_corrientes')->insertGetId(array_merge([
            'id_cliente' => $idCliente,
            'concepto' => 'Cuenta estadística controlada',
            'importe_financiado' => '33.333',
            'importe_interes' => '0',
            'saldo_inicial' => '33.333',
            'total' => '33.333',
            'saldo' => '33.333',
            'fecha_inicio' => '2001-01-01',
            'estado' => 'ABIERTA',
        ], $contexto));
        DB::table('cuentas_corrientes_cuotas')->insert([
            'id_cuenta' => $idCuenta,
            'numero' => 1,
            'vencimiento' => '2020-01-01',
            'monto' => '33.333',
            'pagado' => '0',
            'saldo_pendiente' => '33.333',
            'estado' => 'PENDIENTE',
        ]);
    }

    private function crearStock(string $nombre): int
    {
        $id = (int) DB::table('stock')->insertGetId([
            'nombre' => $nombre,
            'unidad' => 'u',
            'tipo_stock' => 'propio',
            'cantidad' => '5',
            'stock_minimo' => '2',
            'stock_maximo' => '10',
            'precio_costo' => '2',
            'moneda_costo' => 'ARS',
            'costo_origen' => '2',
            'activo' => 1,
        ]);

        return $id;
    }

    private function crearProducto(string $nombre, string $codigo, int $idStock): int
    {
        $id = (int) DB::table('productos')->insertGetId([
            'nombre' => $nombre,
            'cod_barras' => $codigo,
            'id_stock' => $idStock,
            'factor_conversion' => '1',
            'ganancia' => '0',
            'precio_final' => '0',
            'activo' => 1,
        ]);

        return $id;
    }

    private function crearVenta(
        int $idCliente,
        int $idUsuario,
        string $fecha,
        string $total,
        array $contexto
    ): int {
        $id = (int) DB::table('ventas')->insertGetId(array_merge([
            'fecha' => $fecha,
            'id_cliente' => $idCliente,
            'id_usuario' => $idUsuario,
            'tipo_comprobante' => 97,
            'plan_pago' => 'CONTADO',
            'total' => $total,
        ], $contexto));

        return $id;
    }

    private function crearDetalle(
        int $idVenta,
        int $idProducto,
        string $cantidad,
        string $precio,
        string $costo,
        string $subtotal
    ): void {
        DB::table('detalle_venta')->insert([
            'id_venta' => $idVenta,
            'id_producto' => $idProducto,
            'cantidad' => $cantidad,
            'precio_unit' => $precio,
            'costo_unit' => $costo,
            'descuento' => '0',
            'subtotal' => $subtotal,
        ]);
    }

    private function contexto(string $codigo, string $nombre, string $simbolo): array
    {
        return [
            'moneda_id' => null,
            'moneda_codigo' => $codigo,
            'moneda_nombre' => $nombre,
            'moneda_simbolo' => $simbolo,
            'moneda_decimales' => 2,
            'moneda_separador_decimal' => ',',
            'moneda_separador_miles' => '.',
            'moneda_posicion_simbolo' => 'antes',
        ];
    }
}
