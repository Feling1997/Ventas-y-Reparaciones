<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Repositories;

use Carbon\CarbonImmutable;
use Ventas\Reparaciones\Domain\Repositorios\AuditoriaReparacionRepository;
use Ventas\Reparaciones\Infrastructure\Models\AuditoriaReparacionModel;

final class EloquentAuditoriaReparacionRepository implements AuditoriaReparacionRepository
{
    /**
     * @param  array<string, mixed>  $campos
     */
    public function registrar(array $campos): int
    {
        $auditoria = AuditoriaReparacionModel::query()->create($campos);
        $id = (int) $auditoria->id;

        return $id;
    }

    /**
     * @return array<int, array{accion: string, tiempo_ms: int, resultado: string}>
     */
    public function eventos(): array
    {
        $eventos = AuditoriaReparacionModel::query()
            ->orderBy('accion')
            ->get(['accion', 'tiempo_ms', 'resultado'])
            ->map(static fn (AuditoriaReparacionModel $evento): array => [
                'accion' => (string) $evento->accion,
                'tiempo_ms' => (int) $evento->tiempo_ms,
                'resultado' => (string) $evento->resultado,
            ])
            ->all();

        return $eventos;
    }

    public function contarUltimas24Horas(): int
    {
        $cantidad = AuditoriaReparacionModel::query()->where('created_at', '>=', CarbonImmutable::now()->subDay())->count();

        return $cantidad;
    }

    public function contarPorSeveridad(string $severidad, bool $soloFallidas): int
    {
        $query = AuditoriaReparacionModel::query()->where('severidad', $severidad);

        if ($soloFallidas) {
            $query->where('resultado', '!=', 'ok');
        }

        $cantidad = $query->count();

        return $cantidad;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fallidasRecientes(int $limite): array
    {
        $fallidas = AuditoriaReparacionModel::query()
            ->where('resultado', '!=', 'ok')
            ->latest()
            ->limit($limite)
            ->get()
            ->map(static fn (AuditoriaReparacionModel $fila): array => [
                'fecha' => $fila->created_at,
                'accion' => $fila->accion,
                'reparacion_id' => $fila->reparacion_id,
                'resultado' => $fila->resultado,
                'severidad' => $fila->severidad,
                'mensaje' => $fila->mensaje,
            ])
            ->all();

        return $fallidas;
    }
}
