<?php

declare(strict_types=1);

namespace Ventas\Roles\Application;

use Ventas\Roles\Domain\Repositorios\RolRepository;

final class DesactivarRol
{
    public function __construct(private readonly RolRepository $rolRepository)
    {
    }

    public function ejecutar(int $id): bool
    {
        $desactivado = $this->rolRepository->desactivar($id);

        return $desactivado;
    }
}
