<?php

declare(strict_types=1);

namespace Tests\Feature\Monedas;

use App\Models\Moneda as ModeloMoneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Ventas\Monedas\Application\CambiarMonedaPrincipal;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Excepciones\ConsistenciaMonetariaInvalida;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

final class RecalculoMonedaPrincipalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_recalcula_catalogo_y_mantiene_una_principal_activa_con_valor_uno(): void
    {
        $monedas = $this->prepararMonedas();

        $this->cambiarPrincipal($monedas['USD']);

        self::assertSame(1, ModeloMoneda::query()->where('es_base', true)->count());
        self::assertSame('1.000000000000000000000000000000', $monedas['USD']->fresh()?->valor_conversion);
        self::assertTrue((bool) $monedas['USD']->fresh()?->activa);
        self::assertSame('0.001000000000000000000000000000', $monedas['ARS']->fresh()?->valor_conversion);
        self::assertSame('0.200000000000000000000000000000', $monedas['BRL']->fresh()?->valor_conversion);
    }

    public function test_convierte_precio_producto_lista_y_costo_stock_con_la_misma_formula(): void
    {
        $monedas = $this->prepararMonedas();
        $datos = $this->crearDatosOperativos('10000', '15000', '18000', '7');

        $this->cambiarPrincipal($monedas['USD']);

        self::assertSame('10.000000000000000000000000000000', $this->valorStock($datos['stock']));
        self::assertSame('15.000000000000000000000000000000', $this->valorProducto($datos['producto']));
        self::assertSame('18.000000000000000000000000000000', $this->valorLista($datos));
    }

    public function test_preserva_datos_originales_porcentajes_y_cantidades(): void
    {
        $monedas = $this->prepararMonedas();
        $datos = $this->crearDatosOperativos('100000', '150000', '175000', '7');
        $estadoAnterior = DB::table('stock')->where('id', $datos['stock'])->first();

        $this->cambiarPrincipal($monedas['USD']);
        $estadoNuevo = DB::table('stock')->where('id', $datos['stock'])->first();
        $producto = DB::table('productos')->where('id', $datos['producto'])->first();
        $precioLista = DB::table('producto_precios')
            ->where('id_producto', $datos['producto'])
            ->where('id_lista', $datos['lista'])
            ->first();

        self::assertSame((string) $estadoAnterior?->costo_origen, (string) $estadoNuevo?->costo_origen);
        self::assertSame((string) $estadoAnterior?->moneda_costo, (string) $estadoNuevo?->moneda_costo);
        self::assertSame((string) $estadoAnterior?->cantidad, (string) $estadoNuevo?->cantidad);
        self::assertSame((string) $estadoAnterior?->stock_minimo, (string) $estadoNuevo?->stock_minimo);
        self::assertSame('25.00', (string) $producto?->ganancia);
        self::assertSame('16.5000', (string) $precioLista?->porcentaje);
    }

    public function test_no_inventa_cotizacion_historica_y_preserva_historiales_existentes(): void
    {
        $monedas = $this->prepararMonedas();
        $datos = $this->crearDatosOperativos('10000', '15000', '18000', '7');
        $historialPrecio = DB::table('historial_precios')->where('id', $datos['historial'])->first();
        $movimiento = DB::table('stock_movimientos')->where('id', $datos['movimiento'])->first();

        $this->cambiarPrincipal($monedas['USD']);

        self::assertFalse(DB::getSchemaBuilder()->hasColumn('stock', 'cotizacion_costo'));
        self::assertEquals(
            $historialPrecio,
            DB::table('historial_precios')->where('id', $datos['historial'])->first()
        );
        self::assertEquals(
            $movimiento,
            DB::table('stock_movimientos')->where('id', $datos['movimiento'])->first()
        );
    }

    public function test_convierte_todos_los_registros_una_vez_y_no_duplica_al_repetir_la_principal(): void
    {
        $monedas = $this->prepararMonedas();
        $primero = $this->crearDatosOperativos('10000', '15000', '18000', '7');
        $segundo = $this->crearDatosOperativos('20000', '30000', '36000', '9');

        $this->cambiarPrincipal($monedas['USD']);
        $estadoPrimero = $this->estadoOperativo($primero);
        $estadoSegundo = $this->estadoOperativo($segundo);
        $this->cambiarPrincipal($monedas['USD']->fresh());

        self::assertSame($estadoPrimero, $this->estadoOperativo($primero));
        self::assertSame($estadoSegundo, $this->estadoOperativo($segundo));
        self::assertSame('20.000000000000000000000000000000', $this->valorStock($segundo['stock']));
        self::assertSame('30.000000000000000000000000000000', $this->valorProducto($segundo['producto']));
    }

    public function test_costo_compartido_por_producto_se_convierte_solo_en_stock(): void
    {
        $monedas = $this->prepararMonedas();
        $datos = $this->crearDatosOperativos('5000', '7500', '8000', '4');
        $segundoProducto = DB::table('productos')->insertGetId([
            'nombre' => 'B2.2 asociado',
            'cod_barras' => 'B22-ASOCIADO-'.uniqid(),
            'id_stock' => $datos['stock'],
            'factor_conversion' => '2',
            'ganancia' => '25',
            'precio_final' => '9000',
            'activo' => 1,
        ]);

        $this->cambiarPrincipal($monedas['USD']);

        self::assertSame('5.000000000000000000000000000000', $this->valorStock($datos['stock']));
        self::assertSame('7.500000000000000000000000000000', $this->valorProducto($datos['producto']));
        self::assertSame('9.000000000000000000000000000000', $this->valorProducto($segundoProducto));
    }

    public function test_error_en_producto_revierte_monedas_productos_y_stock(): void
    {
        $monedas = $this->prepararMonedas('0.000000000000000000000000000001');
        $datos = $this->crearDatosOperativos(
            '10000',
            '99999999999999999999999999999999999',
            '18000',
            '7'
        );
        $estadoAnterior = $this->estadoCompleto($datos);
        $capturada = false;

        try {
            $this->cambiarPrincipal($monedas['USD']);
        } catch (ConsistenciaMonetariaInvalida) {
            $capturada = true;
        }

        self::assertTrue($capturada);
        self::assertSame($estadoAnterior, $this->estadoCompleto($datos));
        self::assertTrue((bool) $monedas['ARS']->fresh()?->es_base);
    }

    public function test_error_en_stock_revierte_productos_listas_y_monedas(): void
    {
        $monedas = $this->prepararMonedas('0.000000000000000000000000000001');
        $datos = $this->crearDatosOperativos(
            '99999999999999999999999999999999999',
            '15000',
            '18000',
            '7'
        );
        $estadoAnterior = $this->estadoCompleto($datos);
        $capturada = false;

        try {
            $this->cambiarPrincipal($monedas['USD']);
        } catch (ConsistenciaMonetariaInvalida) {
            $capturada = true;
        }

        self::assertTrue($capturada);
        self::assertSame($estadoAnterior, $this->estadoCompleto($datos));
        self::assertTrue((bool) $monedas['ARS']->fresh()?->es_base);
    }

    public function test_cambios_sucesivos_no_dejan_dos_principales(): void
    {
        $monedas = $this->prepararMonedas();
        $this->crearDatosOperativos('10000', '15000', '18000', '7');

        $this->cambiarPrincipal($monedas['USD']);
        $this->cambiarPrincipal($monedas['BRL']->fresh());

        self::assertSame(1, ModeloMoneda::query()->where('es_base', true)->count());
        self::assertTrue((bool) $monedas['BRL']->fresh()?->es_base);
        self::assertSame('1.000000000000000000000000000000', $monedas['BRL']->fresh()?->valor_conversion);
    }

    public function test_formato_usa_simbolo_decimales_y_separadores_de_la_nueva_principal(): void
    {
        $monedas = $this->prepararMonedas();
        $this->cambiarPrincipal($monedas['USD']);
        $formateador = new FormateadorMoneda(new EloquentMonedaRepository);

        $resultado = $formateador->formatearPrincipal('1250');

        self::assertSame('US$ 1.250,00', $resultado);
    }

    /** @return array<string, ModeloMoneda> */
    private function prepararMonedas(string $valorUsd = '1000'): array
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
    private function crearDatosOperativos(
        string $costo,
        string $precio,
        string $precioLista,
        string $cantidad
    ): array {
        $sufijo = uniqid('', true);
        $stock = DB::table('stock')->insertGetId([
            'nombre' => 'B2.2 stock '.$sufijo,
            'unidad' => 'u',
            'tipo_stock' => 'general',
            'cantidad' => $cantidad,
            'stock_minimo' => '2',
            'stock_maximo' => '20',
            'precio_costo' => $costo,
            'moneda_costo' => 'USD',
            'costo_origen' => '10.0000',
            'activo' => 1,
        ]);
        $producto = DB::table('productos')->insertGetId([
            'nombre' => 'B2.2 producto '.$sufijo,
            'cod_barras' => 'B22-'.str_replace('.', '', $sufijo),
            'id_stock' => $stock,
            'factor_conversion' => '1.0000',
            'ganancia' => '25.00',
            'precio_final' => $precio,
            'activo' => 1,
        ]);
        $lista = (int) DB::table('listas_precios')->orderBy('id')->value('id');
        DB::table('producto_precios')->insert([
            'id_producto' => $producto,
            'id_lista' => $lista,
            'porcentaje' => '16.5000',
            'precio' => $precioLista,
        ]);
        $historial = DB::table('historial_precios')->insertGetId([
            'id_producto' => $producto,
            'id_lista' => $lista,
            'precio_anterior' => '17000',
            'precio_nuevo' => '18000',
            'origen' => 'B2.2 temporal',
        ]);
        $movimiento = DB::table('stock_movimientos')->insertGetId([
            'id_stock' => $stock,
            'stock_anterior' => '5',
            'ajuste' => '2',
            'stock_final' => '7',
            'motivo' => 'B2.2 temporal',
            'id_usuario' => 0,
        ]);

        return compact('stock', 'producto', 'lista', 'historial', 'movimiento');
    }

    private function cambiarPrincipal(ModeloMoneda $moneda): void
    {
        $casoUso = new CambiarMonedaPrincipal(new EloquentMonedaRepository);
        $casoUso->ejecutar((int) $moneda->id, [
            'nombre' => (string) $moneda->nombre,
            'codigo' => (string) $moneda->codigo,
            'simbolo' => (string) $moneda->simbolo,
            'valor_conversion' => (string) $moneda->getRawOriginal('valor_conversion'),
            'activa' => true,
            'es_base' => true,
        ]);
    }

    private function valorStock(int $id): string
    {
        $resultado = (string) DB::table('stock')->where('id', $id)->value('precio_costo');

        return $resultado;
    }

    private function valorProducto(int $id): string
    {
        $resultado = (string) DB::table('productos')->where('id', $id)->value('precio_final');

        return $resultado;
    }

    /** @param array<string, int> $datos */
    private function valorLista(array $datos): string
    {
        $resultado = (string) DB::table('producto_precios')
            ->where('id_producto', $datos['producto'])
            ->where('id_lista', $datos['lista'])
            ->value('precio');

        return $resultado;
    }

    /**
     * @param array<string, int> $datos
     * @return array<string, string>
     */
    private function estadoOperativo(array $datos): array
    {
        $resultado = [
            'stock' => $this->valorStock($datos['stock']),
            'producto' => $this->valorProducto($datos['producto']),
            'lista' => $this->valorLista($datos),
        ];

        return $resultado;
    }

    /**
     * @param array<string, int> $datos
     * @return array<string, mixed>
     */
    private function estadoCompleto(array $datos): array
    {
        $resultado = [
            'operativos' => $this->estadoOperativo($datos),
            'monedas' => ModeloMoneda::query()
                ->orderBy('id')
                ->get(['id', 'valor_conversion', 'activa', 'es_base'])
                ->toArray(),
        ];

        return $resultado;
    }
}
