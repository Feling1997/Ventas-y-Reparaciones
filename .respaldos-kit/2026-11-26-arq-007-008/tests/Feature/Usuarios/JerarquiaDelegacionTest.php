<?php

declare(strict_types=1);

namespace Tests\Feature\Usuarios;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Core\Roles\Infrastructure\Models\RolModel;
use Ventas\Core\Usuarios\Infrastructure\Models\UsuarioCoreModel;
use Ventas\Core\Usuarios\Infrastructure\Repositories\EloquentUsuarioCoreRepository;

final class JerarquiaDelegacionTest extends TestCase
{
    private UsuarioCoreModel $actor;

    private RolModel $rolVendedor;

    protected function setUp(): void
    {
        parent::setUp();
        DB::connection('sistema_core')->beginTransaction();
        $rolGerente = RolModel::query()->whereRaw('LOWER(nombre) = ?', ['gerente'])->firstOrFail();
        $this->rolVendedor = RolModel::query()->whereRaw('LOWER(nombre) = ?', ['vendedor'])->firstOrFail();
        $sufijo = str_replace('.', '', uniqid('', true));
        $this->actor = UsuarioCoreModel::query()->create([
            'nombre' => 'Actor jerarquía',
            'usuario' => 'ACTOR_JERARQUIA_' . $sufijo,
            'activo' => true,
            'rol' => 'VENDEDOR',
            'permisos' => ['usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'ventas.ver'],
        ]);
        $this->actor->roles()->sync([(int) $rolGerente->id]);
    }

    protected function tearDown(): void
    {
        DB::connection('sistema_core')->rollBack();
        parent::tearDown();
    }

    public function test_rechaza_rol_superior_y_permiso_que_el_creador_no_posee_sin_dejar_usuario(): void
    {
        $repositorio = $this->repositorio([]);
        $usuario = 'MANIPULADO_' . str_replace('.', '', uniqid('', true));
        $rolAdministrador = RolModel::query()->where('nombre', 'Administrador')->firstOrFail();

        try {
            $repositorio->guardar($this->datosUsuario($usuario, (int) $rolAdministrador->id, ['ventas.ver']), (int) $this->actor->id);
            self::fail('Debía rechazar un nivel igual o superior.');
        } catch (RuntimeException $excepcion) {
            self::assertStringContainsString('jerarquia superior', $excepcion->getMessage());
        }

        try {
            $repositorio->guardar($this->datosUsuario($usuario, (int) $this->rolVendedor->id, ['productos.eliminar']), (int) $this->actor->id);
            self::fail('Debía rechazar un permiso no delegable.');
        } catch (RuntimeException $excepcion) {
            self::assertStringContainsString('No puede otorgar permisos', $excepcion->getMessage());
        }

        self::assertFalse(UsuarioCoreModel::query()->where('usuario', $usuario)->exists());
    }

    public function test_edicion_aplica_la_misma_restriccion_y_revierte_atomicamente(): void
    {
        $repositorio = $this->repositorio([]);
        $usuario = 'EMPLEADO_' . str_replace('.', '', uniqid('', true));
        $creado = $repositorio->guardar(
            $this->datosUsuario($usuario, (int) $this->rolVendedor->id, ['ventas.ver']),
            (int) $this->actor->id
        );
        $datosEdicion = $this->datosUsuario($usuario, (int) $this->rolVendedor->id, ['ventas.ver', 'productos.eliminar']);
        $datosEdicion['id'] = $creado->id();

        try {
            $repositorio->guardar($datosEdicion, (int) $this->actor->id);
            self::fail('Debía rechazar el permiso agregado mediante edición.');
        } catch (RuntimeException $excepcion) {
            self::assertStringContainsString('No puede otorgar permisos', $excepcion->getMessage());
        }

        $persistido = UsuarioCoreModel::query()->findOrFail($creado->id());
        self::assertSame(['ventas.ver'], $persistido->permisos);
    }

    public function test_rechaza_permiso_de_modulo_deshabilitado_aunque_el_actor_lo_posea(): void
    {
        $this->actor->permisos = array_merge((array) $this->actor->permisos, ['productos.ver']);
        $this->actor->save();
        $repositorio = $this->repositorio(['modulo_productos_habilitado' => '0']);
        $usuario = 'MODULO_OFF_' . str_replace('.', '', uniqid('', true));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('módulos deshabilitados');
        $repositorio->guardar(
            $this->datosUsuario($usuario, (int) $this->rolVendedor->id, ['productos.ver']),
            (int) $this->actor->id
        );
    }

    public function test_usuario_sistema_no_puede_degradarse_desactivarse_ni_eliminarse(): void
    {
        $repositorio = $this->repositorio([]);
        $sistema = UsuarioCoreModel::query()->where('usuario', 'sistema')->firstOrFail();
        $datos = $this->datosUsuario('sistema', (int) $this->rolVendedor->id, []);
        $datos['id'] = (int) $sistema->id;

        try {
            $repositorio->guardar($datos, (int) $sistema->id);
            self::fail('Debía impedir degradar al usuario Sistema.');
        } catch (RuntimeException $excepcion) {
            self::assertStringContainsString('no puede modificarse', $excepcion->getMessage());
        }

        self::assertFalse($repositorio->cambiarEstado((int) $sistema->id, false, (int) $sistema->id));
        self::assertFalse($repositorio->eliminar((int) $sistema->id, (int) $sistema->id));
    }

    /** @param array<string, mixed> $configuracion */
    private function repositorio(array $configuracion): EloquentUsuarioCoreRepository
    {
        $configuracionRepository = $this->createMock(ConfiguracionRepository::class);
        $configuracionRepository->method('obtenerGeneral')->willReturn($configuracion);
        $repositorio = new EloquentUsuarioCoreRepository(
            $this->app->make(PermisoRepository::class),
            new EstadoFuncionalidades($configuracionRepository)
        );

        return $repositorio;
    }

    /** @param array<int, string> $permisos @return array<string, mixed> */
    private function datosUsuario(string $usuario, int $rolId, array $permisos): array
    {
        $datos = [
            'nombre' => 'Usuario de prueba',
            'usuario' => $usuario,
            'clave' => 'Temporal123',
            'clave_confirmation' => 'Temporal123',
            'activo' => true,
            'rol_id' => $rolId,
            'permisos' => $permisos,
        ];

        return $datos;
    }
}
