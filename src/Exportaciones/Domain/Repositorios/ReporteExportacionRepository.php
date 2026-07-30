<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Domain\Repositorios;

interface ReporteExportacionRepository
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return array<int, array<string, mixed>>
     */
    public function obtener(string $reporte, array $filtros): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function productosBalanza(): array;
}
