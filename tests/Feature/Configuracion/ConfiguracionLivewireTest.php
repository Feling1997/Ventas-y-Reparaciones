<?php

declare(strict_types=1);

namespace Tests\Feature\Configuracion;

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Configuracion\UI\Livewire\Financiacion;
use Ventas\Core\UI\Navegacion\MenuNavegacion;

/**
 * UI-009: Configuración › Acceso, Funcionalidades y Financiación en Livewire, con las mismas rutas y permisos.
 * El comportamiento HTTP (403 sin Sistema, panel central, Stock general) lo cubren AccesoDenegadoTest,
 * FuncionalidadesGlobalesTest y StockGeneralGlobalTest.
 */
final class ConfiguracionLivewireTest extends TestCase
{
    private const AUTENTICACION = 'Ventas\\Auth\\UI\\Http\\Middleware\\VerificarAutenticacionSistema';

    private const PERMISO_RUTA = 'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoRutaSistema';

    public function test_las_rutas_son_livewire_con_los_mismos_nombres_y_middleware(): void
    {
        $esperadas = [
            'configuracion.acceso.index' => ['configuracion/acceso', 'configuracion::acceso-instalacion', [self::AUTENTICACION]],
            'configuracion.funcionalidades.index' => ['configuracion/funcionalidades', 'configuracion::funcionalidades', [self::AUTENTICACION, self::PERMISO_RUTA]],
            'configuracion.index' => ['configuracion', 'configuracion::financiacion', [self::AUTENTICACION, self::PERMISO_RUTA, 'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema:configuracion.monedas']],
        ];

        foreach ($esperadas as $nombre => [$uri, $componente, $middleware]) {
            $ruta = Route::getRoutes()->getByName($nombre);
            $this->assertNotNull($ruta, $nombre);
            $this->assertSame($uri, $ruta->uri(), $nombre);
            $this->assertSame($componente, $ruta->getAction('livewire_component'), $nombre);

            foreach ($middleware as $esperado) {
                $this->assertContains($esperado, $ruta->gatherMiddleware(), $nombre);
            }
        }

        foreach (['configuracion.acceso.update', 'configuracion.funcionalidades.update', 'configuracion.guardar'] as $retirada) {
            $this->assertNull(Route::getRoutes()->getByName($retirada), $retirada);
        }

        $this->assertFileDoesNotExist(base_path('src/Configuracion/UI/Http/Controllers/AccesoController.php'));
        $this->assertFileDoesNotExist(base_path('src/Configuracion/UI/Http/Controllers/FuncionalidadesController.php'));
        $this->assertFalse(method_exists('Ventas\\Configuracion\\UI\\Http\\Controllers\\ConfiguracionController', 'guardar'));
    }

    public function test_financiacion_rechaza_datos_invalidos_sin_guardar(): void
    {
        Livewire::test(Financiacion::class)
            ->set('cuotas', '0')
            ->call('guardar')
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se pudo guardar la configuracion comercial.')
            ->assertNotDispatched('aviso', tipo: 'exito');
    }

    public function test_el_menu_navega_sin_recargar_a_las_pantallas_migradas(): void
    {
        $menu = (new MenuNavegacion())->construir(false, true, static fn (array $accion): bool => true, static fn (string $patron): bool => false);
        $spa = [];

        foreach ($menu['secciones'] as $seccion) {
            foreach ($seccion['grupos'] as $grupo) {
                foreach ($grupo['acciones'] as $accion) {
                    $spa[$accion['label']] = $accion['spa'];
                }
            }
        }

        $this->assertTrue($spa['Funcionalidades']);
        $this->assertTrue($spa['Acceso']);
        $this->assertTrue($spa['Monedas']);
        $this->assertFalse($spa['Datos del negocio']);
    }
}
