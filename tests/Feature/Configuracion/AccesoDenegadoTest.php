<?php

declare(strict_types=1);

namespace Tests\Feature\Configuracion;

use Tests\TestCase;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Core\Infrastructure\Container\Container;

final class AccesoDenegadoTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $usuarioNoLocal = [
        'id' => 0,
        'usuario' => 'vendedor_prueba',
        'rol' => 'Vendedor',
        'permisos' => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $sesion = new class ($this->usuarioNoLocal) implements SesionAuthRepository {
            /** @param array<string, mixed>|null $usuario */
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
        $this->app->make(Container::class)->instance(SesionAuthRepository::class, $sesion);
    }

    public function test_acceso_administrativo_sin_sesion_local_responde_403_con_el_mismo_mensaje(): void
    {
        $pagina = $this->withSession(['usuario_logueado' => $this->usuarioNoLocal])->get('/acceso-administrativo');
        $envio = $this->withSession(['usuario_logueado' => $this->usuarioNoLocal])
            ->post('/acceso-administrativo', ['usuario' => 'x', 'clave' => 'y']);

        $pagina->assertForbidden()->assertSee('El acceso administrativo sólo está disponible desde una sesión local.');
        $envio->assertForbidden();
    }

    public function test_configuracion_de_acceso_sin_sistema_ni_sesion_local_responde_403(): void
    {
        $respuesta = $this->withSession(['usuario_logueado' => $this->usuarioNoLocal])->get('/configuracion/acceso');

        $respuesta->assertForbidden()->assertSee('Acceso denegado.');
    }
}
