<?php

declare(strict_types=1);

namespace Ventas\Estadisticas\Domain\Repositorios;

use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;

interface EstadisticasRepository
{
    public function resumenVentas(PeriodoEstadisticas $periodo): array;

    public function importesVentas(PeriodoEstadisticas $periodo): array;

    public function evolucionVentas(PeriodoEstadisticas $periodo): array;

    public function ventasPorFormaPago(PeriodoEstadisticas $periodo): array;

    public function productosMasVendidos(PeriodoEstadisticas $periodo, int $limite): array;

    public function productosMenorMovimiento(PeriodoEstadisticas $periodo, int $limite): array;

    public function clientesMayorActividad(PeriodoEstadisticas $periodo, int $limite): array;

    public function actividadTemporal(PeriodoEstadisticas $periodo): array;

    public function situacionStock(): array;

    public function stockCritico(int $limite): array;

    public function situacionCuentasCorrientes(): array;
}
