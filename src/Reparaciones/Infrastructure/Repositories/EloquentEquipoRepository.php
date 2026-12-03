<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Repositories;

use Ventas\Core\Domain\Servicios\Busqueda;
use Ventas\Reparaciones\Domain\Repositorios\EquipoRepository;
use Ventas\Reparaciones\Infrastructure\Models\EquipoReparacionModel;

final class EloquentEquipoRepository implements EquipoRepository
{
    /**
     * @return array<string, mixed>|null
     */
    public function buscar(int $id): ?array
    {
        $equipo = null;
        $modelo = EquipoReparacionModel::query()->where('id', $id)->first();

        if ($modelo instanceof EquipoReparacionModel) {
            $equipo = [
                'id' => $modelo->id,
                'contacto_id' => $modelo->contacto_id,
                'tipo' => $modelo->tipo,
                'marca' => $modelo->marca,
                'modelo' => $modelo->modelo,
                'serie' => $modelo->serie,
                'observaciones' => $modelo->observaciones,
            ];
        }

        return $equipo;
    }

    public function existe(int $id): bool
    {
        $existe = EquipoReparacionModel::query()->where('id', $id)->first() instanceof EquipoReparacionModel;

        return $existe;
    }

    /**
     * @param  array<string, mixed>  $campos
     */
    public function crear(array $campos): int
    {
        $equipo = EquipoReparacionModel::query()->create($campos);
        $id = (int) $equipo->id;

        return $id;
    }

    /**
     * @param  array<string, mixed>  $campos
     */
    public function actualizar(int $id, array $campos): bool
    {
        $ok = false;
        $equipo = EquipoReparacionModel::query()->where('id', $id)->first();

        if ($equipo instanceof EquipoReparacionModel) {
            $equipo->fill($campos);
            $ok = (bool) $equipo->save();
        }

        return $ok;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarRecientes(string $buscar): array
    {
        $query = EquipoReparacionModel::query();

        if ($buscar !== '') {
            $query->where(function ($consulta) use ($buscar): void {
                $consulta->whereRaw("CONCAT(' ', COALESCE(marca, '')) LIKE ?", [Busqueda::patronSql($buscar)])
                    ->orWhereRaw("CONCAT(' ', COALESCE(modelo, '')) LIKE ?", [Busqueda::patronSql($buscar)]);
            });
        }

        $equipos = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (EquipoReparacionModel $equipo): array => $this->serializar($equipo))
            ->all();

        return $equipos;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarCoincidente(int $contactoId, string $marca, string $modelo): ?array
    {
        $equipo = null;
        $registro = EquipoReparacionModel::query()
            ->where('contacto_id', $contactoId)
            ->whereRaw('LOWER(TRIM(COALESCE(marca, ?))) = ?', ['', mb_strtolower(trim($marca))])
            ->whereRaw('LOWER(TRIM(COALESCE(modelo, ?))) = ?', ['', mb_strtolower(trim($modelo))])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if ($registro instanceof EquipoReparacionModel) {
            $equipo = $this->serializar($registro);
        }

        return $equipo;
    }

    /** @return array<string, mixed> */
    private function serializar(EquipoReparacionModel $equipo): array
    {
        $resultado = [
            'id' => $equipo->id,
            'contacto_id' => $equipo->contacto_id,
            'tipo' => $equipo->tipo,
            'marca' => $equipo->marca,
            'modelo' => $equipo->modelo,
            'serie' => $equipo->serie,
            'observaciones' => $equipo->observaciones,
            'actualizado_en' => $equipo->updated_at?->format('Y-m-d H:i:s'),
        ];

        return $resultado;
    }
}
