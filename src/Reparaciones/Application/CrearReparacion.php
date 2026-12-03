<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Contactos\Domain\Entidades\Contacto;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;
use Ventas\Reparaciones\Domain\Repositorios\EquipoRepository;
use Ventas\Reparaciones\Domain\Repositorios\EstadoReparacionRepository;
use Ventas\Reparaciones\Domain\Repositorios\ReparacionRepository;

final class CrearReparacion
{
    public function __construct(
        private readonly ContactoRepository $contactos,
        private readonly ReparacionRepository $reparaciones,
        private readonly EquipoRepository $equipos,
        private readonly EstadoReparacionRepository $estados
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function ejecutar(array $datos): array
    {
        $contactoId = (int) ($datos['contacto_id'] ?? 0);
        $equipoId = isset($datos['equipo_id']) && (int) $datos['equipo_id'] > 0 ? (int) $datos['equipo_id'] : null;
        $estadoId = (int) ($datos['estado_id'] ?? 0);
        $contacto = $this->contactos->buscarPorId($contactoId);
        $equipoExiste = $equipoId !== null && $this->equipos->existe($equipoId);
        $estado = $estadoId > 0 ? $this->estados->buscar($estadoId) : null;
        $estadoPermitido = $estado !== null && $this->estadoPermitido($estado['nombre']);
        $estadoFinalId = $estadoPermitido ? $estado['id'] : $this->estados->obtenerOCrear('EN_REPARACION', 1, false);
        $equipoValido = $equipoId === null || $equipoExiste;
        $estadoValido = $estadoId === 0 || $estadoPermitido;
        $resultado = ['ok' => false, 'mensaje' => 'Contacto, equipo o estado invalido.'];

        if ($contacto instanceof Contacto && $equipoValido && $estadoValido) {
            $reparacion = $this->reparaciones->crear([
                'codigo' => $this->codigo(),
                'contacto_id' => $contactoId,
                'equipo_id' => $equipoId,
                'estado_id' => $estadoFinalId,
                'problema' => trim((string) ($datos['problema'] ?? 'Sin problema registrado')),
                'cliente_nombre' => trim($contacto->nombre().' '.($contacto->apellido() ?? '')),
                'cliente_telefono' => $contacto->telefono(),
                'pin_telefono' => $this->nullable($datos['pin_telefono'] ?? null),
                'diagnostico' => $this->nullable($datos['diagnostico'] ?? null),
                'precio' => (float) ($datos['precio'] ?? 0),
                'entrega_parcial' => (float) ($datos['entrega_parcial'] ?? 0),
                'observaciones' => $this->nullable($datos['observaciones'] ?? null),
                'fecha_ingreso' => $this->nullable($datos['fecha_ingreso'] ?? null) ?? date('Y-m-d H:i:s'),
                'activo' => true,
            ]);
            $resultado = ['ok' => true, 'id' => $reparacion['id'], 'codigo' => $reparacion['codigo']];
        }

        return $resultado;
    }

    private function codigo(): string
    {
        $codigo = 'REP-'.date('Ymd-His').'-'.random_int(1000, 9999);

        return $codigo;
    }

    private function nullable(mixed $valor): ?string
    {
        $normalizado = null;
        $texto = trim((string) ($valor ?? ''));

        if ($texto !== '') {
            $normalizado = $texto;
        }

        return $normalizado;
    }

    private function estadoPermitido(mixed $nombre): bool
    {
        $permitido = in_array((string) $nombre, ['EN_REPARACION', 'SIN_SOLUCION'], true);

        return $permitido;
    }
}
