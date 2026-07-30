<?php

declare(strict_types=1);

namespace Ventas\Productos\Application;

use Ventas\Productos\Domain\Repositorios\ProductoRepository;

final class PuedeEliminarProducto
{
    public function __construct(private readonly ProductoRepository $productoRepository)
    {
    }

    public function ejecutar(int $id): bool
    {
        $puedeEliminar = ! $this->productoRepository->tieneHistorialAsociado($id);

        return $puedeEliminar;
    }
}
