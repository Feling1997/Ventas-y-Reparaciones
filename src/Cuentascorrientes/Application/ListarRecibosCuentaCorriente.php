<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Application;

use Ventas\CuentasCorrientes\Domain\Repositorios\CuentaCorrienteRepository;

final class ListarRecibosCuentaCorriente
{
    public function __construct(private readonly CuentaCorrienteRepository $cuentaCorrienteRepository)
    {
    }

    /** @param array<string, string> $filtros */
    public function ejecutar(array $filtros = [], string $orden = 'fecha', string $direccion = 'DESC'): array
    {
        $recibos = $this->cuentaCorrienteRepository->listarRecibos($filtros, $orden, $direccion);

        return $recibos;
    }
}
