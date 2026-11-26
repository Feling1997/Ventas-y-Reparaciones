<?php

declare(strict_types=1);

namespace Tests\Feature\Monedas;

use App\Models\Moneda as ModeloMoneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Ventas\Monedas\Application\ActualizarMoneda;
use Ventas\Monedas\Application\CambiarMonedaPrincipal;
use Ventas\Monedas\Domain\Excepciones\ConsistenciaMonetariaInvalida;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

final class ActualizacionCotizacionOperativaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_recalcula_stock_producto_y_listas_sin_cambiar_el_costo_original(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $datos = $this->crearDatosOperativos('USD', '2.5000');

        $this->actualizarCotizacion($monedas['USD'], '1');

        $stock = DB::table('stock')->where('id', $datos['stock'])->firstOrFail();
        self::assertSame('2.5000', (string) $stock->costo_origen);
        self::assertSame('USD', (string) $stock->moneda_costo);
        $this->assertDecimal('2.5', (string) $stock->precio_costo);
        $this->assertDecimal('7.5', $this->precioProducto($datos['producto']));
        $this->assertDecimal('6', $this->precioLista($datos['producto'], $datos['lista_costo']));
        $this->assertDecimal('7.5', $this->precioLista($datos['producto'], $datos['lista_publica']));
        $this->assertDecimal('5', $this->precioLista($datos['producto'], $datos['lista_manual']));
        $this->assertDecimal('0', $this->porcentajeLista($datos['producto'], $datos['lista_manual']));
    }

    public function test_admite_cambios_a_1200_y_a_una_milesima_sin_perder_precision(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $datos = $this->crearDatosOperativos('USD', '2.5000');

        $this->actualizarCotizacion($monedas['USD'], '1200');
        $this->assertDecimal('3000', $this->precioStock($datos['stock']));
        $this->assertDecimal('9000', $this->precioProducto($datos['producto']));
        $this->assertDecimal('7200', $this->precioLista($datos['producto'], $datos['lista_costo']));
        $this->assertDecimal('9000', $this->precioLista($datos['producto'], $datos['lista_publica']));

        $this->actualizarCotizacion($monedas['USD']->fresh(), '0.001');
        $this->assertDecimal('0.0025', $this->precioStock($datos['stock']));
        $this->assertDecimal('0.0075', $this->precioProducto($datos['producto']));
    }

    public function test_cotizacion_de_fanta_recalcula_veinte_y_cincuenta_por_ciento(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $datos = $this->crearDatosOperativos('USD', '2.5000');
        DB::table('productos')->where('id', $datos['producto'])->update([
            'factor_conversion' => '1',
            'ganancia' => '0',
            'precio_final' => '2500',
        ]);

        $this->actualizarCotizacion($monedas['USD'], '1200');

        $stock = DB::table('stock')->where('id', $datos['stock'])->firstOrFail();
        self::assertSame('2.5000', (string) $stock->costo_origen);
        self::assertSame('USD', (string) $stock->moneda_costo);
        $this->assertDecimal('3000', (string) $stock->precio_costo);
        $this->assertDecimal('3600', $this->precioLista($datos['producto'], $datos['lista_costo']));
        $this->assertDecimal('4500', $this->precioLista($datos['producto'], $datos['lista_publica']));
    }

    public function test_cotizacion_recalcula_costo_real_con_factor_medio(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $datos = $this->crearDatosOperativos('USD', '10.0000');
        DB::table('productos')->where('id', $datos['producto'])->update([
            'factor_conversion' => '0.5',
            'ganancia' => '0',
            'precio_final' => '5000',
        ]);
        DB::table('producto_precios')
            ->where('id_producto', $datos['producto'])
            ->where('id_lista', $datos['lista_costo'])
            ->update(['porcentaje' => '20', 'precio' => '6000']);
        DB::table('producto_precios')
            ->where('id_producto', $datos['producto'])
            ->where('id_lista', $datos['lista_publica'])
            ->update(['porcentaje' => '50', 'precio' => '7500']);

        $this->assertDecimal('5000', $this->precioProducto($datos['producto']));
        $this->actualizarCotizacion($monedas['USD'], '1200');

        $this->assertDecimal('12000', $this->precioStock($datos['stock']));
        $this->assertDecimal('6000', $this->precioProducto($datos['producto']));
        $this->assertDecimal('7200', $this->precioLista($datos['producto'], $datos['lista_costo']));
        $this->assertDecimal('9000', $this->precioLista($datos['producto'], $datos['lista_publica']));
        $this->assertDecimal('20', $this->porcentajeLista($datos['producto'], $datos['lista_costo']));
        $this->assertDecimal('50', $this->porcentajeLista($datos['producto'], $datos['lista_publica']));
    }

    public function test_no_modifica_productos_de_ars_ni_de_otra_moneda(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $usd = $this->crearDatosOperativos('USD', '2.5000');
        $ars = $this->crearDatosOperativos('ARS', '50.0000');
        $brl = $this->crearDatosOperativos('BRL', '3.0000');
        $estadoArs = $this->estadoOperativo($ars);
        $estadoBrl = $this->estadoOperativo($brl);

        $this->actualizarCotizacion($monedas['USD'], '1200');

        self::assertNotSame($this->estadoOperativo($usd), [
            'stock' => '2500.000000000000000000000000000000',
            'producto' => '7500.000000000000000000000000000000',
        ]);
        self::assertSame($estadoArs, $this->estadoOperativo($ars));
        self::assertSame($estadoBrl, $this->estadoOperativo($brl));
    }

    public function test_no_modifica_documentos_ni_historiales_comerciales(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $this->crearDatosOperativos('USD', '2.5000');
        $antes = $this->huellasHistoricas();

        $this->actualizarCotizacion($monedas['USD'], '1200');

        self::assertSame($antes, $this->huellasHistoricas());
    }

    public function test_un_error_durante_el_recalculo_revierte_cotizacion_y_operativos(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $datos = $this->crearDatosOperativos('USD', '9999999999.0000');
        $estadoAnterior = $this->estadoOperativo($datos);
        $valorAnterior = (string) $monedas['USD']->getRawOriginal('valor_conversion');
        $capturada = false;

        try {
            $this->actualizarCotizacion(
                $monedas['USD'],
                '99999999999999999999999999999999999'
            );
        } catch (ConsistenciaMonetariaInvalida) {
            $capturada = true;
        }

        self::assertTrue($capturada);
        $this->assertDecimal(
            $valorAnterior,
            (string) $monedas['USD']->fresh()?->getRawOriginal('valor_conversion')
        );
        self::assertSame($estadoAnterior, $this->estadoOperativo($datos));
    }

    public function test_cambiar_principal_conserva_una_unica_principal_activa_con_valor_uno(): void
    {
        $monedas = $this->prepararMonedas('1000');
        $datos = $this->crearDatosOperativos('USD', '2.5000');
        $porcentajesAntes = $this->porcentajesListas($datos['producto']);
        $casoUso = new CambiarMonedaPrincipal(new EloquentMonedaRepository);
        $usd = $monedas['USD'];

        $casoUso->ejecutar((int) $usd->id, $this->datosMoneda($usd, '1000', true));

        self::assertSame(1, ModeloMoneda::query()->where('es_base', true)->count());
        self::assertTrue((bool) $usd->fresh()?->activa);
        self::assertTrue((bool) $usd->fresh()?->es_base);
        self::assertSame('1.000000000000000000000000000000', (string) $usd->fresh()?->getRawOriginal('valor_conversion'));
        self::assertSame($porcentajesAntes, $this->porcentajesListas($datos['producto']));
        self::assertSame('2.5000', (string) DB::table('stock')->where('id', $datos['stock'])->value('costo_origen'));
        self::assertSame('USD', (string) DB::table('stock')->where('id', $datos['stock'])->value('moneda_costo'));
        $this->assertDecimal('2', (string) DB::table('productos')->where('id', $datos['producto'])->value('factor_conversion'));
        $this->assertDecimal('5', bcmul(
            $this->precioStock($datos['stock']),
            (string) DB::table('productos')->where('id', $datos['producto'])->value('factor_conversion'),
            30
        ));
    }

    /** @return array<string, ModeloMoneda> */
    private function prepararMonedas(string $valorUsd): array
    {
        ModeloMoneda::query()->update(['es_base' => false]);
        $valores = [
            'ARS' => ['valor_conversion' => '1', 'activa' => true, 'es_base' => true],
            'USD' => ['valor_conversion' => $valorUsd, 'activa' => true, 'es_base' => false],
            'BRL' => ['valor_conversion' => '200', 'activa' => true, 'es_base' => false],
        ];
        $resultado = [];

        foreach ($valores as $codigo => $datos) {
            $modelo = ModeloMoneda::query()->where('codigo', $codigo)->firstOrFail();
            $modelo->forceFill($datos)->save();
            $resultado[$codigo] = $modelo;
        }

        return $resultado;
    }

    /** @return array<string, int> */
    private function crearDatosOperativos(string $moneda, string $costoOrigen): array
    {
        $sufijo = str_replace('.', '', uniqid('', true));
        $cotizacion = (string) ModeloMoneda::query()
            ->where('codigo', $moneda)
            ->value('valor_conversion');
        $precioCosto = bcmul($costoOrigen, $cotizacion, 30);
        $costoProducto = bcmul($precioCosto, '2', 30);
        $precioProducto = bcmul($costoProducto, '1.5', 30);
        $stock = DB::table('stock')->insertGetId([
            'nombre' => 'Cotización stock '.$sufijo,
            'unidad' => 'u',
            'tipo_stock' => 'general',
            'cantidad' => '10',
            'stock_minimo' => '1',
            'stock_maximo' => '20',
            'precio_costo' => $precioCosto,
            'moneda_costo' => $moneda,
            'costo_origen' => $costoOrigen,
            'activo' => 1,
        ]);
        $producto = DB::table('productos')->insertGetId([
            'nombre' => 'Cotización producto '.$sufijo,
            'cod_barras' => 'COT-'.$sufijo,
            'id_stock' => $stock,
            'factor_conversion' => '2',
            'ganancia' => '50',
            'precio_final' => $precioProducto,
            'activo' => 1,
        ]);
        $listaCosto = DB::table('listas_precios')->insertGetId([
            'nombre' => 'Costo',
            'activo' => 1,
        ]);
        $listaPublica = DB::table('listas_precios')->insertGetId([
            'nombre' => 'Cotización pública '.$sufijo,
            'activo' => 1,
        ]);
        $listaManual = DB::table('listas_precios')->insertGetId([
            'nombre' => 'Cotización manual '.$sufijo,
            'activo' => 1,
        ]);
        DB::table('producto_precios')->insert([
            [
                'id_producto' => $producto,
                'id_lista' => $listaCosto,
                'porcentaje' => '20',
                'precio' => bcmul($costoProducto, '1.2', 30),
            ],
            [
                'id_producto' => $producto,
                'id_lista' => $listaPublica,
                'porcentaje' => '50',
                'precio' => bcmul($costoProducto, '1.5', 30),
            ],
            [
                'id_producto' => $producto,
                'id_lista' => $listaManual,
                'porcentaje' => '0',
                'precio' => '999',
            ],
        ]);

        return [
            'stock' => $stock,
            'producto' => $producto,
            'lista_costo' => $listaCosto,
            'lista_publica' => $listaPublica,
            'lista_manual' => $listaManual,
        ];
    }

    private function actualizarCotizacion(ModeloMoneda $moneda, string $valor): void
    {
        $modelo = $moneda->fresh() ?? $moneda;
        $casoUso = new ActualizarMoneda(new EloquentMonedaRepository);
        $casoUso->ejecutar((int) $modelo->id, $this->datosMoneda($modelo, $valor, false));
    }

    /** @return array<string, bool|int|string> */
    private function datosMoneda(ModeloMoneda $moneda, string $valor, bool $esBase): array
    {
        $resultado = [
            'nombre' => (string) $moneda->nombre,
            'codigo' => (string) $moneda->codigo,
            'simbolo' => (string) $moneda->simbolo,
            'decimales' => (int) $moneda->decimales,
            'separador_decimal' => (string) $moneda->separador_decimal,
            'separador_miles' => (string) $moneda->separador_miles,
            'posicion_simbolo' => (string) $moneda->posicion_simbolo,
            'valor_conversion' => $valor,
            'activa' => true,
            'es_base' => $esBase,
        ];

        return $resultado;
    }

    private function assertDecimal(string $esperado, string $actual): void
    {
        self::assertSame(0, bccomp($esperado, $actual, 30));
    }

    private function precioStock(int $id): string
    {
        $resultado = (string) DB::table('stock')->where('id', $id)->value('precio_costo');

        return $resultado;
    }

    private function precioProducto(int $id): string
    {
        $resultado = (string) DB::table('productos')->where('id', $id)->value('precio_final');

        return $resultado;
    }

    private function precioLista(int $idProducto, int $idLista): string
    {
        $resultado = (string) DB::table('producto_precios')
            ->where('id_producto', $idProducto)
            ->where('id_lista', $idLista)
            ->value('precio');

        return $resultado;
    }

    private function porcentajeLista(int $idProducto, int $idLista): string
    {
        $resultado = (string) DB::table('producto_precios')
            ->where('id_producto', $idProducto)
            ->where('id_lista', $idLista)
            ->value('porcentaje');

        return $resultado;
    }

    /** @return array<int, string> */
    private function porcentajesListas(int $idProducto): array
    {
        $resultado = DB::table('producto_precios')
            ->where('id_producto', $idProducto)
            ->orderBy('id_lista')
            ->pluck('porcentaje', 'id_lista')
            ->map(static fn (mixed $porcentaje): string => (string) $porcentaje)
            ->all();

        return $resultado;
    }

    /** @param array<string, int> $datos */
    private function estadoOperativo(array $datos): array
    {
        $resultado = [
            'stock' => $this->precioStock($datos['stock']),
            'producto' => $this->precioProducto($datos['producto']),
        ];

        return $resultado;
    }

    /** @return array<string, string> */
    private function huellasHistoricas(): array
    {
        $tablas = [
            'ventas',
            'detalle_venta',
            'ventas_pagos',
            'presupuestos',
            'detalle_presupuesto',
            'cuentas_corrientes',
            'cuentas_corrientes_cuotas',
            'cuentas_corrientes_historial',
            'cuentas_corrientes_recibos',
            'historial_precios',
            'stock_movimientos',
        ];
        $resultado = [];

        foreach ($tablas as $tabla) {
            $filas = DB::table($tabla)
                ->get()
                ->map(static fn (object $fila): array => (array) $fila)
                ->sortBy(static fn (array $fila): string => json_encode($fila) ?: '')
                ->values()
                ->toJson();
            $resultado[$tabla] = hash('sha256', $filas);
        }

        return $resultado;
    }
}
