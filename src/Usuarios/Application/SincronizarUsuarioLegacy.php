<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Application;

use Ventas\Roles\Domain\Repositorios\RolRepository;
use Ventas\Usuarios\Domain\Repositorios\UsuarioRepository;

final class SincronizarUsuarioLegacy
{
    public function __construct(private readonly UsuarioRepository $usuarioRepository, private readonly RolRepository $roles)
    {
    }

    /**
     * @param array<string, mixed> $usuarioSesion
     */
    public function ejecutar(array $usuarioSesion): void
    {
        $rolLegacy = strtoupper((string) ($usuarioSesion['rol'] ?? ''));
        $nombreRol = $rolLegacy === 'ADMIN' ? 'Administrador' : 'Vendedor';
        $idRol = $this->roles->buscarIdPorNombre($nombreRol);

        if ($idRol !== null) {
            $this->usuarioRepository->sincronizarLegacy($usuarioSesion, $idRol);
        }
    }
}
