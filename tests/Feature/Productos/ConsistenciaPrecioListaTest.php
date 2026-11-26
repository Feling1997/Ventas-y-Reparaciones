<?php

declare(strict_types=1);

namespace Tests\Feature\Productos;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Ventas\ListasPrecios\Application\GuardarPrecioProducto;
use Ventas\ListasPrecios\Infrastructure\MySQLListaPrecioRepository;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Excepciones\ConsistenciaMonetariaInvalida;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;
use Ventas\Productos\Infrastructure\MySQLProductoRepository;

final class ConsistenciaPrecioListaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_modal_tabla_nueva_venta_y_exportacion_usan_precio_persistido_con_porcentaje_cero(): void
    {
        $datos = $this->crearFantaControlada();
        self::assertTrue($this->guardarPrecioProducto()->ejecutar(
            $datos['producto'],
            $datos['lista_costo'],
            '0',
            '2.5'
        ));
        $pdo = DB::connection()->getPdo();
        $productos = new MySQLProductoRepository($pdo);
        $listas = new MySQLListaPrecioRepository($pdo);

        $filaTabla = collect($productos->listarParaVista('nombre', 'asc', $datos['lista_costo']))
            ->firstWhere('id', $datos['producto']);
        $modal = $listas->precioProductoCompleto($datos['producto'], $datos['lista_costo']);
        $nuevaVenta = $productos->obtenerPrecioPorLista($datos['producto'], $datos['lista_costo']);
        $busquedaVenta = collect($productos->buscarParaVenta(
            'FANTA-CONTROLADA',
            'codigo',
            $datos['lista_costo'],
            20
        ))->firstWhere('id', $datos['producto']);
        $exportacion = collect($listas->productosParaExportar($datos['lista_costo']))
            ->firstWhere('id', $datos['producto']);

        $this->assertDecimal('2.5', (string) ($filaTabla['precio_lista'] ?? '0'));
        $this->assertDecimal('2.5', (string) ($modal['precio'] ?? '0'));
        $this->assertDecimal('2.5', (string) ($nuevaVenta['precio'] ?? '0'));
        $this->assertDecimal('2.5', (string) ($busquedaVenta['precio'] ?? '0'));
        $this->assertDecimal('2.5', (string) ($exportacion['precio_lista'] ?? '0'));
        $this->assertDecimal('0', (string) ($nuevaVenta['porcentaje'] ?? '1'));
    }

    public function test_porcentajes_criticos_se_calculan_con_bcmath(): void
    {
        $calculador = new CalculadorCambioBaseMonetaria;
        $casos = [
            ['1000', '50', '1500'],
            ['1000', '20', '1200'],
            ['1000', '0', '1000'],
            ['1000', '-10', '900'],
            ['1000', '-50', '500'],
            ['1000', '-100', '0'],
        ];

        foreach ($casos as [$costo, $porcentaje, $esperado]) {
            $actual = $calculador->aplicarPorcentaje($costo, $porcentaje);
            $this->assertDecimal($esperado, $actual);
        }
    }

    public function test_rechaza_porcentaje_menor_que_menos_cien(): void
    {
        $calculador = new CalculadorCambioBaseMonetaria;
        $capturada = false;

        try {
            $calculador->aplicarPorcentaje('1000', '-100.01');
        } catch (ConsistenciaMonetariaInvalida) {
            $capturada = true;
        }

        self::assertTrue($capturada);
    }

    public function test_persiste_transiciones_veinte_cero_menos_diez_y_menos_cien(): void
    {
        $datos = $this->crearFantaControlada();
        $guardar = $this->guardarPrecioProducto();
        $listas = new MySQLListaPrecioRepository(DB::connection()->getPdo());

        self::assertTrue($guardar->ejecutar($datos['producto'], $datos['lista_costo'], '0', '2.5'));
        $this->assertPrecioLista($listas, $datos, '0', '2.5');

        $recargado = (new MySQLProductoRepository(DB::connection()->getPdo()))
            ->preciosProducto($datos['producto']);
        $this->assertDecimal('0', (string) $recargado[$datos['lista_costo']]['porcentaje']);

        self::assertTrue($guardar->ejecutar($datos['producto'], $datos['lista_costo'], '-10', '2.25'));
        $this->assertPrecioLista($listas, $datos, '-10', '2.25');

        self::assertTrue($guardar->ejecutar($datos['producto'], $datos['lista_costo'], '-100', '0'));
        $this->assertPrecioLista($listas, $datos, '-100', '0');

        $venta = collect((new MySQLProductoRepository(DB::connection()->getPdo()))->buscarParaVenta(
            'FANTA-CONTROLADA',
            'codigo',
            $datos['lista_costo'],
            20
        ))->firstWhere('id', $datos['producto']);
        self::assertFalse((bool) ($venta['sin_precio'] ?? true));
        $this->assertDecimal('0', (string) ($venta['precio'] ?? '-1'));
    }

    public function test_cambio_de_costo_mantiene_porcentaje_negativo(): void
    {
        $calculador = new CalculadorCambioBaseMonetaria;
        $porcentaje = '-10';
        $precioInicial = $calculador->aplicarPorcentaje('1000', $porcentaje);
        $precioActualizado = $calculador->aplicarPorcentaje('2000', $porcentaje);

        $this->assertDecimal('900', $precioInicial);
        $this->assertDecimal('1800', $precioActualizado);
        self::assertSame('-10', $porcentaje);
    }

    public function test_dos_listas_conservan_porcentajes_independientes(): void
    {
        $datos = $this->crearFantaControlada();
        $guardar = $this->guardarPrecioProducto();
        $listas = new MySQLListaPrecioRepository(DB::connection()->getPdo());

        self::assertTrue($guardar->ejecutar($datos['producto'], $datos['lista_costo'], '-10', '2.25'));
        self::assertTrue($guardar->ejecutar($datos['producto'], $datos['lista_publica'], '50', '3.75'));
        $this->assertPrecioLista($listas, $datos, '-10', '2.25');
        $publica = $listas->precioProductoCompleto($datos['producto'], $datos['lista_publica']);
        $this->assertDecimal('50', (string) ($publica['porcentaje'] ?? '0'));
        $this->assertDecimal('3.75', (string) ($publica['precio'] ?? '0'));
    }

    public function test_porcentaje_invalido_no_modifica_precio_anterior(): void
    {
        $datos = $this->crearFantaControlada();
        $guardar = $this->guardarPrecioProducto();
        $listas = new MySQLListaPrecioRepository(DB::connection()->getPdo());

        self::assertFalse($guardar->ejecutar($datos['producto'], $datos['lista_costo'], '-101', '0'));
        $this->assertPrecioLista($listas, $datos, '20', '3');
    }

    public function test_error_de_historial_revierte_porcentaje_y_precio(): void
    {
        $datos = $this->crearFantaControlada();
        $listas = new MySQLListaPrecioRepository(DB::connection()->getPdo());
        $contextoInvalido = [
            'moneda_id' => null,
            'moneda_codigo' => str_repeat('X', 1000),
            'moneda_nombre' => 'Contexto inválido',
            'moneda_simbolo' => '$',
            'moneda_decimales' => 2,
            'moneda_separador_decimal' => ',',
            'moneda_separador_miles' => '.',
            'moneda_posicion_simbolo' => 'antes',
        ];

        $guardado = $listas->guardarPrecioProducto(
            $datos['producto'],
            $datos['lista_costo'],
            '30',
            '3.25',
            $contextoInvalido
        );

        self::assertFalse($guardado);
        $this->assertPrecioLista($listas, $datos, '20', '3');
    }

    public function test_actualizar_precio_registra_historial_con_contexto_monetario(): void
    {
        $datos = $this->crearFantaControlada();
        $guardar = new GuardarPrecioProducto(
            new MySQLListaPrecioRepository(DB::connection()->getPdo()),
            new ObtenerContextoMonedaPrincipal(new EloquentMonedaRepository)
        );

        $guardado = $guardar->ejecutar(
            $datos['producto'],
            $datos['lista_costo'],
            '30',
            '3.25'
        );
        $historial = DB::table('historial_precios')
            ->where('id_producto', $datos['producto'])
            ->where('id_lista', $datos['lista_costo'])
            ->latest('id')
            ->first();

        self::assertTrue($guardado);
        self::assertNotNull($historial);
        self::assertNotNull($historial?->moneda_id);
        self::assertSame(3, strlen((string) $historial?->moneda_codigo));
        self::assertNotSame('', trim((string) $historial?->moneda_simbolo));
        $this->assertDecimal('3.25', (string) $historial?->precio_nuevo);
    }

    /** @return array<string, int> */
    private function crearFantaControlada(): array
    {
        $sufijo = str_replace('.', '', uniqid('', true));
        $stock = DB::table('stock')->insertGetId([
            'nombre' => 'Fanta controlada '.$sufijo,
            'unidad' => 'u',
            'tipo_stock' => 'propio',
            'cantidad' => '10',
            'stock_minimo' => '0',
            'stock_maximo' => '20',
            'precio_costo' => '2.5',
            'moneda_costo' => 'ARS',
            'costo_origen' => '2.5',
            'activo' => 1,
        ]);
        $producto = DB::table('productos')->insertGetId([
            'nombre' => 'Fanta x 1 Lt controlada '.$sufijo,
            'cod_barras' => 'FANTA-CONTROLADA-'.$sufijo,
            'id_stock' => $stock,
            'factor_conversion' => '1',
            'ganancia' => '0',
            'precio_final' => '2.5',
            'activo' => 1,
        ]);
        $listaCosto = DB::table('listas_precios')->insertGetId([
            'nombre' => 'Costo',
            'activo' => 1,
        ]);
        $listaPublica = DB::table('listas_precios')->insertGetId([
            'nombre' => 'PÚBLICO controlada '.$sufijo,
            'activo' => 1,
        ]);
        $listaManual = DB::table('listas_precios')->insertGetId([
            'nombre' => 'Manual controlada '.$sufijo,
            'activo' => 1,
        ]);
        DB::table('producto_precios')->insert([
            [
                'id_producto' => $producto,
                'id_lista' => $listaCosto,
                'porcentaje' => '20',
                'precio' => '3',
            ],
            [
                'id_producto' => $producto,
                'id_lista' => $listaPublica,
                'porcentaje' => '50',
                'precio' => '3.75',
            ],
            [
                'id_producto' => $producto,
                'id_lista' => $listaManual,
                'porcentaje' => '0',
                'precio' => '2.5',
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

    private function assertDecimal(string $esperado, string $actual): void
    {
        self::assertSame(0, bccomp($esperado, $actual, 30));
    }

    private function guardarPrecioProducto(): GuardarPrecioProducto
    {
        $resultado = new GuardarPrecioProducto(
            new MySQLListaPrecioRepository(DB::connection()->getPdo()),
            new ObtenerContextoMonedaPrincipal(new EloquentMonedaRepository)
        );

        return $resultado;
    }

    /** @param array<string, int> $datos */
    private function assertPrecioLista(
        MySQLListaPrecioRepository $listas,
        array $datos,
        string $porcentaje,
        string $precio
    ): void {
        $actual = $listas->precioProductoCompleto($datos['producto'], $datos['lista_costo']);

        $this->assertDecimal($porcentaje, (string) ($actual['porcentaje'] ?? '999'));
        $this->assertDecimal($precio, (string) ($actual['precio'] ?? '999'));
    }
}
