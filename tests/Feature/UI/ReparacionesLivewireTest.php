<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Throwable;
use Ventas\Reparaciones\Infrastructure\Models\ReparacionModel;
use Ventas\Reparaciones\UI\Livewire\Configuracion;
use Ventas\Reparaciones\UI\Livewire\Equipos;
use Ventas\Reparaciones\UI\Livewire\Reparaciones;
use Ventas\Usuarios\Application\InicializarRbacSistema;
use Ventas\Usuarios\Infrastructure\Models\UsuarioCoreModel;

/**
 * UI-023: Reparaciones, sus Datos del negocio y Equipos en Livewire, con los mismos URI, nombres y middleware,
 * sin JavaScript propio, sin las rutas JSON retiradas y con las acciones sujetas a permisos.
 * Las pruebas que escriben usan transacciones en las bases de contactos y reparaciones y se revierten.
 */
final class ReparacionesLivewireTest extends TestCase
{
    private const AUTENTICACION = 'Ventas\\Auth\\UI\\Http\\Middleware\\VerificarAutenticacionSistema';

    private const PERMISO_RUTA = 'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoRutaSistema';

    public function test_las_rutas_son_livewire_con_el_mismo_uri_y_middleware(): void
    {
        $rutas = [
            'reparaciones.index' => ['reparaciones', 'reparaciones::reparaciones'],
            'reparaciones.configuracion' => ['reparaciones/configuracion', 'reparaciones::configuracion'],
            'reparaciones.equipos.index' => ['equipos', 'reparaciones::equipos'],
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
            'reparaciones.buscar', 'reparaciones.resumen', 'reparaciones.configuracion.guardar', 'reparaciones.contactos',
            'reparaciones.contactos.ocultar', 'reparaciones.estados', 'reparaciones.equipos', 'reparaciones.equipos.store',
            'reparaciones.equipos.update', 'reparaciones.adjuntos', 'reparaciones.adjuntos.store', 'reparaciones.adjuntos.destroy',
            'reparaciones.store', 'reparaciones.mostrar', 'reparaciones.update', 'reparaciones.entregar', 'reparaciones.destroy',
        ] as $nombre) {
            $this->assertNull(Route::getRoutes()->getByName($nombre), $nombre);
        }

        foreach (['reparaciones.ticket', 'reparaciones.configuracion.imagen', 'reparaciones.metricas', 'reparaciones.salud'] as $nombre) {
            $this->assertNotNull(Route::getRoutes()->getByName($nombre), $nombre);
        }

