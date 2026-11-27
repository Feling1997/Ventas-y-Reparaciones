<?php

declare(strict_types=1);

namespace Tests\Feature\Configuracion;

use Ventas\Configuracion\UI\Http\Controllers\ConfiguracionController;
use Ventas\Estadisticas\UI\Http\Controllers\EstadisticasController;
use Ventas\Productos\UI\Http\Controllers\ProductosController;
use Ventas\Stock\UI\Http\Controllers\StockController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Tests\TestCase;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Configuracion\Application\ValidarCambioStockGeneral;
use Ventas\Configuracion\Infrastructure\MySQLConfiguracionRepository;
use Ventas\Configuracion\Infrastructure\RegistroConfiguracion;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Infrastructure\RegistroListasPrecios;
use Ventas\Monedas\Infrastructure\RegistroMonedas;
use Ventas\Productos\Infrastructure\RegistroProductos;
use Ventas\Stock\Infrastructure\RegistroStock;

final class StockGeneralGlobalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_instalaciones_existentes_conservan_stock_general_activado_por_defecto(): void
    {
        DB::table('configuraciones')->where('clave', 'stock_general_habilitado')->delete();
        $repositorio = new MySQLConfiguracionRepository(
            DB::connection()->getPdo(),
            storage_path('app/configuracion-inexistente-prueba.json'),
            storage_path('app/arca-inexistente-prueba.php')
        );

        self::assertTrue($repositorio->stockGeneralHabilitado());
    }

    public function test_no_permite_desactivar_si_existen_productos_asociados(): void
    {
        $this->guardarEstadoConfiguracion(true);
        $dependencia = $this->crearDependenciaGeneral();
        $estadoAnterior = $this->estadoDependencia($dependencia);
        $solicitud = Request::create('/configuracion', 'POST', [
            'ventas_interes_predeterminado' => '0',
            'ventas_tipo_interes_predeterminado' => 'TOTAL',
            'ventas_cuotas_maximas' => '12',
            'ventas_aviso_vencimiento_dias' => '3',
        ]);
        $respuesta = (new ConfiguracionController)->guardar($solicitud, $this->container());

        self::assertSame(409, $respuesta->getStatusCode());
        self::assertStringContainsString('No se puede desactivar Stock General', (string) $respuesta->getContent());
        self::assertSame('1', $this->valorConfiguracion());
        self::assertSame($estadoAnterior, $this->estadoDependencia($dependencia));
    }

    public function test_permite_validar_desactivacion_cuando_no_hay_dependencias(): void
    {
        $this->guardarEstadoConfiguracion(true);
        DB::table('stock')->where('tipo_stock', 'general')->update(['tipo_stock' => 'propio']);
        /** @var ValidarCambioStockGeneral $validar */
        $validar = $this->container()->get(ValidarCambioStockGeneral::class);

        $validar->ejecutar(false);

        self::assertTrue(true);
    }

    public function test_desactivado_oculta_interfaz_de_asociacion_y_tipos(): void
    {
        $this->guardarEstadoConfiguracion(false);
        /** @var ConsultarStockGeneralHabilitado $consultar */
        $consultar = $this->container()->get(ConsultarStockGeneralHabilitado::class);

        self::assertSame('0', $this->valorConfiguracion());
        self::assertFalse($consultar->ejecutar());

        $productos = $this->contenidoIndice('/productos', ProductosController::class);
        $stock = $this->contenidoVistaStock(false);
        $estadisticas = $this->contenidoIndice('/estadisticas', EstadisticasController::class);

        self::assertFalse(str_contains($productos, 'id="buscarStockGeneral"'));
        self::assertFalse(str_contains($productos, '>Asociado<'));
        self::assertFalse(str_contains($productos, '>Único<'));
        self::assertFalse(str_contains($stock, 'value="asociado"'));
        self::assertFalse(str_contains($stock, 'value="unico"'));
        self::assertFalse(str_contains($estadisticas, 'Stocks asociados'));
        self::assertFalse(str_contains($estadisticas, 'Stocks únicos'));
    }

    public function test_activado_conserva_interfaz_existente(): void
    {
        $this->guardarEstadoConfiguracion(true);

        $productos = $this->contenidoIndice('/productos', ProductosController::class);
        $stock = $this->contenidoVistaStock(true);
        $estadisticas = $this->contenidoIndice('/estadisticas', EstadisticasController::class);

        self::assertTrue(str_contains($productos, 'data-stock-type-option="general"'));
        self::assertTrue(str_contains($productos, 'id="buscarStockGeneral"'));
        self::assertTrue(str_contains($stock, 'value="asociado"'));
        self::assertTrue(str_contains($stock, 'value="unico"'));
        self::assertTrue(str_contains($estadisticas, 'Stocks asociados'));
        self::assertTrue(str_contains($estadisticas, 'Stocks únicos'));
    }

    public function test_desactivado_fuerza_stock_propio_y_factor_uno_ante_parametros_manipulados(): void
    {
        $this->guardarEstadoConfiguracion(false);
        $stockGeneral = $this->crearStock('general');
        $codigo = 'SG-OFF-'.str_replace('.', '', uniqid('', true));
        $respuesta = (new ProductosController)->store(
            $this->solicitudProducto($codigo, $stockGeneral, '0.25'),
            $this->container()
        );
        $producto = DB::table('productos')->where('cod_barras', $codigo)->firstOrFail();
        $stock = DB::table('stock')->where('id', (int) $producto->id_stock)->firstOrFail();

        self::assertSame(201, $respuesta->getStatusCode(), (string) $respuesta->getContent());
        self::assertNotSame($stockGeneral, (int) $producto->id_stock);
        self::assertSame('propio', (string) $stock->tipo_stock);
        self::assertSame(0, bccomp('1', (string) $producto->factor_conversion, 6));
        self::assertSame(0, bccomp('120', (string) $producto->precio_final, 6));
    }

    public function test_activado_conserva_asociacion_y_factor_solicitados(): void
    {
        $this->guardarEstadoConfiguracion(true);
        $stockGeneral = $this->crearStock('general');
        $codigo = 'SG-ON-'.str_replace('.', '', uniqid('', true));
        $respuesta = (new ProductosController)->store(
            $this->solicitudProducto($codigo, $stockGeneral, '0.25'),
            $this->container()
        );
        $producto = DB::table('productos')->where('cod_barras', $codigo)->firstOrFail();

        self::assertSame(201, $respuesta->getStatusCode(), (string) $respuesta->getContent());
        self::assertSame($stockGeneral, (int) $producto->id_stock);
        self::assertSame(0, bccomp('0.25', (string) $producto->factor_conversion, 6));
        self::assertSame(0, bccomp('30', (string) $producto->precio_final, 6));
    }

    public function test_stock_creado_desactivado_es_propio_aunque_manipulen_el_tipo(): void
    {
        $this->guardarEstadoConfiguracion(false);
        $nombre = 'Stock forzado '.str_replace('.', '', uniqid('', true));
        $solicitud = Request::create('/stock', 'POST', [
            'nombre' => $nombre,
            'unidad' => 'kg',
            'cantidad' => '5',
            'precio_costo' => '100',
            'moneda_costo' => 'ARS',
            'stock_minimo' => '1',
            'stock_maximo' => '10',
            'tipo_stock' => 'general',
            'activo' => '1',
        ]);
        $respuesta = (new StockController)->store($solicitud, $this->container());
        $stock = DB::table('stock')->where('nombre', $nombre)->firstOrFail();

        self::assertSame(201, $respuesta->getStatusCode(), (string) $respuesta->getContent());
        self::assertSame('propio', (string) $stock->tipo_stock);
        self::assertSame(0, bccomp('5', (string) $stock->cantidad, 6));
    }

    public function test_editar_producto_propio_desactivado_reutiliza_su_stock(): void
    {
        $this->guardarEstadoConfiguracion(false);
        $codigo = 'SG-EDIT-'.str_replace('.', '', uniqid('', true));
        $controlador = new ProductosController;
        $creacion = $controlador->store(
            $this->solicitudProducto($codigo, 999999, '0.5'),
            $this->container()
        );
        $productoAntes = DB::table('productos')->where('cod_barras', $codigo)->firstOrFail();
        $stockAntes = (int) $productoAntes->id_stock;
        $solicitud = $this->solicitudProducto($codigo, 999999, '0.25');
        $solicitud->merge(['nombre' => 'Producto editado '.$codigo, 'precio_costo' => '200']);
        $respuesta = $controlador->update((int) $productoAntes->id, $solicitud, $this->container());
        $productoDespues = DB::table('productos')->where('id', (int) $productoAntes->id)->firstOrFail();
        $stockDespues = DB::table('stock')->where('id', $stockAntes)->firstOrFail();

        self::assertSame(201, $creacion->getStatusCode(), (string) $creacion->getContent());
        self::assertSame(200, $respuesta->getStatusCode(), (string) $respuesta->getContent());
        self::assertSame($stockAntes, (int) $productoDespues->id_stock);
        self::assertSame(0, bccomp('1', (string) $productoDespues->factor_conversion, 6));
        self::assertSame(0, bccomp('200', (string) $stockDespues->precio_costo, 6));
        self::assertSame(0, bccomp('240', (string) $productoDespues->precio_final, 6));
    }

    public function test_error_de_listas_revierte_producto_y_stock_propio_completos(): void
    {
        $this->guardarEstadoConfiguracion(false);
        $codigo = 'SG-ROLLBACK-'.str_replace('.', '', uniqid('', true));
        $solicitud = $this->solicitudProducto($codigo, 999999, '0.5');
        $solicitud->merge([
            'listas' => [PHP_INT_MAX => ['porcentaje' => '20']],
        ]);

        $respuesta = (new ProductosController)->store($solicitud, $this->container());

        self::assertSame(422, $respuesta->getStatusCode(), (string) $respuesta->getContent());
        self::assertFalse(DB::table('productos')->where('cod_barras', $codigo)->exists());
        self::assertFalse(DB::table('stock')->where('nombre', 'Producto '.$codigo)->exists());
    }

    private function guardarEstadoConfiguracion(bool $habilitado): void
    {
        DB::table('configuraciones')->updateOrInsert(
            ['clave' => 'stock_general_habilitado'],
            [
                'valor' => $habilitado ? '1' : '0',
                'tipo' => 'booleano',
                'grupo' => 'stock',
            ]
        );
    }

    private function valorConfiguracion(): string
    {
        $valor = (string) DB::table('configuraciones')
            ->where('clave', 'stock_general_habilitado')
            ->value('valor');

        return $valor;
    }

    /** @return array{stock: int, producto: int} */
    private function crearDependenciaGeneral(): array
    {
        $stock = $this->crearStock('general');
        $sufijo = str_replace('.', '', uniqid('', true));
        $producto = DB::table('productos')->insertGetId([
            'nombre' => 'Producto dependencia '.$sufijo,
            'cod_barras' => 'DEPENDENCIA-'.$sufijo,
            'id_stock' => $stock,
            'factor_conversion' => '0.5',
            'ganancia' => '20',
            'precio_final' => '60',
            'activo' => 1,
        ]);

        return ['stock' => $stock, 'producto' => $producto];
    }

    private function crearStock(string $tipo): int
    {
        $sufijo = str_replace('.', '', uniqid('', true));
        $id = DB::table('stock')->insertGetId([
            'nombre' => 'Stock global '.$sufijo,
            'unidad' => 'unidad',
            'tipo_stock' => $tipo,
            'cantidad' => '10',
            'stock_minimo' => '0',
            'stock_maximo' => '20',
            'precio_costo' => '100',
            'moneda_costo' => 'ARS',
            'costo_origen' => '100',
            'activo' => 1,
        ]);

        return $id;
    }

    /** @param array{stock: int, producto: int} $dependencia */
    private function estadoDependencia(array $dependencia): array
    {
        $estado = [
            'stock' => (array) DB::table('stock')->where('id', $dependencia['stock'])->firstOrFail(),
            'producto' => (array) DB::table('productos')->where('id', $dependencia['producto'])->firstOrFail(),
        ];

        return $estado;
    }

    private function solicitudProducto(string $codigo, int $idStock, string $factor): Request
    {
        $solicitud = Request::create('/productos', 'POST', [
            'nombre' => 'Producto '.$codigo,
            'codigo_barras' => $codigo,
            'precio_costo' => '100',
            'moneda_costo' => 'ARS',
            'ganancia' => '20',
            'tipo_stock_producto' => 'general',
            'id_stock' => (string) $idStock,
            'factor_conversion' => $factor,
            'activo' => '1',
            'listas' => [],
        ]);

        return $solicitud;
    }

    /** @param class-string $controlador */
    private function contenidoIndice(string $url, string $controlador): string
    {
        $solicitud = Request::create($url, 'GET');
        $solicitud->setLaravelSession(app('session.store'));
        $respuesta = (new $controlador)->index($solicitud, $this->container());
        $contenido = $respuesta instanceof View
            ? $respuesta->render()
            : (string) $respuesta->getContent();

        return html_entity_decode($contenido);
    }

    private function contenidoVistaStock(bool $stockGeneralHabilitado): string
    {
        $stocks = new LengthAwarePaginator([], 0, 10, 1, ['path' => '/stock']);
        $contenido = view('stock::index', [
            'q' => '',
            'stocks' => $stocks,
            'resumenAlertas' => ['total' => 0, 'pendientes' => 0, 'activos' => 0],
            'monedasStock' => [],
            'activo' => '',
            'tipo' => '',
            'costosStock' => [],
            'monedaPrincipal' => ['codigo' => 'ARS'],
            'stockPuedeEliminar' => [],
            'sort' => 'nombre',
            'direction' => 'asc',
            'stockGeneralHabilitado' => $stockGeneralHabilitado,
        ])->render();

        return html_entity_decode($contenido);
    }

    private function container(): Container
    {
        /** @var Container $container */
        $container = app(Container::class);
        $container->instance(\PDO::class, DB::connection()->getPdo());
        RegistroConfiguracion::registrar($container);
        RegistroMonedas::registrar($container);
        RegistroStock::registrar($container);
        RegistroListasPrecios::registrar($container);
        RegistroProductos::registrar($container);

        return $container;
    }
}
