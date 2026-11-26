<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

final class CambiarMonedaPrincipal
{
    public function __construct(private readonly MonedaRepository $monedaRepository)
    {
    }

    /**
     * @param array<string, bool|int|string> $datos
     * @return array<int, \Ventas\Monedas\Domain\Entidades\Moneda>
     */
    public function ejecutar(int $id, array $datos): array
    {
        $datos['codigo'] = strtoupper(trim((string) $datos['codigo']));
        $datos['es_base'] = true;
        $resultado = $this->monedaRepository->cambiarPrincipal($id, $datos);

        return $resultado;
    }
}
