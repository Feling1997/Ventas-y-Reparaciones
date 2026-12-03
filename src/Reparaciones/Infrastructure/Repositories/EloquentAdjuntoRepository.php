<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Repositories;

use Ventas\Reparaciones\Domain\Repositorios\AdjuntoRepository;
use Ventas\Reparaciones\Infrastructure\Models\AdjuntoReparacionModel;

final class EloquentAdjuntoRepository implements AdjuntoRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listar(int $reparacionId): array
    {
        $adjuntos = AdjuntoReparacionModel::query()
            ->where('reparacion_id', $reparacionId)
            ->orderByDesc('id')
            ->get()
            ->map(static fn (AdjuntoReparacionModel $adjunto): array => [
                'id' => $adjunto->id,
                'reparacion_id' => $adjunto->reparacion_id,
                'nombre' => $adjunto->nombre,
                'ruta' => $adjunto->ruta,
                'miniatura' => $adjunto->miniatura,
                'mime' => $adjunto->mime,
                'tamano' => $adjunto->tamano,
            ])
            ->all();

        return $adjuntos;
    }

    /**
     * @param  array<string, mixed>  $campos
     */
    public function crear(array $campos): int
    {
        $adjunto = AdjuntoReparacionModel::query()->create($campos);
        $id = (int) $adjunto->id;

        return $id;
    }

    /**
     * @return array{ruta: string, miniatura: string|null}|null
     */
    public function buscar(int $id): ?array
    {
        $datos = null;
        $adjunto = AdjuntoReparacionModel::query()->where('id', $id)->first();

        if ($adjunto instanceof AdjuntoReparacionModel) {
            $datos = ['ruta' => $adjunto->ruta, 'miniatura' => $adjunto->miniatura];
        }

        return $datos;
    }

    public function eliminar(int $id): bool
    {
        $ok = false;
        $adjunto = AdjuntoReparacionModel::query()->where('id', $id)->first();

        if ($adjunto instanceof AdjuntoReparacionModel) {
            $ok = (bool) $adjunto->delete();
        }

        return $ok;
    }
}
