<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

final class ListarMonedas
{
    public function __construct(private readonly MonedaRepository $monedaRepository)
    {
    }

    public function ejecutar(): array
    {
        $resultado = $this->monedaRepository->listar();

        return $resultado;
    }
}
