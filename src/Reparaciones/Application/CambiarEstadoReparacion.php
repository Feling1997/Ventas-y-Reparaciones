<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\EstadoReparacionRepository;
use Ventas\Reparaciones\Domain\Repositorios\ReparacionRepository;

final class CambiarEstadoReparacion
{
    public function __construct(
        private readonly ReparacionRepository $reparaciones,
        private readonly EstadoReparacionRepository $estados
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(int $id, int $estadoId): array
    {
        $estado = $this->estados->buscar($estadoId);
        $ok = false;

        if ($estado !== null && $estado['activo']) {
            $ok = $this->reparaciones->cambiarEstado($id, $estado['id']);
        }

        $resultado = [
            'ok' => $ok,
            'id' => $id,
            'estado_id' => $estadoId,
        ];

        return $resultado;
    }
}
