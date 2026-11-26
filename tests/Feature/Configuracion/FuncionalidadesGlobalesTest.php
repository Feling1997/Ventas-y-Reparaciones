<?php

declare(strict_types=1);

namespace Tests\Feature\Configuracion;

use Tests\TestCase;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Infrastructure\Container\Container;

final class FuncionalidadesGlobalesTest extends TestCase
{
    public function test_modulo_deshabilitado_desaparece_del_menu_y_bloquea_url_y_ajax(): void
    {
        $this->configurarFuncionalidades(['modulo_estadisticas_habilitado' => '0']);
        $sesion = $this->sesionSistema();
        $this->configurarSesion($sesion);

        $panel = $this->withSession(['usuario_logueado' => $sesion])
            ->get('/configuracion/funcionalidades');
        $directa = $this->withSession(['usuario_logueado' => $sesion])->get('/estadisticas');
        $ajax = $this->withSession(['usuario_logueado' => $sesion])
            ->withHeaders(['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->get('/estadisticas');

        $panel->assertOk();
        $panel->assertDontSee('href="http://localhost/estadisticas"', false);
        $directa->assertForbidden();
        $ajax->assertForbidden()->assertJson(['ok' => false, 'message' => 'Acceso denegado.']);
    }

    public function test_sistema_conserva_panel_central_aunque_configuracion_este_deshabilitada(): void
    {
        $this->configurarFuncionalidades(['modulo_configuracion_habilitado' => '0']);
        $sesion = $this->sesionSistema();
        $this->configurarSesion($sesion);

        $respuesta = $this->withSession(['usuario_logueado' => $sesion])
            ->get('/configuracion/funcionalidades');

        $respuesta->assertOk()->assertSee('Funcionalidades de la instalación');
        $respuesta->assertDontSee('Permisos habilitados');
    }

    /** @param array<string, mixed> $valores */
    private function configurarFuncionalidades(array $valores): void
    {
        $repositorio = $this->createMock(ConfiguracionRepository::class);
        $repositorio->method('obtenerGeneral')->willReturn($valores);
        $repositorio->method('obtenerAuth')->willReturn([
            'auth_modo' => 'login',
            'acceso_local_habilitado' => false,
            'acceso_local_usuario_id' => 0,
        ]);
        $this->app->instance(ConfiguracionRepository::class, $repositorio);
    }

    /** @param array<string, mixed> $sesion */
    private function configurarSesion(array $sesion): void
    {
        $repositorio = $this->createMock(SesionAuthRepository::class);
        $repositorio->method('obtenerUsuario')->willReturn($sesion);
        $this->app->make(Container::class)->instance(SesionAuthRepository::class, $repositorio);
    }

    /** @return array<string, mixed> */
    private function sesionSistema(): array
    {
        $sesion = [
            'id' => 5,
            'usuario' => 'sistema',
            'rol' => 'Tecnico del sistema',
            'permisos' => [],
        ];

        return $sesion;
    }
}
