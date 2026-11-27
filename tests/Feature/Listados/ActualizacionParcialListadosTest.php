<?php

declare(strict_types=1);

namespace Tests\Feature\Listados;

use Ventas\Clientes\UI\Http\Controllers\ClientesController;
use Ventas\CuentasCorrientes\UI\Http\Controllers\CuentasCorrientesController;
use Ventas\Presupuestos\UI\Http\Controllers\PresupuestosController;
use Ventas\Productos\UI\Http\Controllers\ProductosController;
use Ventas\Stock\UI\Http\Controllers\StockController;
use Ventas\Ventas\UI\Http\Controllers\NuevaVentaController;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;

final class ActualizacionParcialListadosTest extends TestCase
{
    public function test_listados_comerciales_responden_fragmentos_sin_layout_para_ajax(): void
    {
        $casos = [
            ['/productos?sort=nombre&direction=asc', ProductosController::class, 'index'],
            ['/stock?sort=nombre&direction=asc', StockController::class, 'index'],
            ['/clientes?sort=cliente&direction=asc', ClientesController::class, 'index'],
            ['/ventas?sort=fecha&direction=desc', NuevaVentaController::class, 'consultar'],
            ['/presupuestos?sort=id&direction=desc', PresupuestosController::class, 'index'],
            ['/cuentas-corrientes?sort=vencimiento&direction=asc', CuentasCorrientesController::class, 'index'],
        ];

        foreach ($casos as [$url, $controlador, $metodo]) {
            $respuesta = $this->ejecutarIndice($url, $controlador, $metodo, true);
            $contenido = (string) $respuesta->getContent();

            self::assertStringContainsString('<thead', $contenido, $url);
            self::assertStringContainsString('<tbody', $contenido, $url);
            self::assertStringNotContainsString('<html', strtolower($contenido), $url);
            self::assertStringNotContainsString('sidebar', strtolower($contenido), $url);
        }
    }

    public function test_productos_conserva_filtros_orden_y_paginacion_en_fragmento(): void
    {
        $respuesta = $this->ejecutarIndice(
            '/productos?q=Azucar&codigo=4&stock=con_stock&activo=1&sort=nombre&direction=asc&page=1',
            ProductosController::class,
            'index',
            true
        );
        $contenido = html_entity_decode((string) $respuesta->getContent());

        self::assertStringContainsString('sort=nombre', $contenido);
        self::assertStringContainsString('direction=desc', $contenido);
        self::assertStringContainsString('q=Azucar', $contenido);
        self::assertStringContainsString('codigo=4', $contenido);
        self::assertStringContainsString('stock=con_stock', $contenido);
        self::assertStringContainsString('activo=1', $contenido);
    }

    public function test_navegacion_directa_conserva_la_vista_completa(): void
    {
        $respuesta = $this->ejecutarIndice(
            '/productos?sort=nombre&direction=asc',
            ProductosController::class,
            'index',
            false
        );

        self::assertInstanceOf(View::class, $respuesta);
        self::assertStringContainsString('<html', strtolower($respuesta->render()));
    }

    public function test_helper_comun_preserva_contenido_si_falla_ajax(): void
    {
        $contenido = (string) file_get_contents(
            base_path('src/Core/UI/Views/components/listado-ajax.blade.php')
        );

        self::assertStringContainsString('if (!respuesta.ok)', $contenido);
        self::assertStringContainsString('throw new Error', $contenido);
        self::assertStringContainsString('No fue posible actualizar el listado', $contenido);
        self::assertStringContainsString('window.history.replaceState', $contenido);
        self::assertStringContainsString("contenedor?.setAttribute('aria-busy', 'true')", $contenido);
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

            $productoAsociado = $this->contenidoIndice(
                '/productos?q='.urlencode('Producto asociado '.$sufijo),
                ProductosController::class
            );
            $stockAsociado = $this->contenidoIndice(
                '/stock?q='.urlencode($sufijo).'&tipo=asociado',
                StockController::class
            );
            $stockUnico = $this->contenidoIndice(
                '/stock?q='.urlencode($sufijo).'&tipo=unico',
                StockController::class
            );
            $stockAlertas = $this->contenidoIndice(
                '/stock?q='.urlencode($sufijo).'&tipo=alertas',
                StockController::class
            );

            self::assertStringContainsString('>Tipo<', $stockAsociado);
            self::assertStringContainsString('text-bg-light border', $productoAsociado);
            self::assertStringContainsString('text-bg-light border', $stockAsociado);
            self::assertStringContainsString('Asociado', $productoAsociado);
            self::assertStringContainsString('Asociado', $stockAsociado);
            self::assertStringContainsString('Stock asociado '.$sufijo, $stockAsociado);
            self::assertStringNotContainsString('Stock único '.$sufijo, $stockAsociado);
            self::assertStringContainsString('text-bg-primary', $stockUnico);
            self::assertStringContainsString('Único', $stockUnico);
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

    /** @param class-string $controlador */
    private function contenidoIndice(string $url, string $controlador): string
    {
        $respuesta = $this->ejecutarIndice($url, $controlador, 'index', true);
        $contenido = html_entity_decode((string) $respuesta->getContent());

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
