<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Domain\Repositorios;

interface CrearCuentaCorrienteVentaRepository
{
    public function crearCuentaDesdeVenta(
        int $idVenta,
        int $idCliente,
        string $concepto,
        string $saldo,
        int $cantidadCuotas,
        string $primerVencimiento,
        array $cuotas,
        string $importeFinanciado,
        string $observaciones,
        string $tipoInteres,
        string $porcentajeInteres,
        string $importeInteres,
        string $modalidadVencimiento,
        int $intervaloCantidad,
        string $intervaloUnidad,
        ?int $diaFijo,
        int $idUsuario
    ): void;
}
