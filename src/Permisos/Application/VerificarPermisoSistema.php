<?php

declare(strict_types=1);

namespace Ventas\Permisos\Application;

use Ventas\Permisos\Domain\Repositorios\PermisoRepository;

final class VerificarPermisoSistema
{
    public function __construct(private readonly PermisoRepository $permisoRepository)
    {
    }

    public function ejecutar(int $usuarioLegacyId, string $codigo): bool
    {
        $permitido = $this->permisoRepository->usuarioTienePermiso($usuarioLegacyId, $codigo);

        return $permitido;
    }
}