        foreach ([
            'src/Reparaciones/UI/Views/index.blade.php', 'src/Reparaciones/UI/Views/configuracion.blade.php',
            'src/Reparaciones/UI/Views/equipos.blade.php', 'tests/Js/reparaciones-interfaz.test.mjs',
        ] as $archivo) {
            $this->assertFileDoesNotExist(base_path($archivo));
        }
    }

    public function test_las_vistas_nuevas_no_tienen_javascript_propio(): void
    {
        foreach (['reparaciones', 'configuracion', 'equipos'] as $vista) {
            $contenido = (string) file_get_contents(base_path('src/Reparaciones/UI/Views/livewire/' . $vista . '.blade.php'));
            $this->assertStringNotContainsString('<script', $contenido, $vista);
            $this->assertStringNotContainsString('<style', $contenido, $vista);
            $this->assertStringNotContainsString('x-data', $contenido, $vista);
        }

        // Nueva reparación como Nueva venta: F4 confirma y F12 cancela (Alpine solo para teclado, DEC-2026-11-30-01).
        $reparaciones = (string) file_get_contents(base_path('src/Reparaciones/UI/Views/livewire/reparaciones.blade.php'));
        $this->assertStringContainsString('x-on:keydown.f4.window.prevent="$wire.pedirConfirmar()"', $reparaciones);
        $this->assertStringContainsString('x-on:keydown.f12.window.prevent="$wire.pedirDescartar()"', $reparaciones);
    }

    public function test_el_ticket_se_imprime_en_la_misma_ventana(): void
    {
        $this->transacciones();
        $this->comoSistema();

        Livewire::test(Reparaciones::class)
            ->call('imprimirTicket', 9)
            ->assertSet('imprimirUrl', route('reparaciones.ticket', 9) . '?imprimir=1')
            ->assertSet('imprimirVez', 1);
    }

    public function test_f1_pide_confirmar_y_f2_pide_cancelar(): void
    {
        $this->transacciones();
        $this->comoSistema();

        Livewire::test(Reparaciones::class)
            ->call('nuevo')
            ->call('pedirConfirmar')
            ->assertSet('confirmando', false)
            ->assertHasErrors(['formulario.cliente_nombre_completo', 'formulario.equipo_modelo'])
            ->assertNotDispatched('aviso')
            ->set('formulario.cliente_nombre_completo', 'Cliente F1')
            ->set('formulario.cliente_telefono', '0981000000')
            ->set('formulario.equipo_marca', 'Marca F1')
            ->set('formulario.equipo_modelo', 'Modelo F1')
            ->set('formulario.precio', '1000')
            ->call('pedirConfirmar')
            ->assertHasNoErrors()
            ->assertSet('confirmando', true)
            ->assertDispatched('enfocar', id: 'boton-confirmar-reparacion')
            ->call('cancelarConfirmacion')
            ->assertSet('confirmando', false)
            ->call('pedirDescartar')
            ->assertSet('descartando', true)
            ->call('noDescartar')
            ->assertSet('descartando', false)
            ->assertSet('formulario.cliente_nombre_completo', 'Cliente F1')
            ->call('escape')
            ->assertSet('descartando', true)
            ->call('pedirDescartar')
            ->assertSet('descartando', false)
            ->assertSet('panelAbierto', true)
            ->assertSet('formulario.cliente_nombre_completo', '');
    }

    public function test_sin_permiso_no_se_abre_el_alta(): void
    {
        $this->transacciones();

        Livewire::test(Reparaciones::class)
            ->call('nuevo')
            ->assertSet('panelAbierto', false)
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.')
            ->call('pedirEliminar', 1)
            ->assertSet('eliminarId', null);
    }

    public function test_el_menu_pendientes_y_terminadas_filtra_por_estado(): void
    {
        $this->transacciones();

        Livewire::withQueryParams(['estado' => 'PENDIENTE'])->test(Reparaciones::class)->assertSet('estado', 'EN_REPARACION');
        Livewire::withQueryParams(['estado' => 'TERMINADAS'])->test(Reparaciones::class)->assertSet('estado', 'TERMINADAS');
        Livewire::withQueryParams(['estado' => 'ENTREGADO'])->test(Reparaciones::class)->assertSet('estado', 'ENTREGADO');
    }

    public function test_crea_entrega_y_elimina_una_reparacion(): void
    {
        $this->transacciones();
        $this->comoSistema();
        $nombre = 'Cliente UI023 ' . substr(str_replace('.', '', uniqid('', true)), -8);

        $prueba = Livewire::test(Reparaciones::class)
            ->call('nuevo')
            ->assertSet('panelAbierto', true)
            ->set('formulario.precio', '')
            ->call('guardar')
            ->assertHasErrors(['formulario.cliente_nombre_completo', 'formulario.cliente_telefono', 'formulario.equipo_marca', 'formulario.equipo_modelo', 'formulario.precio'])
            // Los obligatorios vacíos quedan marcados en rojo debajo de cada campo, sin aviso flotante.
            ->assertNotDispatched('aviso')
            ->set('formulario.cliente_nombre_completo', $nombre)
            ->set('formulario.cliente_telefono', '0981' . random_int(100000, 999999))
            ->set('formulario.equipo_marca', 'Marca UI023')
            ->set('formulario.equipo_modelo', 'Modelo X')
            ->set('formulario.problema', 'No enciende')
            ->set('formulario.precio', '150000')
            ->call('pedirConfirmar')
            ->assertSet('confirmando', true)
            ->call('pedirConfirmar')
            ->assertHasNoErrors()
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Reparación guardada correctamente.')
            // Al terminar queda abierta otra reparación nueva, vacía y con el foco en Cliente, y se manda a imprimir el ticket.
            ->assertSet('panelAbierto', true)
            ->assertSet('editandoId', null)
            ->assertSet('formulario.cliente_nombre_completo', '')
            ->assertDispatched('enfocar', id: 'campo-formulario-cliente_nombre_completo');

        $id = (int) $prueba->get('guardadaId');
        $this->assertGreaterThan(0, $id);
        $this->assertStringContainsString('/reparaciones/' . $id . '/ticket', (string) $prueba->get('imprimirUrl'));
        $this->assertStringContainsString('imprimir=1', (string) $prueba->get('imprimirUrl'));
        $this->assertSame('No enciende', ReparacionModel::query()->whereKey($id)->value('problema'));

        $prueba->call('cerrarGuardada')
            ->call('abrirEntrega', $id)
            ->set('entrega.garantia', '')
            ->call('entregar')
            ->assertHasErrors(['entrega.garantia'])
            ->assertNotDispatched('aviso', tipo: 'error')
            ->set('entrega.garantia', '30 días')
            ->call('entregar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Reparacion entregada.')
            ->assertSet('entregaId', null)
            ->call('pedirEliminar', $id)
            ->call('eliminar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Reparacion eliminada correctamente.');

        $this->assertFalse((bool) ReparacionModel::query()->whereKey($id)->value('activo'));
    }

    public function test_equipos_valida_y_guarda(): void
    {
        $this->transacciones();
        $this->comoSistema();

        Livewire::test(Equipos::class)
            ->call('nuevo')
            ->call('guardar')
            ->assertHasErrors(['formulario.contacto_id'])
            ->set('formulario.contacto_id', '1')
            ->set('formulario.marca', 'Marca Equipos UI023')
            ->set('formulario.modelo', 'M1')
            ->call('guardar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Equipo guardado.')
            ->assertSet('panelAbierto', false)
            ->set('marca', 'Marca Equipos UI023')
            ->assertSee('Marca Equipos UI023');
    }

    public function test_configuracion_valida_el_formato_y_guarda(): void
    {
        $this->transacciones();
        $this->comoSistema();

        Livewire::test(Configuracion::class)
            ->set('formato', 'zz')
            ->call('guardar')
            ->assertHasErrors(['formato'])
            ->set('formato', '58')
            ->call('agregarHorario')
            ->set('horarios.0.desde', '')
            ->call('guardar')
            ->assertHasErrors(['horarios.0'])
            ->set('horarios.0.desde', '09:00')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Configuración de reparaciones guardada.');
    }

    /** Abre transacciones en las bases que usan Reparaciones y las revierte al terminar; omite la prueba si no hay base. */
    private function transacciones(): void
    {
        $conexiones = ['mysql', 'sistema_core', 'sistema_reparaciones'];

        try {
            foreach ($conexiones as $conexion) {
                DB::connection($conexion)->beginTransaction();
            }
        } catch (Throwable $error) {
            $this->markTestSkipped('Base de Reparaciones no disponible: ' . $error->getMessage());
        }

        $this->beforeApplicationDestroyed(static function () use ($conexiones): void {
            foreach ($conexiones as $conexion) {
                while (DB::connection($conexion)->transactionLevel() > 0) {
                    DB::connection($conexion)->rollBack();
                }
            }

            Cache::forget('reparaciones.configuracion');
            Cache::forget('reparaciones.estados.operativos');
        });
    }

    private function comoSistema(): void
    {
        app(InicializarRbacSistema::class)->ejecutar();
        $sistema = UsuarioCoreModel::query()->where('usuario', 'sistema')->firstOrFail();
        session(['usuario_logueado' => ['id' => (int) $sistema->id, 'usuario' => 'sistema']]);
    }
}
