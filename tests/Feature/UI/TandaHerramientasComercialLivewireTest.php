<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Backups\UI\Livewire\Backups;
use Ventas\CuentasCorrientes\UI\Livewire\CuentasCorrientes;
use Ventas\Exportaciones\UI\Livewire\CentroReportes;
use Ventas\Instalacion\UI\Livewire\Instalacion;
use Ventas\Presupuestos\UI\Livewire\GestionPresupuestos;

/**
 * UI-013 a UI-019: Diagnóstico, Instalación, Backups, Estadísticas, Exportaciones, Presupuestos y Cuentas corrientes
 * en Livewire, con los mismos URI, nombres y middleware, sin JavaScript propio y sin las rutas JSON retiradas.
 */
final class TandaHerramientasComercialLivewireTest extends TestCase
{
    private const AUTENTICACION = 'Ventas\\Auth\\UI\\Http\\Middleware\\VerificarAutenticacionSistema';

    private const PERMISO_RUTA = 'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoRutaSistema';

    /** @return array<string, array{string, string, string, list<string>}> */
    public static function rutas(): array
    {
        $rutas = [
            'sistema.diagnostico' => ['sistema/diagnostico', 'sistema::diagnostico', [self::AUTENTICACION, 'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema:backups.ver']],
            'instalacion.index' => ['instalacion', 'instalacion::instalacion', []],
            'backups.index' => ['backups', 'backups::backups', [self::AUTENTICACION, self::PERMISO_RUTA]],
            'estadisticas.index' => ['estadisticas', 'estadisticas::estadisticas', [self::AUTENTICACION, self::PERMISO_RUTA]],
            'exportaciones.index' => ['exportaciones', 'exportaciones::centro-reportes', [self::AUTENTICACION, self::PERMISO_RUTA]],
            'presupuestos.index' => ['presupuestos', 'presupuestos::gestion-presupuestos', [self::AUTENTICACION, self::PERMISO_RUTA]],
            'presupuestos.show' => ['presupuestos/{id}', 'presupuestos::detalle-presupuesto', [self::AUTENTICACION, self::PERMISO_RUTA]],
            'cuentas-corrientes.index' => ['cuentas-corrientes', 'cuentas-corrientes::cuentas-corrientes', [self::AUTENTICACION, self::PERMISO_RUTA]],
            'cuentas-corrientes.recibos' => ['cuentas-corrientes/recibos', 'cuentas-corrientes::recibos', [self::AUTENTICACION, self::PERMISO_RUTA]],
        ];

        $casos = [];

        foreach ($rutas as $nombre => [$uri, $componente, $middleware]) {
            $casos[$nombre] = [$nombre, $uri, $componente, $middleware];
        }

        return $casos;
    }

    /** @param list<string> $middleware */
    #[\PHPUnit\Framework\Attributes\DataProvider('rutas')]
    public function test_la_ruta_es_livewire_con_el_mismo_uri_y_middleware(string $nombre, string $uri, string $componente, array $middleware): void
    {
        $ruta = Route::getRoutes()->getByName($nombre);

        $this->assertNotNull($ruta, $nombre);
        $this->assertSame($uri, $ruta->uri());
        $this->assertSame($componente, $ruta->getAction('livewire_component'));

        foreach ($middleware as $esperado) {
            $this->assertContains($esperado, $ruta->gatherMiddleware(), $nombre);
        }
    }

