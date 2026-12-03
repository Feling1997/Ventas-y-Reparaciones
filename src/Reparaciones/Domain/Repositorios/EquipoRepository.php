<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Repositorios;

interface EquipoRepository
{
    /**
     * @return array<string, mixed>|null
     */
    public function buscar(int $id): ?array;

    public function existe(int $id): bool;

    /**
     * @param  array<string, mixed>  $campos
     */
    public function crear(array $campos): int;

    /**
     * False si el equipo no existe o no se guardó.
     *
     * @param  array<string, mixed>  $campos
     */
    public function actualizar(int $id, array $campos): bool;

    /**
     * Equipos (con actualizado_en) del más reciente al más viejo, filtrados por comienzo de marca o modelo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarRecientes(string $buscar): array;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarCoincidente(int $contactoId, string $marca, string $modelo): ?array;
}
