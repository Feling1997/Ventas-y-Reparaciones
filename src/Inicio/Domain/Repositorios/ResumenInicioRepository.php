<?php

declare(strict_types=1);

namespace Ventas\Inicio\Domain\Repositorios;

use Ventas\Estadisticas\Domain\Valores\PeriodoEstadisticas;

interface ResumenInicioRepository
{
    public function resumen(PeriodoEstadisticas $periodo): array;
    public function importes(PeriodoEstadisticas $periodo): array;
    public function evolucion(PeriodoEstadisticas $periodo): array;
    public function stock(): array;
    public function recientes(PeriodoEstadisticas $periodo): array;
}
