<?php

declare(strict_types=1);

namespace Tests\Feature\Listados;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Productos\UI\Livewire\Productos;
use Ventas\Stock\UI\Livewire\Stock;
use Ventas\Ventas\UI\Livewire\ConsultarVentas;

final class ActualizacionParcialListadosTest extends TestCase
{
    /** Consultar ventas pasó a Livewire (UI-024): los filtros y el orden viven en la dirección (#[Url]). */
    public function test_ventas_conserva_filtros_y_orden_en_la_direccion(): void
    {
        Livewire::withQueryParams(['q' => 'Cliente', 'tipo_comprobante' => '97', 'sort' => 'total', 'direction' => 'asc'])
            ->test(ConsultarVentas::class)
            ->assertSet('q', 'Cliente')
            ->assertSet('tipo', '97')
            ->assertSet('sort', 'total')
            ->assertSet('direction', 'asc')
            ->call('ordenar', 'total')
            ->assertSet('direction', 'desc');
    }

    /** Productos pasó a Livewire (UI-021): los filtros y el orden viven en la dirección (#[Url]). */
    public function test_productos_conserva_filtros_y_orden_en_la_direccion(): void
    {
        Livewire::withQueryParams(['q' => 'Azucar', 'codigo' => '4', 'stock' => 'con_stock', 'activo' => '1', 'sort' => 'nombre', 'direction' => 'desc'])
            ->test(Productos::class)
            ->assertSet('q', 'Azucar')
            ->assertSet('codigo', '4')
            ->assertSet('stock', 'con_stock')
            ->assertSet('activo', '1')
            ->assertSet('sort', 'nombre')
            ->assertSet('direction', 'desc')
            ->call('ordenar', 'nombre')
            ->assertSet('direction', 'asc');
    }

    public function test_productos_y_stock_comparten_clasificacion_y_filtros_de_tipo(): void
    {
        $sufijo = str_replace('.', '', uniqid('UXTIPO', true));
        $stocks = [];
        $productos = [];

        try {
            $stocks['asociado'] = $this->crearStockTipo('Stock asociado '.$sufijo, 'general', 12, 2);
            $stocks['unico'] = $this->crearStockTipo('Stock único '.$sufijo, 'propio', 1, 2);
            $productos[] = $this->crearProductoTipo(
                'Producto asociado '.$sufijo,
                $stocks['asociado'],
                '0.5'
            );
            $productos[] = $this->crearProductoTipo(
                'Producto asociado secundario '.$sufijo,
                $stocks['asociado'],
                '0.25'
            );
            $productos[] = $this->crearProductoTipo(
                'Producto único '.$sufijo,
                $stocks['unico'],
                '1'
            );

            $productoAsociado = html_entity_decode(Livewire::test(Productos::class)->set('q', 'Producto asociado '.$sufijo)->html());
            $stockAsociado = $this->contenidoStock($sufijo, 'asociado');
            $stockUnico = $this->contenidoStock($sufijo, 'unico');
            $stockAlertas = $this->contenidoStock($sufijo, 'alertas');

            self::assertStringContainsString("ordenar('tipo')", $stockAsociado);
            self::assertStringContainsString('>Asociado</span>', $productoAsociado);
            self::assertStringContainsString('>Asociado</span>', $stockAsociado);
            self::assertStringContainsString('Stock asociado '.$sufijo, $stockAsociado);
            self::assertStringNotContainsString('Stock único '.$sufijo, $stockAsociado);
            self::assertStringContainsString('>Único</span>', $stockUnico);
            self::assertStringContainsString('Stock único '.$sufijo, $stockUnico);
            self::assertStringNotContainsString('Stock asociado '.$sufijo, $stockUnico);
            self::assertStringContainsString('Stock único '.$sufijo, $stockAlertas);
            self::assertStringNotContainsString('Stock asociado '.$sufijo, $stockAlertas);
        } finally {
            DB::table('productos')->whereIn('id', $productos)->delete();
            DB::table('stock')->whereIn('id', array_values($stocks))->delete();
        }
    }

    /**
     * @param class-string $controlador
     */
    private function ejecutarIndice(
        string $url,
        string $controlador,
        string $metodo,
        bool $ajax
    ): Response|View {
        $solicitud = Request::create($url, 'GET');

        if ($ajax) {
            $solicitud->headers->set('X-Requested-With', 'XMLHttpRequest');
        }
        $solicitud->setLaravelSession(app('session')->driver());
        app()->instance('request', $solicitud);
        /** @var Container $container */
        $container = app(Container::class);
        /** @var Response|View $respuesta */
        $respuesta = (new $controlador)->{$metodo}($solicitud, $container);

        return $respuesta;
    }

    private function contenidoStock(string $q, string $tipo): string
    {
        $contenido = html_entity_decode(Livewire::test(Stock::class)->set('q', $q)->set('tipo', $tipo)->html());

        return $contenido;
    }

    private function crearStockTipo(string $nombre, string $tipo, float $cantidad, float $minimo): int
    {
        $id = DB::table('stock')->insertGetId([
            'nombre' => $nombre,
            'unidad' => 'unidad',
            'tipo_stock' => $tipo,
            'cantidad' => $cantidad,
            'stock_minimo' => $minimo,
            'stock_maximo' => 20,
            'precio_costo' => 100,
            'moneda_costo' => 'ARS',
            'costo_origen' => 100,
            'activo' => 1,
        ]);

        return $id;
    }

    private function crearProductoTipo(string $nombre, int $idStock, string $factor): int
    {
        $id = DB::table('productos')->insertGetId([
            'nombre' => $nombre,
            'cod_barras' => str_replace(' ', '-', $nombre),
            'id_stock' => $idStock,
            'factor_conversion' => $factor,
            'ganancia' => 0,
            'precio_final' => 100,
            'activo' => 1,
        ]);

        return $id;
    }
}
