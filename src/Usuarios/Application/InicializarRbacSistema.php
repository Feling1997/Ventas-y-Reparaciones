<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Application;

use Ventas\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Roles\Domain\Repositorios\RolRepository;
use Ventas\Usuarios\Domain\Repositorios\UsuarioRepository;

final class InicializarRbacSistema
{
    public function __construct(
        private readonly RolRepository $rolRepository,
        private readonly PermisoRepository $permisoRepository,
        private readonly UsuarioRepository $usuarioRepository
    ) {
    }

    public function ejecutar(): void
    {
        $this->rolRepository->asegurarIniciales();
        $this->permisoRepository->asegurarIniciales();
        $this->usuarioRepository->asegurarUsuarioTecnico();
    }
}
