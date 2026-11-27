<?php

declare(strict_types=1);

namespace Tests\Unit\Core\Usuarios;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ventas\Core\Usuarios\Application\RestablecerAccesoAdministrador;
use Ventas\Core\Usuarios\Domain\Repositorios\AccesoAdministradorRepository;

final class RestablecerAccesoAdministradorTest extends TestCase
{
    public function test_crea_un_administrador_con_datos_validos(): void
    {
        $repositorio = $this->repositorio(['ok' => true, 'creado' => true, 'error' => '']);
        $resultado = (new RestablecerAccesoAdministrador($repositorio))->ejecutar('  admin  ', 'ClaveSegura1', 'ClaveSegura1');

        self::assertTrue($resultado['ok']);
        self::assertTrue($resultado['creado']);
        self::assertSame([['admin', 'ClaveSegura1']], $repositorio->llamadas);
    }

    public function test_informa_restablecimiento_de_un_usuario_existente(): void
    {
        $repositorio = $this->repositorio(['ok' => true, 'creado' => false, 'error' => '']);
        $resultado = (new RestablecerAccesoAdministrador($repositorio))->ejecutar('dueno', 'ClaveSegura1', 'ClaveSegura1');

        self::assertTrue($resultado['ok']);
        self::assertFalse($resultado['creado']);
        self::assertStringContainsString('restablecido', $resultado['mensaje']);
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos_sin_tocar_el_repositorio(string $usuario, string $clave, string $confirmacion, string $mensaje): void
    {
        $repositorio = $this->repositorio(['ok' => true, 'creado' => true, 'error' => '']);
        $resultado = (new RestablecerAccesoAdministrador($repositorio))->ejecutar($usuario, $clave, $confirmacion);

        self::assertFalse($resultado['ok']);
        self::assertStringContainsString($mensaje, $resultado['mensaje']);
        self::assertSame([], $repositorio->llamadas);
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function datosInvalidos(): array
    {
        $datos = [
            'usuario vacio' => ['   ', 'ClaveSegura1', 'ClaveSegura1', 'obligatorio'],
            'usuario tecnico' => ['Sistema', 'ClaveSegura1', 'ClaveSegura1', 'técnico'],
            'clave corta' => ['admin', 'corta', 'corta', 'al menos 8'],
            'clave con espacios' => ['admin', ' ClaveSegura1', ' ClaveSegura1', 'espacios'],
            'confirmacion distinta' => ['admin', 'ClaveSegura1', 'ClaveSegura2', 'no coincide'],
        ];

        return $datos;
    }

    public function test_devuelve_el_error_del_repositorio(): void
    {
        $repositorio = $this->repositorio(['ok' => false, 'creado' => false, 'error' => 'No existe el rol activo "Administrador".']);
        $resultado = (new RestablecerAccesoAdministrador($repositorio))->ejecutar('admin', 'ClaveSegura1', 'ClaveSegura1');

        self::assertFalse($resultado['ok']);
        self::assertStringContainsString('Administrador', $resultado['mensaje']);
    }

    /** @param array{ok: bool, creado: bool, error: string} $respuesta */
    private function repositorio(array $respuesta): AccesoAdministradorRepository
    {
        $repositorio = new class ($respuesta) implements AccesoAdministradorRepository {
            /** @var array<int, array{string, string}> */
            public array $llamadas = [];

            /** @param array{ok: bool, creado: bool, error: string} $respuesta */
            public function __construct(private readonly array $respuesta)
            {
            }

            public function restablecer(string $usuario, string $clave): array
            {
                $this->llamadas[] = [$usuario, $clave];

                return $this->respuesta;
            }
        };

        return $repositorio;
    }
}
