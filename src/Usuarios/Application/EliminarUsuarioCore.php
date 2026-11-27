<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Application;

use Ventas\Usuarios\Domain\Repositorios\UsuarioRepository;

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
