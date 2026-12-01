<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Ventas\UI\Livewire\ConsultarVentas;
use Ventas\Ventas\UI\Livewire\DetalleVenta;
use Ventas\Ventas\UI\Livewire\NuevaVenta;

/**
 * UI-024: Nueva venta, Consultar ventas y el detalle en Livewire, con los mismos URI, nombres y middleware,
 * sin JavaScript propio y sin las rutas JSON del carrito. El carrito vive en la sesión: estas pruebas no escriben en la base.
 */
final class VentasLivewireTest extends TestCase
{
    private const AUTENTICACION = 'Ventas\\Auth\\UI\\Http\\Middleware\\VerificarAutenticacionSistema';

    private const PERMISO_RUTA = 'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoRutaSistema';

    public function test_las_rutas_son_livewire_con_el_mismo_uri_y_middleware(): void
    {
        $rutas = [
            'ventas.consultar' => ['ventas', 'ventas::consultar-ventas'],
            'ventas.nueva' => ['ventas/nueva', 'ventas::nueva-venta'],
            'ventas.show' => ['ventas/{id}', 'ventas::detalle-venta'],
        ];

        foreach ($rutas as $nombre => [$uri, $componente]) {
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
            'ventas.productos', 'ventas.clientes', 'ventas.carrito', 'ventas.carrito.agregar', 'ventas.carrito.actualizar',
            'ventas.carrito.quitar', 'ventas.carrito.vaciar', 'ventas.confirmar',
        ] as $nombre) {
            $this->assertNull(Route::getRoutes()->getByName($nombre), $nombre);
        }

        $this->assertNotNull(Route::getRoutes()->getByName('ventas.imprimir'));

