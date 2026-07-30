<?php

declare(strict_types=1);

namespace App\Support\Jobs;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ventas\Core\Application\OrdenamientoListado;

final class EstadoJobStore
{
    private const DIRECTORIO = 'jobs';

    public function crear(string $tipo): array
    {
        $id = (string) Str::uuid();
        $estado = [
            'id' => $id,
            'tipo' => $tipo,
            'estado' => 'pendiente',
            'porcentaje' => 0,
            'mensaje' => 'Job en cola.',
            'archivo' => null,
        ];

        Storage::disk('local')->put($this->ruta($id), json_encode($estado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $estado;
    }

    public function actualizar(string $id, string $estado, int $porcentaje, string $mensaje, ?string $archivo = null): array
    {
        $actual = $this->obtener($id);
        $actual['estado'] = $estado;
        $actual['porcentaje'] = max(0, min(100, $porcentaje));
        $actual['mensaje'] = $mensaje;
        $actual['archivo'] = $archivo;

        Storage::disk('local')->put($this->ruta($id), json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $actual;
    }

    public function obtener(string $id): array
    {
        $ruta = $this->ruta($id);
        $estado = [
            'id' => $id,
            'tipo' => 'desconocido',
            'estado' => 'error',
            'porcentaje' => 0,
            'mensaje' => 'Job no encontrado.',
            'archivo' => null,
        ];

        if (Storage::disk('local')->exists($ruta)) {
            $contenido = Storage::disk('local')->get($ruta);
            $decodificado = json_decode((string) $contenido, true);

            if (is_array($decodificado)) {
                $estado = $decodificado;
            }
        }

        return $estado;
    }

    /** @return array<int, array<string, mixed>> */
    public function listar(string $sort = 'fecha', string $direction = 'desc'): array
    {
        $ordenamiento = OrdenamientoListado::resolver(
            $sort,
            $direction,
            ['id', 'fecha', 'usuario', 'tipo', 'formato', 'estado', 'progreso', 'mensaje', 'archivo'],
            'fecha',
            'desc'
        );
        $jobs = [];

        foreach (Storage::disk('local')->files(self::DIRECTORIO) as $archivo) {
            $id = pathinfo($archivo, PATHINFO_FILENAME);
            $job = $this->obtener($id);
            $job['fecha'] = date('Y-m-d H:i:s', Storage::disk('local')->lastModified($archivo));
            $job['usuario'] = 'Actual';
            $job['formato'] = $job['archivo'] !== null ? strtoupper((string) pathinfo((string) $job['archivo'], PATHINFO_EXTENSION)) : 'Job';
            $jobs[] = $job;
        }

        $columnas = [
            'id' => static fn (array $job): string => (string) ($job['id'] ?? ''),
            'fecha' => static fn (array $job): string => (string) ($job['fecha'] ?? ''),
            'usuario' => static fn (array $job): string => (string) ($job['usuario'] ?? ''),
            'tipo' => static fn (array $job): string => (string) ($job['tipo'] ?? ''),
            'formato' => static fn (array $job): string => (string) ($job['formato'] ?? ''),
            'estado' => static fn (array $job): string => (string) ($job['estado'] ?? ''),
            'progreso' => static fn (array $job): int => (int) ($job['porcentaje'] ?? 0),
            'mensaje' => static fn (array $job): string => (string) ($job['mensaje'] ?? ''),
            'archivo' => static fn (array $job): string => (string) ($job['archivo'] ?? ''),
        ];
        $jobs = OrdenamientoListado::ordenar($jobs, $columnas, $ordenamiento['sort'], $ordenamiento['direction']);

        return $jobs;
    }

    private function ruta(string $id): string
    {
        return self::DIRECTORIO.'/'.$id.'.json';
    }
}
