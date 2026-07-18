<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

final class ObtenerResumenReparaciones
{
    public function __construct(private readonly ListarReparaciones $listarReparaciones)
    {
    }

    /**
     * @param array<string, mixed> $filtros
     * @return array<string, mixed>
     */
    public function ejecutar(array $filtros = []): array
    {
        $resumen = $this->listarReparaciones->resumir($filtros);

        return $resumen;
    }
}
