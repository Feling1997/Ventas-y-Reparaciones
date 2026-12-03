<?php

declare(strict_types=1);

namespace Tests\Feature\Configuracion;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Ventas\Productos\UI\Livewire\Productos;
use Ventas\Productos\UI\ProductosPantalla;
use Ventas\Stock\UI\Livewire\Stock;
use Ventas\Stock\UI\StockPantalla;
use Ventas\Usuarios\Application\InicializarRbacSistema;
use Ventas\Usuarios\Infrastructure\Models\UsuarioCoreModel;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Configuracion\UI\Livewire\Financiacion;
use Ventas\Estadisticas\UI\Livewire\Estadisticas;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Configuracion\Application\ValidarCambioStockGeneral;
use Ventas\Configuracion\Infrastructure\MySQLConfiguracionRepository;
use App\Providers\ConfiguracionServiceProvider;
use Illuminate\Contracts\Container\Container;
use App\Providers\ListasPreciosServiceProvider;
use App\Providers\MonedasServiceProvider;
use App\Providers\ProductosServiceProvider;
use App\Providers\StockServiceProvider;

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
        $this->container();

        Livewire::test(Financiacion::class)
            ->assertSet('stockGeneral', true)
            ->set('stockGeneral', false)
            ->call('guardar')
            ->assertHasErrors(['general'])
            ->assertSee('No se puede desactivar Stock General')
            ->assertSet('stockGeneral', true);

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

        $productos = $this->contenidoProductos();
        $stock = $this->contenidoStock();
        $estadisticas = $this->contenidoEstadisticas();

        self::assertFalse(str_contains($productos, 'id="campo-buscarStock"'));
        self::assertFalse(str_contains($productos, 'value="general"'));
        self::assertFalse(str_contains($productos, '>Asociado</span>'));
        self::assertFalse(str_contains($productos, '>Único</span>'));
        self::assertFalse(str_contains($stock, 'value="asociado"'));
        self::assertFalse(str_contains($stock, 'value="unico"'));
        self::assertFalse(str_contains($estadisticas, 'Stocks asociados'));
        self::assertFalse(str_contains($estadisticas, 'Stocks únicos'));
    }

    public function test_activado_conserva_interfaz_existente(): void
    {
        $this->guardarEstadoConfiguracion(true);

        $productos = $this->contenidoProductos();
        $stock = $this->contenidoStock();
        $estadisticas = $this->contenidoEstadisticas();

        self::assertTrue(str_contains($productos, 'value="general"'));
        self::assertTrue(str_contains($productos, 'id="campo-buscarStock"'));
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
        $respuesta = $this->productos()->guardar(null, $this->solicitudProducto($codigo, $stockGeneral, '0.25'));
        $producto = DB::table('productos')->where('cod_barras', $codigo)->firstOrFail();
        $stock = DB::table('stock')->where('id', (int) $producto->id_stock)->firstOrFail();

        self::assertTrue($respuesta['ok'], $respuesta['mensaje']);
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
        $respuesta = $this->productos()->guardar(null, $this->solicitudProducto($codigo, $stockGeneral, '0.25'));
        $producto = DB::table('productos')->where('cod_barras', $codigo)->firstOrFail();

        self::assertTrue($respuesta['ok'], $respuesta['mensaje']);
        self::assertSame($stockGeneral, (int) $producto->id_stock);
        self::assertSame(0, bccomp('0.25', (string) $producto->factor_conversion, 6));
        self::assertSame(0, bccomp('30', (string) $producto->precio_final, 6));
    }

    public function test_stock_creado_desactivado_es_propio_aunque_manipulen_el_tipo(): void
    {
        $this->guardarEstadoConfiguracion(false);
        $nombre = 'Stock forzado '.str_replace('.', '', uniqid('', true));
        $respuesta = (new StockPantalla($this->container()))->crear([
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
        $stock = DB::table('stock')->where('nombre', $nombre)->firstOrFail();

        self::assertTrue($respuesta['ok'], $respuesta['mensaje']);
        self::assertSame('propio', (string) $stock->tipo_stock);
        self::assertSame(0, bccomp('5', (string) $stock->cantidad, 6));
    }

    public function test_editar_producto_propio_desactivado_reutiliza_su_stock(): void
    {
        $this->guardarEstadoConfiguracion(false);
        $codigo = 'SG-EDIT-'.str_replace('.', '', uniqid('', true));
        $creacion = $this->productos()->guardar(null, $this->solicitudProducto($codigo, 999999, '0.5'));
        $productoAntes = DB::table('productos')->where('cod_barras', $codigo)->firstOrFail();
        $stockAntes = (int) $productoAntes->id_stock;
        $solicitud = array_replace($this->solicitudProducto($codigo, 999999, '0.25'), ['nombre' => 'Producto editado '.$codigo, 'precio_costo' => '200']);
        $respuesta = $this->productos()->guardar((int) $productoAntes->id, $solicitud);
        $productoDespues = DB::table('productos')->where('id', (int) $productoAntes->id)->firstOrFail();
        $stockDespues = DB::table('stock')->where('id', $stockAntes)->firstOrFail();

        self::assertTrue($creacion['ok'], $creacion['mensaje']);
        self::assertTrue($respuesta['ok'], $respuesta['mensaje']);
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
        $solicitud['listas'] = [PHP_INT_MAX => ['porcentaje' => '20']];

        $respuesta = $this->productos()->guardar(null, $solicitud);

        self::assertFalse($respuesta['ok']);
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

    /** @return array<string, mixed> */
    private function solicitudProducto(string $codigo, int $idStock, string $factor): array
    {
        $solicitud = [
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
        ];

        return $solicitud;
    }

    /** Estadísticas pasó a Livewire (UI-016): se toma el HTML que dibuja el componente. */
    private function contenidoEstadisticas(): string
    {
        $this->container();
        $contenido = Livewire::test(Estadisticas::class)->html();

        return $contenido;
    }

    /** Productos pasó a Livewire (UI-021): HTML del listado con el formulario de alta abierto. */
    private function contenidoProductos(): string
    {
        $this->container();
        $this->comoSistema();
        $contenido = html_entity_decode(Livewire::test(Productos::class)->call('nuevo')->assertSet('panelAbierto', true)->html());

        return $contenido;
    }

    /** Stock pasó a Livewire (UI-022). */
    private function contenidoStock(): string
    {
        $this->container();
        $this->comoSistema();
        $contenido = html_entity_decode(Livewire::test(Stock::class)->html());

        return $contenido;
    }

    private function productos(): ProductosPantalla
    {
        $productos = new ProductosPantalla($this->container());

        return $productos;
    }

    private function comoSistema(): void
    {
        app(InicializarRbacSistema::class)->ejecutar();
        $sistema = UsuarioCoreModel::query()->where('usuario', 'sistema')->firstOrFail();
        session(['usuario_logueado' => ['id' => (int) $sistema->id, 'usuario' => 'sistema']]);
    }

    private function container(): Container
    {
        /** @var Container $container */
        $container = app(Container::class);
        $container->instance(\PDO::class, DB::connection()->getPdo());
        $this->app->register(ConfiguracionServiceProvider::class, true);
        $this->app->register(MonedasServiceProvider::class, true);
        $this->app->register(StockServiceProvider::class, true);
        $this->app->register(ListasPreciosServiceProvider::class, true);
        $this->app->register(ProductosServiceProvider::class, true);

        return $container;
    }
}