        foreach ([
            'src/Ventas/UI/Views/nueva.blade.php', 'src/Ventas/UI/Views/consultar.blade.php', 'src/Ventas/UI/Views/show.blade.php',
            'tests/Js/nueva-venta-pos.test.mjs',
        ] as $archivo) {
            $this->assertFileDoesNotExist(base_path($archivo));
        }
    }

    public function test_las_vistas_nuevas_no_tienen_javascript_propio(): void
    {
        foreach (['nueva-venta', 'consultar-ventas', 'detalle-venta'] as $vista) {
            $contenido = (string) file_get_contents(base_path('src/Ventas/UI/Views/livewire/' . $vista . '.blade.php'));
            $this->assertStringNotContainsString('<script', $contenido, $vista);
            $this->assertStringNotContainsString('<style', $contenido, $vista);
        }

        // Nueva venta usa Alpine solo para teclado y foco (DEC-2026-11-30-01); las otras dos no lo necesitan.
        $nueva = (string) file_get_contents(base_path('src/Ventas/UI/Views/livewire/nueva-venta.blade.php'));
        $this->assertStringContainsString('x-on:enfocar.window', $nueva);
        $this->assertStringContainsString('x-on:keydown.f4.window.prevent="$wire.pedirCobro()"', $nueva);
        $this->assertStringContainsString("\$wire.abrirBuscador()", $nueva);
    }

    public function test_nueva_venta_valida_sin_escribir(): void
    {
        session()->forget('carrito');

        Livewire::test(NuevaVenta::class)
            ->assertSee('Buscá o escaneá un artículo para comenzar.')
            ->assertSee('Resumen')
            ->assertSee('(F4)')
            ->assertSee('(F12)')
            ->call('vaciar')
            ->assertDispatched('enfocar', id: 'campo-codigo')
            ->call('pedirCobro')
            ->assertSet('cobrando', false)
            ->assertHasErrors(['codigo'])
            ->assertNotDispatched('aviso', tipo: 'error')
            ->set('codigo', '')
            ->call('procesarCodigo')
            ->assertSet('buscadorAbierto', true)
            ->assertDispatched('enfocar', id: 'campo-filtro')
            ->call('escape')
            ->assertSet('buscadorAbierto', false)
            ->set('codigo', 'zz-no-existe-' . uniqid())
            ->call('procesarCodigo')
            ->assertSet('producto', null)
            ->call('agregar')
            ->assertHasErrors(['codigo'])
            ->assertSee('Seleccioná o ingresá un producto activo antes de agregar.')
            ->set('planPago', 'CUENTA_CORRIENTE')
            ->set('cobrando', true)
            ->set('cc.cuotas', '0')
            ->assertSee('La cantidad de cuotas debe ser mayor o igual a 1.')
            ->set('cc.cuotas', '3')
            ->assertSee('Cuota 3');
    }

    public function test_detalle_inexistente_avisa(): void
    {
        Livewire::test(DetalleVenta::class, ['id' => 0])->assertSee('No se encontró la venta solicitada.');
    }

    public function test_detalle_flotante_e_impresion_en_la_misma_ventana(): void
    {
        // UI-032: nada se abre en otra pestaña; el detalle es una ventana flotante y la impresión, el diálogo de Chrome.
        foreach (glob(base_path('src/{Ventas,Presupuestos,CuentasCorrientes,Reparaciones}/UI/Views/livewire/{,partes/}*.blade.php'), GLOB_BRACE) as $vista) {
            $this->assertStringNotContainsString('_blank', (string) file_get_contents($vista), $vista);
        }

        Livewire::test(ConsultarVentas::class)
            ->call('verDetalle', 7)
            ->assertSet('detalleId', 7)
            ->call('cerrarDetalle')
            ->assertSet('detalleId', null)
            ->call('imprimirVenta', 7)
            ->assertSet('imprimirVez', 1)
            ->call('imprimirVenta', 7)
            ->assertSet('imprimirVez', 2)
            ->assertSet('imprimirUrl', route('ventas.imprimir', ['id' => 7]) . '?auto_print=1')
            ->call('imprimirRecibo', 3)
            ->assertSet('imprimirUrl', route('cuentas-corrientes.recibo', ['id' => 3]) . '?imprimir=1');

        Livewire::test(DetalleVenta::class, ['id' => 7])
            ->call('imprimirVenta')
            ->assertSet('imprimirUrl', route('ventas.imprimir', ['id' => 7]) . '?auto_print=1');
    }

    public function test_forma_de_pago_y_vencimiento_de_cuenta_corriente(): void
    {
        session()->forget('carrito');
        $hoy = new \DateTimeImmutable('today');

        Livewire::test(NuevaVenta::class)
            ->call('elegirMedio', 'cuenta')
            ->assertSet('planPago', 'CUENTA_CORRIENTE')
            ->assertSet('cc.fecha_inicio', $hoy->modify('+1 months')->format('Y-m-d'))
            ->set('cc.intervalo_unidad', 'SEMANAS')
            ->assertSet('cc.fecha_inicio', $hoy->modify('+1 weeks')->format('Y-m-d'))
            ->set('cc.intervalo_cantidad', '10')
            ->set('cc.intervalo_unidad', 'DIAS')
            ->assertSet('cc.fecha_inicio', $hoy->modify('+10 days')->format('Y-m-d'))
            ->call('moverMedio', 1)
            ->assertSet('medio', 'efectivo')
            ->assertSet('planPago', 'CONTADO')
            ->call('moverMedio', -1)
            ->assertSet('medio', 'cuenta')
            ->call('teclaCancelar')
            ->assertDispatched('enfocar', id: 'campo-codigo');
    }

    public function test_ver_en_la_direccion_abre_el_detalle_flotante(): void
    {
        Livewire::withQueryParams(['ver' => '7'])->test(ConsultarVentas::class)->assertSet('detalleId', 7);
        Livewire::withQueryParams(['ver' => 'x'])->test(ConsultarVentas::class)->assertSet('detalleId', null);
    }

    public function test_consultar_ventas_limpia_los_filtros(): void
    {
        Livewire::test(ConsultarVentas::class)
            ->set('q', 'zzz-no-existe-' . uniqid())
            ->assertSee('No se encontraron ventas.')
            ->call('limpiar')
            ->assertSet('q', '');
    }
}
