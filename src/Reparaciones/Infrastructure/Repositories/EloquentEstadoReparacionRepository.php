<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Repositories;

use Illuminate\Support\Facades\Cache;
use Ventas\Reparaciones\Domain\Repositorios\EstadoReparacionRepository;
use Ventas\Reparaciones\Infrastructure\Models\EstadoReparacionModel;

final class EloquentEstadoReparacionRepository implements EstadoReparacionRepository
{
    /**
     * @return array{id: int, nombre: string, activo: bool}|null
     */
    public function buscar(int $id): ?array
    {
        $estado = null;
        $modelo = EstadoReparacionModel::query()->where('id', $id)->first();

        if ($modelo instanceof EstadoReparacionModel) {
            $estado = ['id' => (int) $modelo->id, 'nombre' => (string) $modelo->nombre, 'activo' => (bool) $modelo->activo];
        }

        return $estado;
    }

    public function obtenerOCrear(string $nombre, int $orden, bool $finaliza): int
    {
        $modelo = EstadoReparacionModel::query()->firstOrCreate(
            ['nombre' => $nombre],
            ['orden' => $orden, 'finaliza' => $finaliza, 'activo' => true]
        );
        $id = (int) $modelo->id;

        return $id;
    }

    /**
     * @param  array<int, array{nombre: string, orden: int, finaliza: bool}>  $estados
     */
    public function asegurar(array $estados): void
    {
        $creado = false;

        foreach ($estados as $estado) {
            $modelo = EstadoReparacionModel::query()->updateOrCreate(
                ['nombre' => $estado['nombre']],
                ['orden' => $estado['orden'], 'finaliza' => $estado['finaliza'], 'activo' => true]
            );

            if ($modelo->wasRecentlyCreated || $modelo->wasChanged()) {
                $creado = true;
            }
        }

        if ($creado) {
            Cache::forget('reparaciones.estados');
            Cache::forget('reparaciones.estados.operativos');
        }
    }

    /**
     * @param  array<int, string>  $nombres
     * @return array<int, array<string, mixed>>
     */
    public function listarActivos(array $nombres): array
    {
        $estados = Cache::remember('reparaciones.estados.operativos', 300, static fn (): array => EstadoReparacionModel::query()
            ->where('activo', true)
            ->whereIn('nombre', $nombres)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get()
            ->map(static fn (EstadoReparacionModel $estado): array => [
                'id' => $estado->id,
                'nombre' => $estado->nombre,
                'orden' => $estado->orden,
                'finaliza' => $estado->finaliza,
                'activo' => $estado->activo,
            ])
            ->all());

        return $estados;
    }
}
