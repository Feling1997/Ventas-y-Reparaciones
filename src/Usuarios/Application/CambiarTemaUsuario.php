<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Application;

use Ventas\Usuarios\Domain\Repositorios\TemaUsuarioRepository;

/** Guarda el modo claro u oscuro que eligió el usuario (UI-040). */
final class CambiarTemaUsuario
{
    public function __construct(private readonly TemaUsuarioRepository $repository)
    {
    }

    public function ejecutar(int $usuarioId, bool $oscuro): bool
    {
        $ok = $this->repository->guardar($usuarioId, $oscuro);

        return $ok;
    }
}
