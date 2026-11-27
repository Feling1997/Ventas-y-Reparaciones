<?php

declare(strict_types=1);

namespace Ventas\Clientes\Domain\Repositorios;

use Ventas\Clientes\Domain\Entidades\Cliente;

interface ClienteRepository
{
    /**
     * @return Cliente[]
     */
    public function listar(): array;

    public function buscarPorId(int $id): ?Cliente;

    public function existeDocumento(string $documentoNormalizado, ?int $exceptoId = null): bool;

    /**
     * @return Cliente[]
     */
    public function buscar(string $texto, int $limite = 20): array;

    public function guardar(Cliente $cliente): Cliente;

    public function actualizar(Cliente $cliente): void;

    public function eliminar(int $id): void;

    public function tieneHistorialAsociado(int $id): bool;

    public function inicializarEsquemaFiscal(): void;
}
