<?php

declare(strict_types=1);

namespace Ventas\Stock\Application;

use Ventas\Stock\Domain\Repositorios\StockRepository;

final class EliminarStock
{
    public function __construct(private readonly StockRepository $stockRepository)
    {
    }

    /**
     * @return array{eliminado: bool, protegido: bool}
     */
    public function ejecutar(int $id): array
    {
        $protegido = $this->stockRepository->estaAsociadoAProductos($id);
        $eliminado = false;

        if (! $protegido) {
            $eliminado = $this->stockRepository->eliminar($id);
        }

        return [
            'eliminado' => $eliminado,
            'protegido' => $protegido,
        ];
    }
}
