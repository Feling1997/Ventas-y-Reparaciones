<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use App\Providers\ConfiguracionServiceProvider;
use Illuminate\Contracts\Container\Container;
use App\Providers\ListasPreciosServiceProvider;
use App\Providers\MonedasServiceProvider;
use App\Providers\ProductosServiceProvider;
use Ventas\Productos\UI\Livewire\Productos;
use App\Providers\StockServiceProvider;
use Ventas\Stock\UI\Livewire\Stock;
use Ventas\Usuarios\Application\InicializarRbacSistema;
use Ventas\Usuarios\Infrastructure\Models\UsuarioCoreModel;

/**
 * UI-021 y UI-022: Productos y Stock en Livewire, con los mismos URI, nombres y middleware,
 * sin JavaScript propio, sin las rutas JSON retiradas y con las acciones sujetas a permisos.
 */
final class ProductosStockLivewireTest extends TestCase
{
    use DatabaseTransactions;

    private const AUTENTICACION = 'Ventas\\Auth\\UI\\Http\\Middleware\\VerificarAutenticacionSistema';

    private const PERMISO_RUTA = 'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoRutaSistema';

    public function test_las_rutas_son_livewire_con_el_mismo_uri_y_middleware(): void
    {
        foreach (['productos.index' => ['productos', 'productos::productos'], 'stock.index' => ['stock', 'stock::stock']] as $nombre => [$uri, $componente]) {
            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertNotNull($ruta, $nombre);
            $this->assertSame($uri, $ruta->uri());
            $this->assertSame($componente, $ruta->getAction('livewire_component'));
            $this->assertContains(self::AUTENTICACION, $ruta->gatherMiddleware());
            $this->assertContains(self::PERMISO_RUTA, $ruta->gatherMiddleware());
        }
    }

    public function test_se_retiraron_las_rutas_y_vistas_viejas(): void
    {
        foreach ([
            'productos.buscar', 'productos.autocompletar', 'productos.store', 'productos.mostrar', 'productos.update', 'productos.activo',
            'productos.destroy', 'stock.buscar', 'stock.autocompletar', 'stock.faltantes', 'stock.alertas', 'stock.alertas.leidas', 'stock.alertas.leida',
            'stock.store', 'stock.mostrar', 'stock.update', 'stock.sumar', 'stock.destroy',
        ] as $nombre) {
            $this->assertNull(Route::getRoutes()->getByName($nombre), $nombre);
        }

        // UI-004: la consulta de alertas del aviso del layout anterior se retiró junto con StockController.
        $this->assertFileDoesNotExist(base_path('src/Stock/UI/Http/Controllers/StockController.php'));

        foreach (['src/Productos/UI/Views/index.blade.php', 'src/Productos/UI/Http/Controllers/ProductosController.php', 'src/Stock/UI/Views/index.blade.php'] as $archivo) {
            $this->assertFileDoesNotExist(base_path($archivo));
        }
    }

    public function test_las_vistas_nuevas_no_tienen_javascript_propio(): void
    {
        foreach (['src/Productos/UI/Views/livewire/productos.blade.php', 'src/Stock/UI/Views/livewire/stock.blade.php'] as $vista) {
            $contenido = (string) file_get_contents(base_path($vista));
            $this->assertStringNotContainsString('<script', $contenido, $vista);
            $this->assertStringNotContainsString('<style', $contenido, $vista);
            $this->assertStringNotContainsString('x-data', $contenido, $vista);
        }
    }

    public function test_sin_permiso_no_se_abre_el_alta_ni_se_ajusta_el_stock(): void
    {
        $this->container();

        Livewire::test(Productos::class)
            ->call('nuevo')
            ->assertSet('panelAbierto', false)
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.')
            ->assertDontSee('Nuevo producto');

        Livewire::test(Stock::class)
            ->call('abrirAjuste', 1)
            ->assertSet('ajustandoId', null)
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.');
    }

    public function test_stock_crea_ajusta_cambia_estado_y_elimina(): void
    {
        $this->container();
        $this->comoSistema();
        $nombre = 'Stock UI-022 ' . str_replace('.', '', uniqid('', true));

        $prueba = Livewire::test(Stock::class)
            ->call('nuevo')
            ->assertSet('panelAbierto', true)
            ->set('formulario.nombre', $nombre)
            ->set('formulario.cantidad', '5')
            ->set('formulario.precio_costo', '100')
            ->set('formulario.moneda_costo', 'ARS')
            ->call('guardar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Stock guardado.')
            ->assertSet('panelAbierto', false);

        $id = (int) DB::table('stock')->where('nombre', $nombre)->value('id');
        $this->assertGreaterThan(0, $id);

        $prueba->call('abrirAjuste', $id)
            ->set('ajusteCantidad', '-10')
            ->call('ajustar')
            ->assertHasErrors(['ajusteCantidad'])
            ->assertSee('El stock no puede quedar negativo.')
            ->set('ajusteCantidad', '3')
            ->call('ajustar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Stock actualizado correctamente.')
            ->assertSet('ajustandoId', null);

        $this->assertSame(0, bccomp('8', (string) DB::table('stock')->where('id', $id)->value('cantidad'), 3));

        $prueba->call('alternarActivo', $id)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Stock actualizado.');
        // propio: no pregunta por productos asociados
        $this->assertSame(0, (int) DB::table('stock')->where('id', $id)->value('activo'));

        // Un stock sin productos ni movimientos se puede eliminar.
        $libre = (int) DB::table('stock')->insertGetId([
            'nombre' => 'Libre ' . $nombre, 'unidad' => 'unidad', 'tipo_stock' => 'propio', 'cantidad' => 0,
            'stock_minimo' => 0, 'stock_maximo' => 0, 'precio_costo' => 1, 'moneda_costo' => 'ARS', 'costo_origen' => 1, 'activo' => 1,
        ]);
        $prueba->call('pedirEliminar', $libre)
            ->assertSee('¿Eliminar este ítem de stock?')
            ->call('responder', true)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Stock eliminado.');
        $this->assertFalse(DB::table('stock')->where('id', $libre)->exists());
    }

