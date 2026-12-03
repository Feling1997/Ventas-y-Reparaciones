<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Repositorios;

interface AdjuntoRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listar(int $reparacionId): array;

    /**
     * @param  array<string, mixed>  $campos
     */
    public function crear(array $campos): int;

    /**
     * @return array{ruta: string, miniatura: string|null}|null
     */
    public function buscar(int $id): ?array;

    public function eliminar(int $id): bool;
}
