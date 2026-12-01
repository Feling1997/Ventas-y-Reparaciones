<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Core\UI\Navegacion\MenuNavegacion;
use Ventas\Roles\Infrastructure\Models\RolModel;
use Ventas\Usuarios\Infrastructure\Models\UsuarioCoreModel;
use Ventas\Usuarios\UI\Livewire\GestionUsuarios;

/**
 * UI-011: Usuarios en Livewire, liviano (paginado de a 25) y sin recargar la página.
 * Usa la base real dentro de una transacción que se revierte; el actor es el usuario Sistema.
 */
final class UsuariosLivewireTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::connection('sistema_core')->beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::connection('sistema_core')->rollBack();
        parent::tearDown();
    }

    public function test_la_ruta_es_livewire_y_se_retiraron_las_viejas(): void
    {
        $ruta = Route::getRoutes()->getByName('usuarios.index');

        $this->assertNotNull($ruta);
        $this->assertSame('usuarios', $ruta->uri());
        $this->assertSame('usuarios::gestion-usuarios', $ruta->getAction('livewire_component'));
        $this->assertContains('Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema:usuarios.ver', $ruta->gatherMiddleware());

        foreach (['usuarios.store', 'usuarios.update', 'usuarios.estado', 'usuarios.clave', 'usuarios.destroy', 'usuarios.roles.store', 'usuarios.roles.update', 'usuarios.roles.destroy', 'usuarios.roles.permisos.activar', 'usuarios.roles.permisos.quitar'] as $retirada) {
            $this->assertNull(Route::getRoutes()->getByName($retirada), $retirada);
        }

        $this->assertFileDoesNotExist(base_path('src/Usuarios/UI/Http/Controllers/UsuariosController.php'));
        $this->assertFileDoesNotExist(base_path('src/Usuarios/UI/Views/index.blade.php'));
    }

    public function test_sin_sesion_no_abre_el_alta(): void
    {
        Livewire::test(GestionUsuarios::class)
            ->call('nuevo')
            ->assertSet('panelAbierto', false)
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.')
            ->assertDontSee('Nuevo usuario');
    }

    public function test_pagina_de_a_25_y_busca(): void
    {
        $this->comoSistema();

        for ($i = 1; $i <= 30; $i++) {
            UsuarioCoreModel::query()->create(['nombre' => 'Prueba', 'usuario' => sprintf('UI011_%02d', $i), 'activo' => $i % 2 === 0, 'rol' => 'VENDEDOR']);
        }

        Livewire::test(GestionUsuarios::class)
            ->set('porPagina', 25)
            ->set('q', 'UI011_')
            ->assertSee('Página 1 de 2')
            ->assertSee('UI011_01')
            ->assertDontSee('UI011_30')
            ->call('nextPage')
            ->assertSee('UI011_30')
            ->set('q', 'UI011_0')
            ->set('estado', '0')
            ->assertSee('UI011_01')
            ->assertDontSee('UI011_02');
    }

    public function test_crea_cambia_estado_y_elimina_con_confirmacion(): void
    {
        $this->comoSistema();
        $usuario = 'UI011_NUEVO_' . str_replace('.', '', uniqid('', true));
        $componente = Livewire::test(GestionUsuarios::class)
            ->call('nuevo')
            ->assertSet('panelAbierto', true)
            ->call('guardar')
            ->assertHasErrors(['formulario.usuario', 'formulario.rol_nombre'])
            ->set('formulario.usuario', $usuario)
            ->set('formulario.rol_nombre', 'Vendedor')
            ->set('formulario.clave', 'clave-segura-1')
            ->set('formulario.clave_confirmation', 'otra-clave')
            ->call('guardar')
            ->assertHasErrors(['formulario.clave_confirmation'])
            ->assertSet('panelAbierto', true)
            ->set('formulario.clave_confirmation', 'clave-segura-1')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('panelAbierto', false)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Usuario creado.');
        $creado = UsuarioCoreModel::query()->where('usuario', $usuario)->firstOrFail();

        $this->assertTrue((bool) $creado->activo);
        $componente->call('alternarActivo', (int) $creado->id)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Estado actualizado.');
        $this->assertFalse((bool) $creado->fresh()->activo);
        $componente->call('pedirEliminar', (int) $creado->id)
            ->assertSee('¿Eliminar este usuario?')
            ->call('eliminar')
            ->assertSet('confirmandoEliminarId', null)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Usuario eliminado.');
        $this->assertNull(UsuarioCoreModel::query()->where('usuario', $usuario)->first());
    }

    public function test_al_elegir_un_rol_existente_carga_sus_permisos(): void
    {
        $this->comoSistema();
        $rol = RolModel::query()->whereRaw('LOWER(nombre) = ?', ['vendedor'])->firstOrFail();
        $esperados = app(\Ventas\Permisos\Domain\Repositorios\PermisoRepository::class)->permisosDeRol((int) $rol->id);

        Livewire::test(GestionUsuarios::class)
            ->call('nuevo')
            ->set('formulario.rol_nombre', 'Vendedor')
            ->assertSet('permisos', array_values(array_map('strval', $esperados)))
            ->assertSee('Rol existente.')
            ->set('formulario.rol_nombre', 'Rol inventado UI011')
            ->assertSee('Rol nuevo');
    }

    public function test_mi_contrasena_valida_y_rechaza_la_actual_incorrecta(): void
    {
        $this->comoSistema();

        Livewire::test(GestionUsuarios::class)
            ->call('abrirClave')
            ->assertSee('Cambiar mi contraseña')
            ->set('claveForm.clave_actual', 'x')
            ->set('claveForm.clave', 'corta')
            ->set('claveForm.clave_confirmation', 'corta')
            ->call('cambiarClave')
            ->assertHasErrors(['claveForm.clave'])
            ->set('claveForm.clave_actual', 'no-es-la-clave-' . uniqid())
            ->set('claveForm.clave', 'nueva-clave-123')
            ->set('claveForm.clave_confirmation', 'nueva-clave-123')
            ->call('cambiarClave')
            ->assertHasErrors(['claveForm.clave_actual'])
            ->assertSet('claveAbierta', true);
    }

    public function test_el_menu_navega_sin_recargar_a_usuarios(): void
    {
        $menu = (new MenuNavegacion())->construir(false, true, static fn (array $accion): bool => true, static fn (string $patron): bool => false);
        $spa = [];

        foreach ($menu['secciones'] as $seccion) {
            foreach ($seccion['grupos'] as $grupo) {
                foreach ($grupo['acciones'] as $accion) {
                    $spa[$accion['url']] = $accion['spa'];
                }
            }
        }

        $this->assertTrue($spa[url('/usuarios')]);
        $this->assertTrue($spa[url('/configuracion/ventas')]);
    }

    private function comoSistema(): void
    {
        app(\Ventas\Usuarios\Application\InicializarRbacSistema::class)->ejecutar();
        $sistema = UsuarioCoreModel::query()->where('usuario', 'sistema')->firstOrFail();
        session(['usuario_logueado' => ['id' => (int) $sistema->id, 'usuario' => 'sistema']]);
    }
}
