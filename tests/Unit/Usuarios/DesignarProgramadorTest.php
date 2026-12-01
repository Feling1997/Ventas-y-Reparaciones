<?php

declare(strict_types=1);

namespace Tests\Unit\Usuarios;

use PHPUnit\Framework\TestCase;
use Ventas\Usuarios\Application\DesignarProgramador;
use Ventas\Usuarios\Domain\Repositorios\ProgramadorRepository;

/** El programador se designa solo desde la consola y conserva todos los permisos. */
final class DesignarProgramadorTest extends TestCase
{
    public function test_designa_al_usuario_indicado(): void
    {
        $repositorio = $this->repositorio(['ok' => true, 'error' => '']);
        $resultado = (new DesignarProgramador($repositorio))->ejecutar('  franco ');

        self::assertTrue($resultado['ok']);
        self::assertSame(['franco'], $repositorio->designados);
        self::assertStringContainsString('todos los permisos', $resultado['mensaje']);
    }

    public function test_sin_usuario_no_hace_nada(): void
    {
        $repositorio = $this->repositorio(['ok' => true, 'error' => '']);
        $resultado = (new DesignarProgramador($repositorio))->ejecutar('   ');

        self::assertFalse($resultado['ok']);
        self::assertSame([], $repositorio->designados);
    }

    public function test_informa_el_error_del_repositorio(): void
    {
        $resultado = (new DesignarProgramador($this->repositorio(['ok' => false, 'error' => 'No existe el usuario "x".'])))->ejecutar('x');

        self::assertFalse($resultado['ok']);
        self::assertSame('No existe el usuario "x".', $resultado['mensaje']);
    }

    /** @param array{ok: bool, error: string} $respuesta */
    private function repositorio(array $respuesta): ProgramadorRepository
    {
        $repositorio = new class ($respuesta) implements ProgramadorRepository {
            /** @var list<string> */
            public array $designados = [];

            /** @param array{ok: bool, error: string} $respuesta */
            public function __construct(private readonly array $respuesta)
            {
            }

            public function designar(string $usuario): array
            {
                $this->designados[] = $usuario;

                return $this->respuesta;
            }
        };

        return $repositorio;
    }
}
