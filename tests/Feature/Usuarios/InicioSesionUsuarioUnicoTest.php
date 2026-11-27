<?php

declare(strict_types=1);

namespace Tests\Feature\Usuarios;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Ventas\Usuarios\Infrastructure\Models\UsuarioCoreModel;

/**
 * ARQ-002: el login lee los usuarios solo por el repositorio de src/Usuarios y la sesión
 * conserva el formato histórico que usan las pantallas (rol ADMIN/VENDEDOR y permisos por módulo).
 */
final class InicioSesionUsuarioUnicoTest extends TestCase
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

    /**
     * @return array<string, array{0: string, 1: ?array<int, string>, 2: array<int, string>}>
     */
    public static function usuariosExistentes(): array
    {
        return [
            'administrador sin permisos propios (acceso total)' => ['ADMIN', null, []],
            'vendedor con módulos elegidos' => ['VENDEDOR', ['ventas', 'stock'], ['ventas', 'stock']],
            'vendedor sin ningún módulo' => ['VENDEDOR', ['__none'], ['__none']],
        ];
    }

    /**
     * @param array<int, string>|null $permisosGuardados
     * @param array<int, string> $permisosSesion
     */
    #[DataProvider('usuariosExistentes')]
    public function test_un_usuario_existente_entra_con_la_misma_clave_y_el_mismo_formato_de_sesion(string $rol, ?array $permisosGuardados, array $permisosSesion): void
    {
        $usuario = $this->crearUsuario($rol, $permisosGuardados, true);

        $this->post('/login', ['usuario' => $usuario->usuario, 'clave' => 'ClaveSegura1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        self::assertSame([
            'id' => (int) $usuario->id,
            'usuario' => (string) $usuario->usuario,
            'rol' => $rol,
            'permisos' => $permisosSesion,
        ], session('usuario_logueado'));
    }

    public function test_un_usuario_inactivo_o_con_clave_incorrecta_no_entra(): void
    {
        $inactivo = $this->crearUsuario('VENDEDOR', null, false);
        $activo = $this->crearUsuario('VENDEDOR', null, true);

        $this->post('/login', ['usuario' => $inactivo->usuario, 'clave' => 'ClaveSegura1'])->assertSessionHasErrors('usuario');
        self::assertNull(session('usuario_logueado'));
        $this->post('/login', ['usuario' => $activo->usuario, 'clave' => 'OtraClave1'])->assertSessionHasErrors('usuario');
        self::assertNull(session('usuario_logueado'));
    }

    /**
     * @param array<int, string>|null $permisos
     */
    private function crearUsuario(string $rol, ?array $permisos, bool $activo): UsuarioCoreModel
    {
        $nombre = 'LOGIN_PRUEBA_' . str_replace('.', '', uniqid('', true));

        return UsuarioCoreModel::query()->create([
            'nombre' => $nombre,
            'usuario' => $nombre,
            'clave' => Hash::make('ClaveSegura1'),
            'activo' => $activo,
            'rol' => $rol,
            'permisos' => $permisos,
        ]);
    }
}
