<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Repositorios;

interface ReparacionRepository
{
    /**
     * Reparación con contacto, equipo y estado, o null si no existe.
     *
     * @return array<string, mixed>|null
     */
    public function buscar(int $id): ?array;

    /**
     * Datos que imprime el ticket, o null si no existe.
     *
     * @return array<string, mixed>|null
     */
    public function datosTicket(int $id): ?array;

    /**
     * Null si la reparación no existe.
     */
    public function tieneFechaEntrega(int $id): ?bool;

    /**
     * @param  array<string, mixed>  $campos
     * @return array{id: int, codigo: string}
     */
    public function crear(array $campos): array;

    /**
     * False si la reparación no existe o no se guardó.
     *
     * @param  array<string, mixed>  $campos
     */
    public function actualizar(int $id, array $campos): bool;

    public function cambiarEstado(int $id, int $estadoId): bool;

    /**
     * Criterios: q, contacto_ids, estados, activo (?bool), fecha_desde, fecha_hasta, contacto_id, orden, direccion.
     *
     * @param  array<string, mixed>  $criterios
     * @return array{data: array<int, array<string, mixed>>, pagination: array<string, int>}
     */
    public function listar(array $criterios, int $pagina, int $porPagina): array;

    /**
     * @param  array<string, mixed>  $criterios
     * @return array<int, string>
     */
    public function clientesEnOrden(array $criterios): array;

    /**
     * @param  array<string, mixed>  $criterios
     * @return array<string, mixed>
     */
    public function resumir(array $criterios): array;
}
