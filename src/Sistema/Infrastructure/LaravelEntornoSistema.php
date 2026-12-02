<?php

declare(strict_types=1);

namespace Ventas\Sistema\Infrastructure;

use Illuminate\Support\Facades\DB;
use Ventas\Reparaciones\Infrastructure\Models\AuditoriaReparacionModel;
use Ventas\Sistema\Domain\Repositorios\EntornoSistema;

final class LaravelEntornoSistema implements EntornoSistema
{
    public function datosSistema(): array
    {
        return [
            'nombre' => (string) config('sistema.nombre'),
            'version' => (string) config('sistema.version'),
            'modo' => (string) config('reparaciones.modo', config('sistema.modo', 'laravel')),
        ];
    }

    public function migracionesEjecutadas(string $conexion): array
    {
        return array_map('strval', DB::connection($conexion)->table('migrations')->pluck('migration')->all());
    }

    public function incidentesCriticos(): array
    {
        return AuditoriaReparacionModel::query()->where('severidad', 'critico')->latest()->limit(50)->get(['created_at', 'accion', 'mensaje', 'severidad'])->map(static fn ($evento): array => [
            'fecha' => (string) $evento->created_at, 'accion' => $evento->accion, 'mensaje' => $evento->mensaje, 'severidad' => $evento->severidad,
        ])->all();
    }
}
