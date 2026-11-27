<?php

declare(strict_types=1);

namespace Tests\Unit\Configuracion;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Ventas\Configuracion\Application\ActualizarConfiguracionInstalacion;
use Ventas\Configuracion\Application\ActualizarConfiguracionAcceso;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Application\ValidarCambioStockGeneral;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;
use Ventas\Core\Usuarios\Domain\Entidades\UsuarioCore;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;
use Ventas\Stock\Domain\Repositorios\StockRepository;

final class ActualizarConfiguracionInstalacionTest extends TestCase
{
    public function test_sistema_guarda_funcionalidades_sin_modificar_el_acceso(): void
    {
        $configuracion = $this->createMock(ConfiguracionRepository::class);
        $configuracion->method('obtenerGeneral')->willReturn(['stock_general_habilitado' => '0']);
        $configuracion->method('stockGeneralHabilitado')->willReturn(false);
        $configuracion->expects(self::once())->method('guardar')->with(self::callback(
            static fn (array $datos): bool => $datos['modulo_productos_habilitado'] === '1'
                && $datos['modulo_stock_habilitado'] === '0'
                && ! array_key_exists('auth_modo', $datos)
                && ! array_key_exists('acceso_local_usuario_id', $datos)
        ))->willReturn(true);
        $usuarios = $this->createMock(UsuarioRepository::class);
        $usuarios->method('buscarPorId')->willReturnCallback(
            fn (int $id): ?UsuarioCore => $id === 5 ? $this->usuarioSistema() : $this->usuarioOperador()
        );
        $usuarios->method('buscarPorLegacyId')->willReturn(null);
        $stock = $this->createMock(StockRepository::class);
        $casoUso = new ActualizarConfiguracionInstalacion(
            $configuracion,
            new EstadoFuncionalidades($configuracion),
            new ValidarCambioStockGeneral($configuracion, $stock),
            new VerificarUsuarioSistema($usuarios)
        );

        $guardado = $casoUso->ejecutar([
            'funcionalidades' => ['productos' => '1'],
        ], 5);

        self::assertTrue($guardado);
    }

    public function test_rechaza_usar_sistema_como_usuario_automatico(): void
    {
        $configuracion = $this->createMock(ConfiguracionRepository::class);
        $configuracion->method('obtenerGeneral')->willReturn(['stock_general_habilitado' => '0']);
        $configuracion->method('stockGeneralHabilitado')->willReturn(false);
        $usuarios = $this->createMock(UsuarioRepository::class);
        $usuarios->method('buscarPorId')->willReturn($this->usuarioSistema());
        $usuarios->method('buscarPorLegacyId')->willReturn(null);
        $configuracion->expects(self::never())->method('guardar');
        $casoUso = new ActualizarConfiguracionAcceso(
            $configuracion,
            $usuarios,
            new VerificarUsuarioSistema($usuarios)
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('distinto de Sistema');
        $casoUso->ejecutar('local_directo', 5, 5);
    }

    private function usuarioSistema(): UsuarioCore
    {
        $usuario = $this->usuario(5, 'sistema', 'Tecnico del sistema');

        return $usuario;
    }

    private function usuarioOperador(): UsuarioCore
    {
        $usuario = $this->usuario(21, 'operador', 'Vendedor');

        return $usuario;
    }

    private function usuario(int $id, string $nombre, string $rol): UsuarioCore
    {
        $usuario = new UsuarioCore(
            $id,
            null,
            null,
            ucfirst($nombre),
            $nombre,
            null,
            null,
            true,
            null,
            [['id' => $id, 'nombre' => $rol, 'descripcion' => null, 'activo' => true]],
            null
        );

        return $usuario;
    }
}
