<?php

declare(strict_types=1);

namespace Tests\Feature\Productos;

use Ventas\Productos\UI\Http\Controllers\ProductosController;
use App\Models\Moneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;
use Ventas\Stock\Infrastructure\MySQLStockRepository;

final class CostoOperativoProductoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_costo_real_aplica_factor_unicamente_al_stock_general(): void
    {
        $calculador = new CalculadorCambioBaseMonetaria;
        $casos = [
            ['1', '1000'],
            ['0.5', '500'],
            ['0.25', '250'],
            ['2', '2000'],
        ];

        foreach ($casos as [$factor, $esperado]) {
            $this->assertDecimal(
                $esperado,
                $calculador->calcularCostoProducto('1000', $factor, true)
            );
        }

        $this->assertDecimal(
            '1000',
            $calculador->calcularCostoProducto('1000', '2', false)
        );
    }

    public function test_listas_se_calculan_sobre_el_costo_real_del_producto(): void
    {
        $calculador = new CalculadorCambioBaseMonetaria;
        $costoProducto = $calculador->calcularCostoProducto('1000', '0.5', true);

        $this->assertDecimal('500', $costoProducto);
        $this->assertDecimal('600', $calculador->aplicarPorcentaje($costoProducto, '20'));
        $this->assertDecimal('750', $calculador->aplicarPorcentaje($costoProducto, '50'));
    }

    public function test_cambiar_costo_stock_recalcula_producto_y_listas_sin_cambiar_porcentajes(): void
    {
        $datos = $this->crearProductoAsociado('0.5');
        $repositorio = new MySQLStockRepository(
            DB::connection()->getPdo(),
            new CalculadorCambioBaseMonetaria
        );

        $actualizado = $repositorio->actualizar(
            $datos['stock'],
            'Stock costo actualizado',
            'kg',
            10,
            2000,
            1,
            0,
            20,
            '',
            'ARS',
            2000
        );

        self::assertTrue($actualizado);
        $this->assertDecimal('2000', $this->valorStock($datos['stock'], 'precio_costo'));
        $this->assertDecimal('1000', $this->valorProducto($datos['producto'], 'precio_final'));
        $this->assertLista($datos['producto'], $datos['lista_20'], '20', '1200');
        $this->assertLista($datos['producto'], $datos['lista_50'], '50', '1500');
    }

    public function test_cambiar_factor_recalcula_costo_sin_alterar_porcentajes(): void
    {
        $datos = $this->crearProductoAsociado('0.5', '2000');
        $respuesta = $this->actualizarProductoDesdeFormulario(
            $datos,
            $datos['stock'],
            '0.25',
            [
                $datos['lista_20'] => ['porcentaje' => '20'],
                $datos['lista_50'] => ['porcentaje' => '50'],
            ]
        );

        self::assertSame(200, $respuesta->getStatusCode(), (string) $respuesta->getContent());
        $this->assertDecimal('500', $this->valorProducto($datos['producto'], 'precio_final'));
        $this->assertLista($datos['producto'], $datos['lista_20'], '20', '600');
        $this->assertLista($datos['producto'], $datos['lista_50'], '50', '750');
    }

    public function test_error_de_recalculo_revierte_stock_precios_asociacion_y_factor(): void
    {
        $datos = $this->crearProductoAsociado('999999.9999');
        $repositorio = new MySQLStockRepository(
            DB::connection()->getPdo(),
            new CalculadorCambioBaseMonetaria
        );
        $estadoAnterior = $this->estadoOperativo($datos);

        $actualizado = $repositorio->actualizar(
            $datos['stock'],
            'Nombre que debe revertirse',
            'kg',
            10,
            1.0E+34,
            1,
            0,
            20,
            '',
            'ARS',
            1000
        );

        self::assertFalse($actualizado);
        self::assertSame($estadoAnterior, $this->estadoOperativo($datos));
    }

    public function test_error_de_lista_revierte_factor_asociacion_y_precios_del_producto(): void
    {
        $datos = $this->crearProductoAsociado('0.5', '2000');
        $otroStock = DB::table('stock')->insertGetId([
            'nombre' => 'Stock alternativo '.uniqid('', true),
            'unidad' => 'kg',
            'tipo_stock' => 'general',
            'cantidad' => '10',
            'stock_minimo' => '0',
            'stock_maximo' => '20',
            'precio_costo' => '3000',
            'moneda_costo' => 'ARS',
            'costo_origen' => '3000',
            'activo' => 1,
        ]);
        $estadoAnterior = $this->estadoOperativo($datos);
        $respuesta = $this->actualizarProductoDesdeFormulario(
            $datos,
            $otroStock,
            '0.25',
            [PHP_INT_MAX => ['porcentaje' => '20']]
        );

        self::assertSame(422, $respuesta->getStatusCode());
        self::assertSame($estadoAnterior, $this->estadoOperativo($datos));
    }

    /** @return array<string, int> */
    private function crearProductoAsociado(string $factor, string $costo = '1000'): array
    {
        $sufijo = str_replace('.', '', uniqid('', true));
        $stock = DB::table('stock')->insertGetId([
            'nombre' => 'Stock costo producto '.$sufijo,
            'unidad' => 'kg',
            'tipo_stock' => 'general',
            'cantidad' => '10',
            'stock_minimo' => '0',
            'stock_maximo' => '20',
            'precio_costo' => $costo,
            'moneda_costo' => 'ARS',
            'costo_origen' => $costo,
            'activo' => 1,
        ]);
        $calculador = new CalculadorCambioBaseMonetaria;
        $costoProducto = $calculador->calcularCostoProducto($costo, $factor, true);
        $producto = DB::table('productos')->insertGetId([
            'nombre' => 'Producto costo '.$sufijo,
            'cod_barras' => 'COSTO-'.$sufijo,
            'id_stock' => $stock,
            'factor_conversion' => $factor,
            'ganancia' => '0',
            'precio_final' => $costoProducto,
            'activo' => 1,
        ]);
        $lista20 = DB::table('listas_precios')->insertGetId([
            'nombre' => 'Lista 20 '.$sufijo,
            'activo' => 1,
        ]);
        $lista50 = DB::table('listas_precios')->insertGetId([
            'nombre' => 'Lista 50 '.$sufijo,
            'activo' => 1,
        ]);
        DB::table('producto_precios')->insert([
            [
                'id_producto' => $producto,
                'id_lista' => $lista20,
                'porcentaje' => '20',
                'precio' => $calculador->aplicarPorcentaje($costoProducto, '20'),
            ],
            [
                'id_producto' => $producto,
                'id_lista' => $lista50,
                'porcentaje' => '50',
                'precio' => $calculador->aplicarPorcentaje($costoProducto, '50'),
            ],
        ]);

        return [
            'stock' => $stock,
            'producto' => $producto,
            'lista_20' => $lista20,
            'lista_50' => $lista50,
        ];
    }

    private function assertLista(
        int $idProducto,
        int $idLista,
        string $porcentaje,
        string $precio
    ): void {
        $fila = DB::table('producto_precios')
            ->where('id_producto', $idProducto)
            ->where('id_lista', $idLista)
            ->firstOrFail();

        $this->assertDecimal($porcentaje, (string) $fila->porcentaje);
        $this->assertDecimal($precio, (string) $fila->precio);
    }

    private function valorStock(int $idStock, string $columna): string
    {
        $resultado = (string) DB::table('stock')->where('id', $idStock)->value($columna);

        return $resultado;
    }

    private function valorProducto(int $idProducto, string $columna): string
    {
        $resultado = (string) DB::table('productos')->where('id', $idProducto)->value($columna);

        return $resultado;
    }

    /** @param array<string, int> $datos */
    private function estadoOperativo(array $datos): array
    {
        $producto = DB::table('productos')->where('id', $datos['producto'])->firstOrFail();
        $stock = DB::table('stock')->where('id', $datos['stock'])->firstOrFail();
        $listas = DB::table('producto_precios')
            ->where('id_producto', $datos['producto'])
            ->orderBy('id_lista')
            ->get()
            ->map(static fn (object $fila): array => (array) $fila)
            ->all();

        return [
            'stock' => (array) $stock,
            'producto' => (array) $producto,
            'listas' => $listas,
        ];
    }

    private function assertDecimal(string $esperado, string $actual): void
    {
        self::assertSame(0, bccomp($esperado, $actual, 30));
    }

    /**
     * @param array<string, int> $datos
     * @param array<int, array{porcentaje: string}> $listas
     */
    private function actualizarProductoDesdeFormulario(
        array $datos,
        int $idStock,
        string $factor,
        array $listas
    ): \Illuminate\Http\JsonResponse {
        Moneda::query()->update(['es_base' => false]);
        Moneda::query()->where('codigo', 'ARS')->firstOrFail()->forceFill([
            'activa' => true,
            'es_base' => true,
            'valor_conversion' => '1',
        ])->save();
        $producto = DB::table('productos')->where('id', $datos['producto'])->firstOrFail();
        $costo = (string) DB::table('stock')->where('id', $idStock)->value('costo_origen');
        $solicitud = Request::create('/productos/'.$datos['producto'], 'PUT', [
            'nombre' => (string) $producto->nombre,
            'codigo_barras' => (string) $producto->cod_barras,
            'tipo_stock_producto' => 'general',
            'id_stock' => $idStock,
            'factor_conversion' => $factor,
            'ganancia' => '0',
            'precio_costo' => $costo,
            'moneda_costo' => 'ARS',
            'activo' => '1',
            'listas' => $listas,
        ]);
        /** @var Container $container */
        $container = app(Container::class);
        $container->instance(\PDO::class, DB::connection()->getPdo());
        $respuesta = (new ProductosController)->update(
            $datos['producto'],
            $solicitud,
            $container
        );

        return $respuesta;
    }
}
