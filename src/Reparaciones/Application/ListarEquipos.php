<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Core\Domain\Servicios\Busqueda;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Reparaciones\Infrastructure\Models\EquipoReparacionModel;

final class ListarEquipos
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function ejecutar(int $limite = 20, string $buscar = '', string $sort = 'actualizado', string $direction = 'desc'): array
    {
        $query = EquipoReparacionModel::query();

        if ($buscar !== '') {
            $query->where(function ($consulta) use ($buscar): void {
                $consulta->whereRaw("CONCAT(' ', COALESCE(marca, '')) LIKE ?", [Busqueda::patronSql($buscar)])
                    ->orWhereRaw("CONCAT(' ', COALESCE(modelo, '')) LIKE ?", [Busqueda::patronSql($buscar)]);
            });
        }

        $modelos = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
        $agrupados = [];

        foreach ($modelos as $equipo) {
            $clave = $this->normalizar((string) $equipo->marca).'|'.$this->normalizar((string) $equipo->modelo);

            if ($clave !== '|' && ! isset($agrupados[$clave])) {
                $agrupados[$clave] = $this->serializar($equipo);
            }
        }

        $equipos = array_values($agrupados);
        $ordenamiento = OrdenamientoListado::resolver(
            $sort,
            $direction,
            ['id', 'marca', 'modelo', 'serie', 'contacto', 'actualizado'],
            'actualizado',
            'desc'
        );
        $columnas = [
            'id' => static fn (array $equipo): int => (int) ($equipo['id'] ?? 0),
            'marca' => static fn (array $equipo): string => (string) ($equipo['marca'] ?? ''),
            'modelo' => static fn (array $equipo): string => (string) ($equipo['modelo'] ?? ''),
            'serie' => static fn (array $equipo): string => (string) ($equipo['serie'] ?? ''),
            'contacto' => static fn (array $equipo): int => (int) ($equipo['contacto_id'] ?? 0),
            'actualizado' => static fn (array $equipo): string => (string) ($equipo['actualizado_en'] ?? ''),
        ];
        $equipos = OrdenamientoListado::ordenar($equipos, $columnas, $ordenamiento['sort'], $ordenamiento['direction']);

        if ($limite > 0) {
            $equipos = array_slice($equipos, 0, $limite);
        }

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

    private function normalizar(string $texto): string
    {
        $normalizado = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $texto)));

        return $normalizado;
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
