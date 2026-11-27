<?php

declare(strict_types=1);

namespace Tests\Feature\Productos;

use Ventas\Productos\UI\Http\Controllers\ProductosController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;
use Ventas\Productos\Infrastructure\MySQLProductoRepository;

final class FormatoPorcentajeYBusquedaCodigoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_presenta_porcentajes_sin_ceros_decimales_innecesarios(): void
    {
        $casos = [
            '20.0000' => '20',
            '0.0000' => '0',
            '-10.0000' => '-10',
            '45.5000' => '45.5',
            '12.2500' => '12.25',
            '-2.7500' => '-2.75',
        ];

        foreach ($casos as $origen => $esperado) {
            self::assertSame($esperado, $this->formatearPorcentaje($origen));
        }
    }

    public function test_filtro_codigo_compara_el_texto_completo_y_preserva_ceros_iniciales(): void
    {
        $productos = [
            ['id' => 1, 'cod_barras' => '11', 'nombre' => 'Código 11', 'activo' => true],
            ['id' => 2, 'cod_barras' => '1111', 'nombre' => 'Código 1111', 'activo' => true],
            ['id' => 3, 'cod_barras' => '211', 'nombre' => 'Código 211', 'activo' => true],
            ['id' => 4, 'cod_barras' => '011', 'nombre' => 'Código 011', 'activo' => true],
            ['id' => 5, 'cod_barras' => 'ABC11', 'nombre' => 'Código ABC11', 'activo' => true],
        ];

        self::assertSame(['11'], $this->codigos($this->filtrarPorCodigo($productos, '11')));
        self::assertSame(['1111'], $this->codigos($this->filtrarPorCodigo($productos, '1111')));
        self::assertSame(['011'], $this->codigos($this->filtrarPorCodigo($productos, '011')));
        self::assertCount(5, $this->filtrarPorCodigo($productos, ''));
    }

    public function test_buscador_general_conserva_coincidencia_parcial_por_nombre(): void
    {
        $sufijo = str_replace('.', '', uniqid('', true));
        $stock = DB::table('stock')->insertGetId([
            'nombre' => 'Stock búsqueda '.$sufijo,
            'unidad' => 'u',
            'tipo_stock' => 'propio',
            'cantidad' => '10',
            'stock_minimo' => '0',
            'stock_maximo' => '20',
            'precio_costo' => '100',
            'moneda_costo' => 'ARS',
            'costo_origen' => '100',
            'activo' => 1,
        ]);
        $ids = [];

        foreach (['Fanta x 1 Lt ', 'Fanta Naranja '] as $indice => $nombre) {
            $ids[] = DB::table('productos')->insertGetId([
                'nombre' => $nombre.$sufijo,
                'cod_barras' => 'FANTA-BUSQUEDA-'.$indice.'-'.$sufijo,
                'id_stock' => $stock,
                'factor_conversion' => '1',
                'ganancia' => '0',
                'precio_final' => '100',
                'activo' => 1,
            ]);
        }

        $productos = (new MySQLProductoRepository(DB::connection()->getPdo()))
            ->buscarParaVenta('Fanta', 'texto', 0, 20);
        $encontrados = array_map('intval', array_column($productos, 'id'));

        self::assertContains($ids[0], $encontrados);
        self::assertContains($ids[1], $encontrados);
    }

    /**
     * @param array<int, array<string, mixed>> $productos
     * @return array<int, array<string, mixed>>
     */
    private function filtrarPorCodigo(array $productos, string $codigo): array
    {
        $metodo = new ReflectionMethod(ProductosController::class, 'filtrarProductos');
        $resultado = $metodo->invoke(new ProductosController, $productos, $codigo, '', '');

        return is_array($resultado) ? $resultado : [];
    }

    /** @param array<int, array<string, mixed>> $productos */
    private function codigos(array $productos): array
    {
        $resultado = array_map('strval', array_column($productos, 'cod_barras'));

        return $resultado;
    }

    private function formatearPorcentaje(string $porcentaje): string
    {
        $metodo = new ReflectionMethod(ProductosController::class, 'formatearPorcentajeFormulario');
        $resultado = $metodo->invoke(new ProductosController, $porcentaje);

        return is_string($resultado) ? $resultado : '';
    }
}