    public function test_se_retiraron_las_rutas_y_vistas_viejas(): void
    {
        $retiradas = [
            'instalacion.preparar', 'instalacion.modo', 'backups.configuracion.guardar', 'backups.listar', 'backups.crear',
            'backups.backblaze', 'backups.eliminar', 'presupuestos.buscar', 'presupuestos.clientes', 'presupuestos.productos',
            'presupuestos.store', 'presupuestos.update', 'presupuestos.destroy', 'cuentas-corrientes.cliente', 'cuentas-corrientes.cuenta',
            'cuentas-corrientes.saldo', 'cuentas-corrientes.cuotas', 'cuentas-corrientes.resumen', 'cuentas-corrientes.vencidas.leidas',
            'cuentas-corrientes.vencidas.leida', 'cuentas-corrientes.recibos.anular', 'cuentas-corrientes.pago', 'cuentas-corrientes.vencidas',
        ];

        foreach ($retiradas as $nombre) {
            $this->assertNull(Route::getRoutes()->getByName($nombre), $nombre);
        }

        // Siguen las que usan otras pantallas o documentos imprimibles.
        foreach (['backups.descargar', 'jobs.estado', 'exportaciones.reportes.mostrar', 'exportaciones.balanza-systel', 'presupuestos.pdf', 'presupuestos.ticket', 'cuentas-corrientes.recibo'] as $nombre) {
            $this->assertNotNull(Route::getRoutes()->getByName($nombre), $nombre);
        }

        foreach ([
            'src/Sistema/UI/Http/Controllers/SistemaController.php', 'src/Sistema/UI/Views/diagnostico.blade.php',
            'src/Instalacion/UI/Http/Controllers/InstalacionController.php', 'src/Instalacion/UI/Views/index.blade.php',
            'src/Backups/UI/Views/index.blade.php', 'src/Estadisticas/UI/Http/Controllers/EstadisticasController.php',
            'src/Estadisticas/UI/Views/index.blade.php', 'src/Estadisticas/UI/Views/panel.blade.php', 'src/Exportaciones/UI/Views/index.blade.php',
            'src/Presupuestos/UI/Views/index.blade.php', 'src/Presupuestos/UI/Views/show.blade.php',
            'src/CuentasCorrientes/UI/Views/index.blade.php', 'src/CuentasCorrientes/UI/Views/recibos.blade.php',
        ] as $archivo) {
            $this->assertFileDoesNotExist(base_path($archivo));
        }
    }

    public function test_las_vistas_nuevas_no_tienen_javascript_propio(): void
    {
        foreach (glob(base_path('src/{Sistema,Instalacion,Backups,Estadisticas,Exportaciones,Presupuestos,CuentasCorrientes}/UI/Views/livewire/{,partes/}*.blade.php'), GLOB_BRACE) as $vista) {
            $contenido = (string) file_get_contents($vista);
            $this->assertStringNotContainsString('<script', $contenido, $vista);
            $this->assertStringNotContainsString('<style', $contenido, $vista);
            $this->assertStringNotContainsString('x-data', $contenido, $vista);
        }
    }

    public function test_instalacion_guarda_el_modo_y_muestra_el_resultado(): void
    {
        Livewire::test(Instalacion::class)
            ->call('guardarModo')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Modo guardado.')
            ->assertSet('resultado', [['nombre' => 'modo', 'estado' => 'OK', 'mensaje' => 'laravel']]);
    }

    public function test_sin_permiso_no_se_crean_backups_ni_se_cobra_ni_se_exporta(): void
    {
        Livewire::test(Backups::class)
            ->call('crear')
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.')
            ->assertDontSee('Crear backup');

        Livewire::test(CuentasCorrientes::class)
            ->call('cobrar', 1)
            ->assertSet('cobro', null)
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.');

        Livewire::test(CentroReportes::class)
            ->call('balanzaSystel')
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.');
    }

    public function test_presupuestos_lista_paginado_y_abre_el_detalle(): void
    {
        $id = (int) DB::table('presupuestos')->orderByDesc('id')->value('id');

        $prueba = Livewire::test(GestionPresupuestos::class)->assertSee('Presupuestos');

        if ($id > 0) {
            $prueba->call('verDetalle', $id)
                ->assertSet('detalleId', $id)
                ->assertSee('Presupuesto Nº ' . $id)
                ->call('cerrarDetalle')
                ->assertSet('detalleId', null);
        } else {
            $prueba->assertSee('No se encontraron presupuestos.');
        }
    }
}
