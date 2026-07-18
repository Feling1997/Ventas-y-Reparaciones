<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Infrastructure\Models\EquipoReparacionModel;

final class ListarEquipos
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function ejecutar(int $limite = 20, string $buscar = ''): array
    {
        $query = EquipoReparacionModel::query();

        if ($buscar !== '') {
            $query->where(function ($consulta) use ($buscar): void {
                $consulta->where('marca', 'like', '%' . $buscar . '%')
                    ->orWhere('modelo', 'like', '%' . $buscar . '%');
            });
        }

        $modelos = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
        $agrupados = [];

        foreach ($modelos as $equipo) {
            $clave = $this->normalizar((string) $equipo->marca) . '|' . $this->normalizar((string) $equipo->modelo);

            if ($clave !== '|' && !isset($agrupados[$clave])) {
                $agrupados[$clave] = $this->serializar($equipo);
            }
        }

        $equipos = array_values($agrupados);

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
            'observaciones' => $equipo->observaciones,
            'actualizado_en' => $equipo->updated_at?->format('Y-m-d H:i:s'),
        ];

        return $resultado;
    }
}
