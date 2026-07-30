<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Application;

use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class EliminarUsuarioCore
{
    public function __construct(private readonly UsuarioRepository $usuarioRepository)
    {
    }

    public function ejecutar(int $id, int $actorId): bool
    {
        $eliminado = $this->usuarioRepository->eliminar($id, $actorId);

        return $eliminado;
    }
}
