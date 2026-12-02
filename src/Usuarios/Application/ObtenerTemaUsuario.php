<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Application;

use Ventas\Usuarios\Domain\Repositorios\TemaUsuarioRepository;

/** Indica si el usuario eligió el modo oscuro (UI-040). */
final class ObtenerTemaUsuario
{
    public function __construct(private readonly TemaUsuarioRepository $repository)
    {
    }

    public function ejecutar(int $usuarioId): bool
    {
        $oscuro = $this->repository->esOscuro($usuarioId);

        return $oscuro;
    }
}
