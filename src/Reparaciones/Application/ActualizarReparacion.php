<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Illuminate\Support\Facades\Cache;
use Ventas\Reparaciones\Infrastructure\Models\EstadoReparacionModel;
use Ventas\Reparaciones\Infrastructure\Models\ReparacionModel;

final class ActualizarReparacion
{
    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function ejecutar(int $id, array $datos): array
    {
        $modelo = ReparacionModel::query()->where('id', $id)->first();
        $actualizado = false;

        if ($modelo instanceof ReparacionModel) {
            $datosPermitidos = $this->datosPermitidos($datos);

            if ($this->estadoValido($datosPermitidos, $modelo)) {
                $modelo->fill($datosPermitidos);
                $actualizado = (bool) $modelo->save();
                Cache::forget('reparaciones.resumen');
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
    private function estadoValido(array $datos, ReparacionModel $modelo): bool
    {
        $valido = true;

        if (array_key_exists('estado_id', $datos)) {
            $estado = EstadoReparacionModel::query()->where('id', (int) $datos['estado_id'])->first();
            $entregaValida = $estado instanceof EstadoReparacionModel
                && ($estado->nombre !== 'ENTREGADO' || ! empty($datos['fecha_entrega']) || $modelo->fecha_entrega !== null);
            $valido = $estado instanceof EstadoReparacionModel
                && in_array($estado->nombre, ['EN_REPARACION', 'ENTREGADO', 'SIN_SOLUCION'], true)
                && $entregaValida;
        }

        return $valido;
    }
}
