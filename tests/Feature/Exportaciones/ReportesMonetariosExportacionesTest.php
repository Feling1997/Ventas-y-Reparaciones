<?php

declare(strict_types=1);

namespace Tests\Feature\Exportaciones;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Ventas\Exportaciones\Application\GenerarReporteExportacion;
use Ventas\Exportaciones\Application\PrepararPresentacionMonetariaReporte;
use Ventas\Exportaciones\Infrastructure\MySQLReporteExportacionRepository;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

final class ReportesMonetariosExportacionesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_todos_los_reportes_actuales_se_generan_con_su_contrato_monetario(): void
    {
        $generador = $this->generador();
        $reportes = collect($generador->catalogo())
            ->flatMap(static fn (array $categoria): array => $categoria['reportes'])
            ->filter(static fn (array $reporte): bool => ($reporte['salida'] ?? '') !== 'systel')
            ->pluck('id');

        foreach ($reportes as $reporte) {
            $resultado = $generador->ejecutar((string) $reporte, $this->filtros());

            self::assertSame($reporte, $resultado['id']);
            self::assertArrayHasKey('totales_monetarios', $resultado);
        }
    }

    public function test_reporte_de_ventas_separa_totales_ars_y_usd(): void
    {
        $this->crearVenta('ARS', '100000');
        $this->crearVenta('USD', '100');
        $resultado = $this->generador()->ejecutar('ventas-cliente', $this->filtros());
        $totales = collect($resultado['totales_monetarios'])->keyBy('codigo');

        self::assertTrue($totales->has('ARS'));
        self::assertTrue($totales->has('USD'));
        self::assertSame(0, bccomp('100000', (string) $totales['ARS']['valores']['total'], 30));
        self::assertSame(0, bccomp('100', (string) $totales['USD']['valores']['total'], 30));
        self::assertArrayNotHasKey('total', $resultado['totales']);
        self::assertContains('moneda', array_column($resultado['columnas'], 'clave'));
    }

    public function test_cambiar_principal_afecta_operativos_pero_no_el_snapshot_historico(): void
    {
        $idVenta = $this->crearVenta('ARS', '1250.50');
        DB::table('monedas')->update(['es_base' => false]);
        DB::table('monedas')->where('codigo', 'USD')->update(['activa' => true, 'es_base' => true]);
        $generador = $this->generador();
        $catalogo = $generador->ejecutar('catalogo-comercial', $this->filtros());
        $ventas = $generador->ejecutar('ventas-periodo', $this->filtros());
        $venta = collect($ventas['filas'])->firstWhere('comprobante', '#'.$idVenta);

        self::assertSame('USD', $catalogo['filas'][0]['moneda']);
        self::assertSame('ARS', $venta['moneda']);
        self::assertSame('$ 1.250,50', $venta['total_formateado']);
    }

    public function test_hoja_de_pedidos_y_valorizacion_usan_datos_operativos_actuales(): void
    {
        DB::table('stock')->insert([
            'nombre' => 'B3.7 Pedido',
            'unidad' => 'u',
            'cantidad' => '3',
            'stock_minimo' => '4',
            'stock_maximo' => '10',
            'precio_costo' => '2.5',
            'activo' => 1,
        ]);
        $generador = $this->generador();
        $pedidos = $generador->ejecutar('hoja-pedidos', $this->filtros());
        $valorizacion = $generador->ejecutar('stock-valorizado', $this->filtros());
        $pedido = collect($pedidos['filas'])->firstWhere('producto', 'B3.7 Pedido');

        self::assertSame('7.000', (string) $pedido['sugerido']);
        self::assertNotEmpty($valorizacion['filas'][0]['valor_total_formateado']);
        self::assertSame(
            DB::table('monedas')->where('es_base', true)->value('codigo'),
            $valorizacion['filas'][0]['moneda']
        );
    }

    public function test_saldos_a_favor_permanecen_separados_por_cliente_y_moneda(): void
    {
        $idCliente = (int) DB::table('clientes')->insertGetId([
            'nombre' => 'Cliente B3.7',
            'tipo_documento' => 'DNI',
            'numero_documento' => 'B37',
            'numero_documento_normalizado' => 'B37',
        ]);
        $this->crearSaldoFavor($idCliente, 'ARS', '1000');
        $this->crearSaldoFavor($idCliente, 'USD', '10');
        $resultado = $this->generador()->ejecutar('saldos-a-favor', $this->filtros());
        $filas = collect($resultado['filas'])->where('cliente', 'Cliente B3.7')->keyBy('moneda');

        self::assertCount(2, $filas);
        self::assertSame(0, bccomp('1000', (string) $filas['ARS']['saldo'], 30));
        self::assertSame(0, bccomp('10', (string) $filas['USD']['saldo'], 30));
        self::assertCount(2, $resultado['totales_monetarios']);
    }

    /** @return array<string, string> */
    private function filtros(): array
    {
        $filtros = [
            'desde' => '2099-01-01',
            'hasta' => '2099-12-31',
            'cliente' => '',
            'producto' => '',
            'tipo_lista_precio' => 'todas',
        ];

        return $filtros;
    }

    private function generador(): GenerarReporteExportacion
    {
        $monedas = new EloquentMonedaRepository;
        $presentacion = new PrepararPresentacionMonetariaReporte(
            new ObtenerContextoMonedaPrincipal($monedas),
            new FormateadorMoneda($monedas)
        );
        $generador = new GenerarReporteExportacion(
            new MySQLReporteExportacionRepository(DB::connection()->getPdo()),
            $presentacion
        );

        return $generador;
    }

    private function crearVenta(string $codigo, string $total): int
    {
        $moneda = DB::table('monedas')->where('codigo', $codigo)->first();
        $id = (int) DB::table('ventas')->insertGetId([
            'id_cliente' => (int) DB::table('clientes')->orderBy('id')->value('id'),
            'id_usuario' => (int) DB::table('usuarios')->orderBy('id')->value('id'),
            'tipo_comprobante' => 97,
            'plan_pago' => 'CONTADO',
            'fecha' => '2099-06-15 12:00:00',
            'total' => $total,
            'moneda_id' => $moneda->id,
            'moneda_codigo' => $moneda->codigo,
            'moneda_nombre' => $moneda->nombre,
            'moneda_simbolo' => $moneda->simbolo,
            'moneda_decimales' => $moneda->decimales,
            'moneda_separador_decimal' => $moneda->separador_decimal,
            'moneda_separador_miles' => $moneda->separador_miles,
            'moneda_posicion_simbolo' => $moneda->posicion_simbolo,
        ]);

        return $id;
    }

    private function crearSaldoFavor(int $idCliente, string $codigo, string $importe): void
    {
        $moneda = DB::table('monedas')->where('codigo', $codigo)->first();
        DB::table('cuentas_corrientes_recibos')->insert([
            'id_cliente' => $idCliente,
            'id_usuario' => (int) DB::table('usuarios')->orderBy('id')->value('id'),
            'tipo' => 'PAGO_CUENTA',
            'monto' => '0',
            'saldo_favor_generado' => $importe,
            'observacion' => 'B3.7',
            'moneda_id' => $moneda->id,
            'moneda_codigo' => $moneda->codigo,
            'moneda_nombre' => $moneda->nombre,
            'moneda_simbolo' => $moneda->simbolo,
            'moneda_decimales' => $moneda->decimales,
            'moneda_separador_decimal' => $moneda->separador_decimal,
            'moneda_separador_miles' => $moneda->separador_miles,
            'moneda_posicion_simbolo' => $moneda->posicion_simbolo,
        ]);
    }
}
