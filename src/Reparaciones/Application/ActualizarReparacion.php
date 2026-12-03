<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\EstadoReparacionRepository;
use Ventas\Reparaciones\Domain\Repositorios\ReparacionRepository;

final class ActualizarReparacion
{
    public function __construct(
        private readonly ReparacionRepository $reparaciones,
        private readonly EstadoReparacionRepository $estados
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function ejecutar(int $id, array $datos): array
    {
        $tieneFechaEntrega = $this->reparaciones->tieneFechaEntrega($id);
        $actualizado = false;

        if ($tieneFechaEntrega !== null) {
            $datosPermitidos = $this->datosPermitidos($datos);

            if ($this->estadoValido($datosPermitidos, $tieneFechaEntrega)) {
                $actualizado = $this->reparaciones->actualizar($id, $datosPermitidos);
            }
        }

        $resultado = [
            'ok' => $actualizado,
            'id' => $id,
        ];

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosPermitidos(array $datos): array
    {
        $permitidos = [];
        $campos = [
            'contacto_id',
            'equipo_id',
            'estado_id',
            'problema',
            'diagnostico',
            'pin_telefono',
            'garantia',
            'precio',
            'entrega_parcial',
            'observaciones',
            'fecha_ingreso',
            'fecha_entrega',
            'activo',
        ];

        foreach ($campos as $campo) {
            if (array_key_exists($campo, $datos)) {
                $permitidos[$campo] = $datos[$campo] === '' ? null : $datos[$campo];
            }
        }

        return $permitidos;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function estadoValido(array $datos, bool $tieneFechaEntrega): bool
    {
        $valido = true;

        if (array_key_exists('estado_id', $datos)) {
            $estado = $this->estados->buscar((int) $datos['estado_id']);
            $entregaValida = $estado !== null
                && ($estado['nombre'] !== 'ENTREGADO' || ! empty($datos['fecha_entrega']) || $tieneFechaEntrega);
            $valido = $estado !== null
                && in_array($estado['nombre'], ['EN_REPARACION', 'ENTREGADO', 'SIN_SOLUCION'], true)
                && $entregaValida;
        }

        return $valido;
    }
}
