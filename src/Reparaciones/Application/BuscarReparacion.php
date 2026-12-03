<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\ReparacionRepository;

final class BuscarReparacion
{
    public function __construct(private readonly ReparacionRepository $reparaciones) {}

    /**
     * @return array<string, mixed>|null
     */
    public function ejecutar(int $id): ?array
    {
        $reparacion = $this->reparaciones->buscar($id);

        return $reparacion;
    }
}
