<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use Ventas\Monedas\Domain\Repositorios\CatalogoMonedasRepository;

final class ObtenerCatalogoMonedas
{
    public function __construct(
        private readonly CatalogoMonedasRepository $catalogoMonedasRepository
    ) {
    }

    /** @return array<string, array<int, array<string, int|string|null>>> */
    public function ejecutar(): array
    {
        $resultado = [
            'paises' => $this->catalogoMonedasRepository->paises(),
            'monedas' => $this->catalogoMonedasRepository->monedas(),
        ];

        return $resultado;
    }
}
