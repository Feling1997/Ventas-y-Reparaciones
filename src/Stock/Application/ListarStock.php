<?php

declare(strict_types=1);

namespace Ventas\Stock\Application;

use Ventas\Stock\Domain\Repositorios\StockRepository;

final class ListarStock
{
    public function __construct(private readonly StockRepository $stockRepository) {}

    public function ejecutar(string $orden = 'nombre', string $direccion = 'asc'): array
    {
        return $this->stockRepository->listar($orden, $direccion);
    }
}
