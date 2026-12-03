<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Reparaciones\Domain\Repositorios\EquipoRepository;

final class ListarEquipos
{
    public function __construct(private readonly EquipoRepository $equipos) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ejecutar(int $limite = 20, string $buscar = '', string $sort = 'actualizado', string $direction = 'desc'): array
    {
        $modelos = $this->equipos->listarRecientes($buscar);
        $agrupados = [];

        foreach ($modelos as $equipo) {
            $clave = $this->normalizar((string) $equipo['marca']).'|'.$this->normalizar((string) $equipo['modelo']);

            if ($clave !== '|' && ! isset($agrupados[$clave])) {
                $agrupados[$clave] = $equipo;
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
        $equipo = $this->equipos->buscarCoincidente($contactoId, $marca, $modelo);

        return $equipo;
    }

    private function normalizar(string $texto): string
    {
        $normalizado = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $texto)));

        return $normalizado;
    }
}
