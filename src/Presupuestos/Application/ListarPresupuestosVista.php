<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Application;

use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;

final class ListarPresupuestosVista
{
    public function __construct(private readonly PresupuestoRepository $presupuestoRepository) {}

    public function ejecutar(string $buscar, string $orden, string $direccion): array
    {
        $presupuestos = $this->presupuestoRepository->listarParaVista($buscar, $orden, $direccion);

        return $presupuestos;
    }
}
