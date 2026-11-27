<?php

declare(strict_types=1);

namespace Ventas\Core\Permisos\Application;

use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;

final class ActivarPermisoRol
{
    public function __construct(
        private readonly PermisoRepository $permisoRepository,
        private readonly EstadoFuncionalidades $estadoFuncionalidades
    ) {}

    public function ejecutar(int $rolId, int $permisoId): bool
    {
        $permiso = $this->permisoRepository->buscarPorId($permisoId);
        $codigo = $permiso?->codigo() ?? '';
        $modulo = $this->estadoFuncionalidades->moduloDePermiso($codigo);
        $habilitado = $permiso !== null
            && ($modulo === null || $this->estadoFuncionalidades->habilitada($modulo));
        $activado = $habilitado && $this->permisoRepository->activarParaRol($rolId, $permisoId);

        return $activado;
    }
}
