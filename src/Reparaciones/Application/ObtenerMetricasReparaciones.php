<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\AuditoriaReparacionRepository;

final class ObtenerMetricasReparaciones
{
    public function __construct(private readonly AuditoriaReparacionRepository $auditoria) {}

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(): array
    {
        $eventos = $this->auditoria->eventos();
        $tiemposPorAccion = [];
        $exitosas = 0;

        foreach ($eventos as $evento) {
            $tiemposPorAccion[$evento['accion']][] = $evento['tiempo_ms'];

            if ($evento['resultado'] === 'ok') {
                $exitosas++;
            }
        }

        $metricas = [];

        foreach ($tiemposPorAccion as $accion => $tiempos) {
            $metricas[] = $this->serializar((string) $accion, $tiempos);
        }

        $resultado = [
            'total_operaciones' => count($eventos),
            'operaciones_exitosas' => $exitosas,
            'operaciones_fallidas' => count($eventos) - $exitosas,
            'errores' => count($eventos) - $exitosas,
            'ultimas_24_horas' => $this->auditoria->contarUltimas24Horas(),
            'metricas' => $metricas,
        ];

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(string $accion, array $tiempos): array
    {
        $total = count($tiempos);
        $promedio = $total > 0 ? array_sum($tiempos) / $total : 0;
        $datos = [
            'accion' => $accion,
            'total' => $total,
            'promedio_ms' => round($promedio, 2),
            'p95_ms' => $this->percentil($tiempos, 95),
            'min_ms' => $total > 0 ? min($tiempos) : 0,
            'max_ms' => $total > 0 ? max($tiempos) : 0,
            'clasificacion' => $this->clasificar($promedio),
        ];

        return $datos;
    }

    private function clasificar(float $promedio): string
    {
        $clasificacion = 'LENTO';

        if ($promedio < 250) {
            $clasificacion = 'EXCELENTE';
        } elseif ($promedio < 600) {
            $clasificacion = 'BUENO';
        } elseif ($promedio < 1200) {
            $clasificacion = 'ACEPTABLE';
        }

        return $clasificacion;
    }

    /**
     * @param array<int, int> $tiempos
     */
    private function percentil(array $tiempos, int $percentil): int
    {
        $valor = 0;
        $total = count($tiempos);

        if ($total > 0) {
            sort($tiempos);
            $indice = (int) ceil(($percentil / 100) * $total) - 1;
            $valor = $tiempos[max(0, min($total - 1, $indice))];
        }

        return $valor;
    }
}
