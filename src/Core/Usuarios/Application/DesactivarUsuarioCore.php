<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Application;

use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class DesactivarUsuarioCore
{
    public function __construct(private readonly UsuarioRepository $usuarioRepository)
    {
    }

    public function ejecutar(int $id, bool $activo, int $actorId): bool
    {
        $desactivado = $this->usuarioRepository->cambiarEstado($id, $activo, $actorId);

        return $desactivado;
    }
}
