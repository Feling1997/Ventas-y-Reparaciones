<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ventas\Auth\Application\AutenticarUsuario;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Usuarios\Domain\Entidades\CredencialesUsuario;
use Ventas\Usuarios\Domain\Entidades\PermisosUsuario;
use Ventas\Usuarios\Domain\Repositorios\UsuarioRepository;

/**
 * El inicio de sesión guarda en la sesión el mismo formato que usaba el modelo de usuarios histórico:
 * id, usuario, rol (ADMIN o VENDEDOR) y permisos por módulo ([] = acceso total, ['__none'] = ninguno).
 */
final class AutenticarUsuarioTest extends TestCase
{
    public function test_guarda_en_la_sesion_el_formato_historico(): void
    {
        $repositorio = $this->createMock(UsuarioRepository::class);
        $repositorio->expects(self::once())->method('buscarCredencialesPorUsuario')->with('vendedor1')
            ->willReturn($this->credenciales('VENDEDOR', true, PermisosUsuario::personalizados(['ventas', 'stock'])));
        $sesion = $this->createMock(SesionAuthRepository::class);
        $esperado = ['id' => 7, 'usuario' => 'vendedor1', 'rol' => 'VENDEDOR', 'permisos' => ['ventas', 'stock']];
        $sesion->expects(self::once())->method('guardarUsuario')->with($esperado);

        $resultado = (new AutenticarUsuario($repositorio, $sesion))->ejecutar('  vendedor1 ', ' clave-correcta ');

        self::assertSame(['ok' => true, 'error' => '', 'usuario' => $esperado], $resultado);
    }

    public function test_un_administrador_sin_permisos_propios_conserva_acceso_total(): void
    {
        $repositorio = $this->createMock(UsuarioRepository::class);
        $repositorio->method('buscarCredencialesPorUsuario')->willReturn($this->credenciales('ADMIN', true, PermisosUsuario::desdeLegacy([])));
        $sesion = $this->createMock(SesionAuthRepository::class);

        $resultado = (new AutenticarUsuario($repositorio, $sesion))->ejecutar('vendedor1', 'clave-correcta');

        self::assertTrue($resultado['ok']);
        self::assertSame('ADMIN', $resultado['usuario']['rol']);
        self::assertSame([], $resultado['usuario']['permisos']);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: ?CredencialesUsuario, 3: string}>
     */
    public static function intentosRechazados(): array
    {
        return [
            'usuario vacío' => ['   ', 'clave-correcta', null, 'Completa usuario o contrasena'],
            'clave vacía' => ['vendedor1', '  ', null, 'Completa usuario o contrasena'],
            'usuario inexistente' => ['nadie', 'clave-correcta', null, 'Usuario o contrasena incorrectos'],
        ];
    }

    #[DataProvider('intentosRechazados')]
    public function test_rechaza_datos_incompletos_o_usuario_inexistente(string $usuario, string $clave, ?CredencialesUsuario $credenciales, string $error): void
    {
        $repositorio = $this->createMock(UsuarioRepository::class);
        $repositorio->method('buscarCredencialesPorUsuario')->willReturn($credenciales);
        $sesion = $this->createMock(SesionAuthRepository::class);
        $sesion->expects(self::never())->method('guardarUsuario');

        $resultado = (new AutenticarUsuario($repositorio, $sesion))->ejecutar($usuario, $clave);

        self::assertSame(['ok' => false, 'error' => $error, 'usuario' => null], $resultado);
    }

    public function test_rechaza_usuario_inactivo_y_clave_incorrecta(): void
    {
        $sesion = $this->createMock(SesionAuthRepository::class);
        $sesion->expects(self::never())->method('guardarUsuario');
        $inactivo = $this->createMock(UsuarioRepository::class);
        $inactivo->method('buscarCredencialesPorUsuario')->willReturn($this->credenciales('VENDEDOR', false, PermisosUsuario::todos()));
        $activo = $this->createMock(UsuarioRepository::class);
        $activo->method('buscarCredencialesPorUsuario')->willReturn($this->credenciales('VENDEDOR', true, PermisosUsuario::todos()));

        $resultadoInactivo = (new AutenticarUsuario($inactivo, $sesion))->ejecutar('vendedor1', 'clave-correcta');
        $resultadoClave = (new AutenticarUsuario($activo, $sesion))->ejecutar('vendedor1', 'otra-clave');

        self::assertSame('Usuario inactivo', $resultadoInactivo['error']);
        self::assertSame('Usuario o contrasena incorrectos', $resultadoClave['error']);
    }

    private function credenciales(string $rol, bool $activo, PermisosUsuario $permisos): CredencialesUsuario
    {
        return new CredencialesUsuario(7, 'vendedor1', password_hash('clave-correcta', PASSWORD_BCRYPT), $rol, $activo, $permisos);
    }
}
