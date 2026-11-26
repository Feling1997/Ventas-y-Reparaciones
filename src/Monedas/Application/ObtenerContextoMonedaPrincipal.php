<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use InvalidArgumentException;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class ObtenerContextoMonedaPrincipal
{
    public function __construct(private readonly MonedaRepository $monedaRepository)
    {
    }

    public function ejecutar(): ContextoMonetario
    {
        $moneda = $this->monedaRepository->obtenerPrincipal();

        if (! $moneda instanceof Moneda || ! $moneda->activa()) {
            throw new InvalidArgumentException('No existe una moneda principal activa configurada.');
        }

        $contexto = ContextoMonetario::desdeMoneda($moneda);

        return $contexto;
    }
}
