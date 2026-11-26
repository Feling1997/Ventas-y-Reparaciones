<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Permisos;

use PHPUnit\Framework\TestCase;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Permisos\Application\ActivarPermisoRol;
use Ventas\Core\Permisos\Domain\Entidades\Permiso;
use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;

final class ActivarPermisoRolTest extends TestCase
{
    public function test_no_activa_un_permiso_de_una_funcionalidad_deshabilitada(): void
    {
        $configuracion = $this->createMock(ConfiguracionRepository::class);
        $configuracion->method('obtenerGeneral')->willReturn(['modulo_ventas_habilitado' => '0']);
        $repositorio = $this->createMock(PermisoRepository::class);
        $repositorio->expects(self::once())
            ->method('buscarPorId')
            ->with(8)
            ->willReturn(new Permiso(8, 'ventas', 'crear', 'ventas.crear', null, true));
        $repositorio->expects(self::never())->method('activarParaRol');
        $casoDeUso = new ActivarPermisoRol($repositorio, new EstadoFuncionalidades($configuracion));

        $resultado = $casoDeUso->ejecutar(3, 8);

        self::assertFalse($resultado);
    }

    public function test_activa_un_permiso_de_una_funcionalidad_habilitada(): void
    {
        $configuracion = $this->createMock(ConfiguracionRepository::class);
        $configuracion->method('obtenerGeneral')->willReturn(['modulo_ventas_habilitado' => '1']);
        $repositorio = $this->createMock(PermisoRepository::class);
        $repositorio->method('buscarPorId')
            ->willReturn(new Permiso(8, 'ventas', 'crear', 'ventas.crear', null, true));
        $repositorio->expects(self::once())->method('activarParaRol')->with(3, 8)->willReturn(true);
        $casoDeUso = new ActivarPermisoRol($repositorio, new EstadoFuncionalidades($configuracion));

        $resultado = $casoDeUso->ejecutar(3, 8);

        self::assertTrue($resultado);
    }
}
