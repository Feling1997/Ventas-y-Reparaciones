<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Application;

use Ventas\Usuarios\Domain\Repositorios\ProgramadorRepository;

/**
 * Designa al programador del sistema: un usuario con el rol «Técnico del sistema».
 * Ese usuario tiene todos los permisos siempre y nadie se los puede quitar desde la administración
 * (no se puede modificar, desactivar ni eliminar). Solo se hace desde la consola del servidor:
 * php artisan usuarios:programador <usuario>
 */
final class DesignarProgramador
{
    public function __construct(private readonly ProgramadorRepository $repository)
    {
    }

    /** @return array{ok: bool, mensaje: string} */
    public function ejecutar(string $usuario): array
    {
        $usuario = trim($usuario);
        $resultado = ['ok' => false, 'mensaje' => 'Escribí el nombre de usuario.'];

        if ($usuario !== '') {
            $guardado = $this->repository->designar($usuario);
            $resultado = $guardado['ok']
                ? ['ok' => true, 'mensaje' => 'El usuario "' . $usuario . '" ahora es programador: tiene todos los permisos y nadie se los puede quitar.']
                : ['ok' => false, 'mensaje' => $guardado['error']];
        }

        return $resultado;
    }
}
