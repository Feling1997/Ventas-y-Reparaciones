<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Application;

use Ventas\CuentasCorrientes\Domain\Repositorios\CuentaCorrienteRepository;

final class AnularReciboCuentaCorriente
{
    public function __construct(private readonly CuentaCorrienteRepository $cuentaCorrienteRepository)
    {
    }

    /** @return array{ok: bool, error: string} */
    public function ejecutar(int $idRecibo, string $motivo, int $idUsuario): array
    {
        $resultado = $this->cuentaCorrienteRepository->anularRecibo(
            $idRecibo,
            trim($motivo),
            $idUsuario
        );

        return $resultado;
    }
}
