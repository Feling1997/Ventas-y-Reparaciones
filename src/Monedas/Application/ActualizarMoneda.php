<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Excepciones\MonedaBaseInmutable;
use Ventas\Monedas\Domain\Excepciones\MonedaNoEncontrada;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

final class ActualizarMoneda
{
    public function __construct(private readonly MonedaRepository $monedaRepository)
    {
    }

    /** @param array<string, bool|int|string> $datos */
    public function ejecutar(int $id, array $datos): Moneda
    {
        $moneda = $this->monedaRepository->buscarPorId($id);

        if ($moneda === null) {
            throw new MonedaNoEncontrada('La moneda solicitada no existe.');
        }

        if ($moneda->esBase()) {
            throw new MonedaBaseInmutable(
                'La moneda principal no puede desactivarse ni dejar al sistema sin moneda principal.'
            );
        }

        $datos['codigo'] = strtoupper(trim((string) $datos['codigo']));
        $datos['es_base'] = false;
        $resultado = $this->monedaRepository->actualizar($id, $datos);

        return $resultado;
    }
}