    /** UI-035: los buscadores no muestran nada hasta que se escribe la primera letra. */
    public function test_stock_asociado_no_lista_nada_hasta_escribir(): void
    {
        $this->container();
        $this->comoSistema();
        DB::table('configuraciones')->updateOrInsert(['clave' => 'stock_general_habilitado'], ['valor' => '1', 'tipo' => 'booleano', 'grupo' => 'stock']);

        Livewire::test(Productos::class)
            ->call('nuevo')
            ->set('formulario.tipo_stock_producto', 'general')
            ->assertViewHas('stocks', [])
            ->assertDontSee('Sin stocks generales.')
            ->set('buscarStock', 'zzz-no-existe-' . uniqid())
            ->assertSee('Sin stocks generales.');
    }

    public function test_productos_valida_crea_cambia_estado_y_elimina(): void
    {
        $this->container();
        $this->comoSistema();
        DB::table('configuraciones')->updateOrInsert(['clave' => 'stock_general_habilitado'], ['valor' => '0', 'tipo' => 'booleano', 'grupo' => 'stock']);
        $codigo = 'UI021-' . str_replace('.', '', uniqid('', true));

        $prueba = Livewire::test(Productos::class)
            ->call('nuevo')
            ->call('guardar')
            ->assertSet('errorCodigo', 'El código es obligatorio.')
            ->set('formulario.codigo_barras', $codigo)
            ->set('formulario.nombre', 'Producto ' . $codigo)
            ->set('formulario.precio_costo', '100')
            ->set('formulario.moneda_costo', 'ARS')
            ->call('guardar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Producto guardado.')
            ->assertSet('panelAbierto', false);

        $id = (int) DB::table('productos')->where('cod_barras', $codigo)->value('id');
        $this->assertGreaterThan(0, $id);

        $prueba->call('nuevo')
            ->set('formulario.codigo_barras', $codigo)
            ->set('formulario.nombre', 'Otro ' . $codigo)
            ->set('formulario.precio_costo', '50')
            ->set('formulario.moneda_costo', 'ARS')
            ->call('guardar')
            ->assertSet('errorCodigo', '⚠ El código de barras ya está en uso.')
            ->assertSet('panelAbierto', true)
            ->call('cerrar');

        $prueba->call('editar', $id)
            ->assertSet('formulario.codigo_barras', $codigo)
            ->call('cerrar')
            ->call('alternarActivo', $id)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Producto actualizado.');
        $this->assertSame(0, (int) DB::table('productos')->where('id', $id)->value('activo'));

        $prueba->call('pedirEliminar', $id)
            ->call('eliminar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Producto eliminado.');
        $this->assertFalse(DB::table('productos')->where('id', $id)->exists());
    }

    /** UI-036: desde la campana del encabezado se entra al stock con la lista de alertas abierta. */
    public function test_la_campana_abre_las_alertas_de_stock(): void
    {
        $this->container();
        $this->comoSistema();

        Livewire::withQueryParams(['alertas' => 1])->test(Stock::class)
            ->assertSet('alertasAbiertas', true)
            ->assertSee('Alertas de stock');

        $base = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/base.blade.php'));
        $this->assertStringContainsString('popovertarget="alertas-sistema"', $base);
        $this->assertStringContainsString("url('/stock') }}?alertas=1", $base);
        $this->assertStringContainsString("url('/cuentas-corrientes') }}?vencidas=1", $base);
    }

    public function test_listados_paginan_de_a_25(): void
    {
        $this->container();
        $sufijo = str_replace('.', '', uniqid('PAG', true));

        for ($i = 1; $i <= 26; $i++) {
            DB::table('stock')->insert([
                'nombre' => sprintf('Paginado %s %02d', $sufijo, $i), 'unidad' => 'unidad', 'tipo_stock' => 'propio', 'cantidad' => 1,
                'stock_minimo' => 0, 'stock_maximo' => 0, 'precio_costo' => 1, 'moneda_costo' => 'ARS', 'costo_origen' => 1, 'activo' => 1,
            ]);
        }

        Livewire::test(Stock::class)
            ->set('porPagina', 25)
            ->set('q', 'Paginado ' . $sufijo)
            ->assertSee('Página 1 de 2')
            ->assertSee('Paginado ' . $sufijo . ' 25')
            ->assertDontSee('Paginado ' . $sufijo . ' 26')
            ->call('nextPage')
            ->assertSee('Paginado ' . $sufijo . ' 26');
    }

    private function comoSistema(): void
    {
        app(InicializarRbacSistema::class)->ejecutar();
        $sistema = UsuarioCoreModel::query()->where('usuario', 'sistema')->firstOrFail();
        session(['usuario_logueado' => ['id' => (int) $sistema->id, 'usuario' => 'sistema']]);
    }

    private function container(): void
    {
        /** @var Container $container */
        $container = app(Container::class);
        $container->instance(\PDO::class, DB::connection()->getPdo());
        $this->app->register(ConfiguracionServiceProvider::class, true);
        $this->app->register(MonedasServiceProvider::class, true);
        $this->app->register(StockServiceProvider::class, true);
        $this->app->register(ListasPreciosServiceProvider::class, true);
        $this->app->register(ProductosServiceProvider::class, true);
    }
}
