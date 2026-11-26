<?php

declare(strict_types=1);

namespace Ventas\Inicio\Infrastructure;

use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Estadisticas\Domain\Repositorios\EstadisticasRepository;
use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;
use Ventas\Inicio\Domain\Repositorios\ResumenInicioRepository;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;

final class ResumenInicioExistenteRepository implements ResumenInicioRepository
{
    public function __construct(private readonly Container $container)
    {
    }

    public function resumen(PeriodoEstadisticas $periodo): array
    {
        return $this->container->get(EstadisticasRepository::class)->resumenVentas($periodo);
    }

    public function importes(PeriodoEstadisticas $periodo): array
    {
        return $this->container->get(EstadisticasRepository::class)->importesVentas($periodo);
    }

    public function evolucion(PeriodoEstadisticas $periodo): array
    {
        return $this->container->get(EstadisticasRepository::class)->evolucionVentas($periodo);
    }

    public function stock(): array
    {
        return $this->container->get(EstadisticasRepository::class)->situacionStock();
    }

    public function recientes(PeriodoEstadisticas $periodo): array
    {
        $resultado = $this->container->get(VentaRepository::class)->consultar([
            'fecha_desde' => $periodo->desde(), 'fecha_hasta' => $periodo->hasta(),
            'sort' => 'fecha', 'direction' => 'desc',
        ], 5, 0);

        return $resultado['items'];
    }
}
