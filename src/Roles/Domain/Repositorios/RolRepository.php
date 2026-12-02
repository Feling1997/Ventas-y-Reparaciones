<?php

declare(strict_types=1);

namespace Ventas\Roles\Domain\Repositorios;

use Ventas\Roles\Domain\Entidades\Rol;

interface RolRepository
{
    /**
     * @return Rol[]
     */
    public function listar(): array;

    public function buscarPorId(int $id): ?Rol;

    /** ARQ-004: id del rol con ese nombre, o null si no existe. */
    public function buscarIdPorNombre(string $nombre): ?int;

    public function guardar(array $datos): Rol;

    public function desactivar(int $id): bool;

    public function asegurarIniciales(): void;
}
