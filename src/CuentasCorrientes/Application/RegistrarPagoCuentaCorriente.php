<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Application;

use Ventas\CuentasCorrientes\Domain\Repositorios\CuentaCorrienteRepository;

final class RegistrarPagoCuentaCorriente
{
    public function __construct(private readonly CuentaCorrienteRepository $cuentaCorrienteRepository) {}

    public function ejecutar(int $idCuenta, int $idCuota, string $importe, string $observacion, int $idUsuario, string $formaPago = 'EFECTIVO', ?string $tipoTarjeta = null, ?int $cuotasTarjeta = null): array
    {
        $resultado = $this->cuentaCorrienteRepository->registrarPago($idCuenta, $idCuota, $importe, $observacion, $idUsuario, $formaPago, $tipoTarjeta, $cuotasTarjeta);

        return $resultado;
    }
}
