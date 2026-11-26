<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

final class CrearMoneda
{
    public function __construct(private readonly MonedaRepository $monedaRepository)
    {
    }

    /** @param array<string, bool|int|string> $datos */
    public function ejecutar(array $datos): Moneda
    {
        $datos['codigo'] = strtoupper(trim((string) $datos['codigo']));
        $datos['es_base'] = false;
        $resultado = $this->monedaRepository->crear($datos);

        return $resultado;
    }
}
