<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use Ventas\Auth\Application\IniciarAccesoLocal;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Core\Usuarios\Domain\Entidades\UsuarioCore;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class IniciarAccesoLocalTest extends TestCase
{
    public function test_inicia_sesion_con_usuario_real_activo_y_permisos_filtrados(): void
    {
        $usuario = $this->usuario(false);
        $usuarios = $this->createMock(UsuarioRepository::class);
        $usuarios->method('buscarPorId')->with(21)->willReturn($usuario);
        $permisos = $this->createMock(PermisoRepository::class);
        $permisos->method('permisosDeRol')->with(3)->willReturn(['ventas.ver', 'productos.ver']);
        $configuracion = $this->configuracion([
            'auth_modo' => 'local_directo',
            'acceso_local_usuario_id' => '21',
            'modulo_productos_habilitado' => '0',
        ]);
        $sesiones = $this->createMock(SesionAuthRepository::class);
        $sesiones->expects(self::once())->method('guardarUsuario');
        $casoUso = new IniciarAccesoLocal(
            $usuarios,
            $permisos,
            new EstadoFuncionalidades($configuracion)
        );

        $sesion = $casoUso->ejecutar(true, $configuracion, $sesiones);

        self::assertSame(21, $sesion['id'] ?? null);
        self::assertSame(['ventas.ver'], $sesion['permisos'] ?? []);
        self::assertTrue((bool) ($sesion['acceso_local'] ?? false));
    }

    public function test_nunca_autentica_automaticamente_al_usuario_sistema(): void
    {
        $usuarios = $this->createMock(UsuarioRepository::class);
        $usuarios->method('buscarPorId')->willReturn($this->usuario(true));
        $permisos = $this->createMock(PermisoRepository::class);
        $configuracion = $this->configuracion([
            'auth_modo' => 'local_directo',
            'acceso_local_usuario_id' => '21',
        ]);
        $sesiones = $this->createMock(SesionAuthRepository::class);
        $sesiones->expects(self::never())->method('guardarUsuario');
        $casoUso = new IniciarAccesoLocal(
            $usuarios,
            $permisos,
            new EstadoFuncionalidades($configuracion)
        );

        self::assertNull($casoUso->ejecutar(true, $configuracion, $sesiones));
    }

    private function usuario(bool $sistema): UsuarioCore
    {
        $nombreRol = $sistema ? 'Tecnico del sistema' : 'Vendedor';
        $usuario = new UsuarioCore(
            21,
            null,
            5,
            $sistema ? 'Sistema' : 'Operador',
            $sistema ? 'sistema' : 'operador',
            null,
            null,
            true,
            null,
            [[
                'id' => 3,
                'nombre' => $nombreRol,
                'descripcion' => null,
                'activo' => true,
            ]],
            null
        );

        return $usuario;
    }

    /** @param array<string, mixed> $datos */
    private function configuracion(array $datos): ConfiguracionRepository
    {
        $repositorio = $this->createMock(ConfiguracionRepository::class);
        $repositorio->method('obtenerGeneral')->willReturn($datos);

        return $repositorio;
    }
}
