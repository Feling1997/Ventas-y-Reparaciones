<?php

declare(strict_types=1);

namespace Tests\Feature\Usuarios;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Ventas\Core\Usuarios\Infrastructure\Models\UsuarioCoreModel;
use Ventas\Core\Usuarios\Infrastructure\Repositories\EloquentAccesoAdministradorRepository;

final class RestablecerAccesoAdministradorTest extends TestCase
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

    public function test_el_comando_crea_un_administrador_que_puede_iniciar_sesion(): void
    {
        $usuario = 'ADMIN_PRUEBA_' . str_replace('.', '', uniqid('', true));

        $this->artisan('usuarios:restablecer-acceso', ['usuario' => $usuario])
            ->expectsQuestion('Contraseña nueva (mínimo 8 caracteres, no se muestra)', 'ClaveSegura1')
            ->expectsQuestion('Repetí la contraseña', 'ClaveSegura1')
            ->assertExitCode(0);

        $modelo = UsuarioCoreModel::query()->with('roles')->where('usuario', $usuario)->firstOrFail();
        self::assertTrue((bool) $modelo->activo);
        self::assertTrue(Hash::check('ClaveSegura1', (string) $modelo->clave));
        self::assertSame(['Administrador'], $modelo->roles->pluck('nombre')->all());

        $this->post('/login', ['usuario' => $usuario, 'clave' => 'ClaveSegura1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        self::assertSame($usuario, session('usuario_logueado.usuario'));
    }

    public function test_restablece_la_clave_de_un_usuario_existente_sin_duplicarlo(): void
    {
        $usuario = 'ADMIN_PRUEBA_' . str_replace('.', '', uniqid('', true));
        UsuarioCoreModel::query()->create([
            'nombre' => $usuario,
            'usuario' => $usuario,
            'clave' => Hash::make('ClaveVieja1'),
            'activo' => false,
            'rol' => 'VENDEDOR',
        ]);

        $resultado = (new EloquentAccesoAdministradorRepository())->restablecer($usuario, 'ClaveNueva1');

        $modelo = UsuarioCoreModel::query()->with('roles')->where('usuario', $usuario)->firstOrFail();
        self::assertSame(['ok' => true, 'creado' => false, 'error' => ''], $resultado);
        self::assertSame(1, UsuarioCoreModel::query()->where('usuario', $usuario)->count());
        self::assertTrue((bool) $modelo->activo);
        self::assertTrue(Hash::check('ClaveNueva1', (string) $modelo->clave));
        self::assertSame(['Administrador'], $modelo->roles->pluck('nombre')->all());
    }

    public function test_el_comando_rechaza_confirmacion_distinta_sin_guardar(): void
    {
        $usuario = 'ADMIN_PRUEBA_' . str_replace('.', '', uniqid('', true));

        $this->artisan('usuarios:restablecer-acceso', ['usuario' => $usuario])
            ->expectsQuestion('Contraseña nueva (mínimo 8 caracteres, no se muestra)', 'ClaveSegura1')
            ->expectsQuestion('Repetí la contraseña', 'OtraClave22')
            ->assertExitCode(1);

        self::assertFalse(UsuarioCoreModel::query()->where('usuario', $usuario)->exists());
    }
}
