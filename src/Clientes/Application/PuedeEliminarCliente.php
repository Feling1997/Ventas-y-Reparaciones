<?php

declare(strict_types=1);

namespace Ventas\Clientes\Application;

use Ventas\Clientes\Domain\Repositorios\ClienteRepository;

final class PuedeEliminarCliente
{
    public function __construct(private readonly ClienteRepository $clienteRepository)
    {
    }

    public function ejecutar(int $id): bool
    {
        $puedeEliminar = ! $this->clienteRepository->tieneHistorialAsociado($id);

        return $puedeEliminar;
    }
}
