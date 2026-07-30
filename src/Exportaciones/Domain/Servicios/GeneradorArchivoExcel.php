<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Domain\Servicios;

interface GeneradorArchivoExcel
{
    /**
     * @param  array<string, mixed>  $reporte
     * @return array{nombre: string, contenido: string}
     */
    public function generar(array $reporte, array $empresa): array;
}
