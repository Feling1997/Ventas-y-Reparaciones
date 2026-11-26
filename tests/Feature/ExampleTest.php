<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Core\Infrastructure\Container\Container;

final class ExampleTest extends TestCase
{
    public function test_la_aplicacion_solicita_login_sin_una_sesion_activa(): void
    {
        $sesion = $this->createMock(SesionAuthRepository::class);
        $sesion->method('obtenerUsuario')->willReturn(null);
        $this->app->make(Container::class)->instance(SesionAuthRepository::class, $sesion);
        $respuesta = $this->get('/');

        $respuesta->assertRedirect('/login');
    }
}
