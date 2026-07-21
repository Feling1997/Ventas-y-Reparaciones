<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Domain\Repositorios;

use Ventas\Presupuestos\Domain\Entidades\DetallePresupuesto;
use Ventas\Presupuestos\Domain\Entidades\Presupuesto;

interface PresupuestoRepository
{
    public function crear(int $idCliente, int $idUsuario, array $items, array $condiciones): array;

    public function buscarPorId(int $id): ?Presupuesto;

    /**
     * @return array<int, DetallePresupuesto>
     */
    public function obtenerDetalle(int $idPresupuesto): array;

    /**
     * @return array{presupuesto: array<string, mixed>, items: array<int, array<string, mixed>>}|null
     */
    public function obtenerComprobante(int $idPresupuesto): ?array;
}
