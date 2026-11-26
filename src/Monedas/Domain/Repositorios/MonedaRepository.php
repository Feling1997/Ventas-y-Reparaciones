<?php

declare(strict_types=1);

namespace Ventas\Monedas\Domain\Repositorios;

use Ventas\Monedas\Domain\Entidades\Moneda;

interface MonedaRepository
{
    /** @return Moneda[] */
    public function listar(): array;

    /** @return Moneda[] */
    public function listarActivas(): array;

    public function buscarPorId(int $id): ?Moneda;

    public function buscarPorCodigo(string $codigo): ?Moneda;

    public function obtenerPrincipal(): ?Moneda;

    /** @param array<string, bool|int|string> $datos */
    public function crear(array $datos): Moneda;

    /** @param array<string, bool|int|string> $datos */
    public function actualizar(int $id, array $datos): Moneda;

    /**
     * @param array<string, bool|int|string> $datos
     * @return Moneda[]
     */
    public function cambiarPrincipal(int $id, array $datos): array;
}
