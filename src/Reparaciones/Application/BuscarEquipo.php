<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\EquipoRepository;

final class BuscarEquipo
{
    public function __construct(private readonly EquipoRepository $equipos) {}

    /**
     * @return array<string, mixed>|null
     */
    public function ejecutar(int $id): ?array
    {
        $equipo = $this->equipos->buscar($id);

        return $equipo;
    }
}
