<?php

declare(strict_types=1);

namespace Tests\Feature\Configuracion;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\Usuarios\Infrastructure\Models\UsuarioCoreModel;

final class AccesoAdministrativoTest extends TestCase
{
    private SesionAuthRepository $sesion;

    private array $usuarioLocal;

    protected function setUp(): void
    {
        parent::setUp();
        DB::connection('sistema_core')->beginTransaction();
        $this->usuarioLocal = [
            'id' => 99,
            'usuario' => 'dueno_local',
            'rol' => 'Dueno',
            'permisos' => [],
            'acceso_local' => true,
        ];
        $this->sesion = new class ($this->usuarioLocal) implements SesionAuthRepository {
            public function __construct(private ?array $usuario)
            {
            }

            public function obtenerUsuario(): ?array
            {
                $usuario = $this->usuario;

                return $usuario;
            }

            public function guardarUsuario(array $usuario): void
            {
                $this->usuario = $usuario;
            }

            public function limpiar(): void
            {
                $this->usuario = null;
            }
        };
        $this->app->make(Container::class)->instance(SesionAuthRepository::class, $this->sesion);
        $configuracion = $this->createMock(ConfiguracionRepository::class);
        $configuracion->method('obtenerGeneral')->willReturn([]);
        $configuracion->method('obtenerAuth')->willReturn([
            'auth_modo' => 'local_directo',
            'acceso_local_usuario_id' => 99,
        ]);
        $this->app->instance(ConfiguracionRepository::class, $configuracion);
        $sistema = UsuarioCoreModel::query()->where('usuario', 'sistema')->firstOrFail();
        $sistema->clave = Hash::make('ClaveSistemaTemporal123');
        $sistema->save();
    }

    protected function tearDown(): void
    {
        DB::connection('sistema_core')->rollBack();
        parent::tearDown();
    }

    public function test_sesion_local_abre_login_administrativo_y_solo_sistema_ingresa(): void
    {
        $pagina = $this->withSession(['usuario_logueado' => $this->usuarioLocal])
            ->get('/acceso-administrativo');
        $rechazo = $this->withSession(['usuario_logueado' => $this->usuarioLocal])
            ->post('/acceso-administrativo', [
                'usuario' => 'dueno_local',
                'clave' => 'ClaveSistemaTemporal123',
            ]);
        $pagina->assertOk()->assertSee('Ingreso administrativo exclusivo de Sistema');
        $rechazo->assertSessionHasErrors('usuario');

        $ingreso = $this->withSession(['usuario_logueado' => $this->usuarioLocal])
            ->post('/acceso-administrativo', [
                'usuario' => 'sistema',
                'clave' => 'ClaveSistemaTemporal123',
            ]);

        $ingreso->assertRedirect('/configuracion/funcionalidades');
        $ingreso->assertSessionHas('usuario_logueado.usuario', 'sistema');
        $ingreso->assertSessionHas('usuario_logueado.retornar_acceso_local', true);
    }

    public function test_salir_del_acceso_administrativo_local_regresa_al_flujo_local(): void
    {
        $sesionSistema = [
            'id' => 5,
            'usuario' => 'sistema',
            'rol' => 'Tecnico del sistema',
            'permisos' => [],
            'acceso_administrativo' => true,
            'retornar_acceso_local' => true,
        ];
        $respuesta = $this->withSession(['usuario_logueado' => $sesionSistema])->post('/logout');

        $respuesta->assertRedirect('/');
    }
}
