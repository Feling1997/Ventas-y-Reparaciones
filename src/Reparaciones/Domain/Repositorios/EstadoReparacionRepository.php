<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Repositorios;

interface EstadoReparacionRepository
{
    /**
     * @return array{id: int, nombre: string, activo: bool}|null
     */
    public function buscar(int $id): ?array;

    /**
     * Id del estado con ese nombre; lo crea si no existe.
     */
    public function obtenerOCrear(string $nombre, int $orden, bool $finaliza): int;

    /**
     * Crea o reactiva los estados indicados.
     *
     * @param  array<int, array{nombre: string, orden: int, finaliza: bool}>  $estados
     */
    public function asegurar(array $estados): void;

    /**
     * Estados activos con esos nombres, ordenados.
     *
     * @param  array<int, string>  $nombres
     * @return array<int, array<string, mixed>>
     */
    public function listarActivos(array $nombres): array;
}
