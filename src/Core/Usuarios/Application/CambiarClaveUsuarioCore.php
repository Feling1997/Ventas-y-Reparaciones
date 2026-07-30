<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Application;

use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class CambiarClaveUsuarioCore
{
    public function __construct(private readonly UsuarioRepository $usuarioRepository)
    {
    }

    public function ejecutar(
        int $id,
        string $claveActual,
        string $clave,
        string $confirmacion,
        int $actorId
    ): bool {
        $actualizada = $this->usuarioRepository->cambiarClave(
            $id,
            $claveActual,
            $clave,
            $confirmacion,
            $actorId
        );

        return $actualizada;
    }
}
