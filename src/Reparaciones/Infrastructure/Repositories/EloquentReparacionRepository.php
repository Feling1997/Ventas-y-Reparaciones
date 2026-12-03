<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Ventas\Core\Domain\Servicios\Busqueda;
use Ventas\Reparaciones\Domain\Repositorios\ReparacionRepository;
use Ventas\Reparaciones\Infrastructure\Models\ReparacionModel;

final class EloquentReparacionRepository implements ReparacionRepository
{
    /**
     * @return array<string, mixed>|null
     */
    public function buscar(int $id): ?array
    {
        $reparacion = null;
        $modelo = ReparacionModel::query()->with(['contacto', 'equipo', 'estadoRelacion'])->where('id', $id)->first();

        if ($modelo instanceof ReparacionModel) {
            $reparacion = $this->serializar($modelo);
        }

        return $reparacion;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function datosTicket(int $id): ?array
    {
        $datos = null;
        $reparacion = ReparacionModel::query()
            ->with(['contacto', 'equipo', 'estadoRelacion'])
            ->where('id', $id)
            ->first();

        if ($reparacion instanceof ReparacionModel) {
            $datos = [
                'codigo' => $reparacion->codigo,
                'fecha_ingreso' => $reparacion->fecha_ingreso,
                'fecha_entrega' => $reparacion->fecha_entrega,
                'contacto_nombre' => $reparacion->contacto?->nombre,
                'contacto_apellido' => $reparacion->contacto?->apellido,
                'contacto_telefono' => $reparacion->contacto?->telefono,
                'equipo_marca' => $reparacion->equipo?->marca,
                'equipo_modelo' => $reparacion->equipo?->modelo,
                'equipo_observaciones' => $reparacion->equipo?->observaciones,
                'estado' => $reparacion->estadoRelacion?->nombre,
                'pin_telefono' => $reparacion->pin_telefono,
                'problema' => $reparacion->problema,
                'diagnostico' => $reparacion->diagnostico,
                'precio' => $reparacion->precio,
                'entrega_parcial' => $reparacion->entrega_parcial,
                'garantia' => $reparacion->garantia,
            ];
        }

        return $datos;
    }

    public function tieneFechaEntrega(int $id): ?bool
    {
        $tiene = null;
        $modelo = ReparacionModel::query()->where('id', $id)->first();

        if ($modelo instanceof ReparacionModel) {
            $tiene = $modelo->fecha_entrega !== null;
        }

        return $tiene;
    }

    /**
     * @param  array<string, mixed>  $campos
     * @return array{id: int, codigo: string}
     */
    public function crear(array $campos): array
    {
        $reparacion = ReparacionModel::query()->create($campos);
        Cache::forget('reparaciones.resumen');
        $resultado = ['id' => $reparacion->id, 'codigo' => $reparacion->codigo];

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $campos
     */
    public function actualizar(int $id, array $campos): bool
    {
        $actualizado = false;
        $modelo = ReparacionModel::query()->where('id', $id)->first();

        if ($modelo instanceof ReparacionModel) {
            $modelo->fill($campos);
            $actualizado = (bool) $modelo->save();
            Cache::forget('reparaciones.resumen');
        }

        return $actualizado;
    }

    public function cambiarEstado(int $id, int $estadoId): bool
    {
        $ok = false;
        $reparacion = ReparacionModel::query()->where('id', $id)->first();

        if ($reparacion instanceof ReparacionModel) {
            $reparacion->estado_id = $estadoId;
            $ok = (bool) $reparacion->save();
        }

        return $ok;
    }

    /**
     * @param  array<string, mixed>  $criterios
     * @return array{data: array<int, array<string, mixed>>, pagination: array<string, int>}
     */
    public function listar(array $criterios, int $pagina, int $porPagina): array
    {
        $query = ReparacionModel::query()
            ->with(['contacto', 'equipo', 'estadoRelacion', 'ticket'])
            ->withCount('adjuntos');
        $query = $this->aplicarOrden($this->aplicarFiltros($query, $criterios), $criterios);
        $paginador = $query->paginate($porPagina, ['*'], 'page', $pagina);
        $resultado = [
            'data' => $this->serializarPaginador($paginador),
            'pagination' => [
                'current_page' => $paginador->currentPage(),
                'last_page' => $paginador->lastPage(),
                'per_page' => $paginador->perPage(),
                'total' => $paginador->total(),
            ],
        ];

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $criterios
     * @return array<int, string>
     */
    public function clientesEnOrden(array $criterios): array
    {
        $query = $this->aplicarOrden($this->aplicarFiltros(ReparacionModel::query()->with('contacto'), $criterios), $criterios);
        $modelo = $query->getModel();
        $clientes = $query->get([$modelo->qualifyColumn('id'), $modelo->qualifyColumn('contacto_id')])
            ->map(static fn (ReparacionModel $reparacion): string => trim((string) ($reparacion->contacto?->nombre.' '.$reparacion->contacto?->apellido)))
            ->all();

        return $clientes;
    }

    /**
     * @param  array<string, mixed>  $criterios
     * @return array<string, mixed>
     */
    public function resumir(array $criterios): array
    {
        $query = $this->aplicarFiltros(ReparacionModel::query(), $criterios);
        $resultado = [
            'total' => (clone $query)->count(),
            'activas' => (clone $query)->where('activo', true)->count(),
            'inactivas' => (clone $query)->where('activo', false)->count(),
            'en_reparacion' => $this->contarEstado($query, 'EN_REPARACION'),
            'entregadas' => $this->contarEstado($query, 'ENTREGADO'),
            'sin_solucion' => $this->contarEstado($query, 'SIN_SOLUCION'),
            'total_presupuestado' => (float) (clone $query)->sum('precio'),
        ];

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $criterios
     */
    private function aplicarFiltros(Builder $query, array $criterios): Builder
    {
        $buscar = (string) ($criterios['q'] ?? '');

        if ($buscar !== '') {
            $contactoIds = $criterios['contacto_ids'] ?? [];
            $query->where(function ($consulta) use ($buscar, $contactoIds): void {
                $consulta->where('codigo', 'like', trim($buscar).'%')
                    ->orWhereRaw("CONCAT(' ', COALESCE(problema, '')) LIKE ?", [Busqueda::patronSql($buscar)])
                    ->orWhereRaw("CONCAT(' ', COALESCE(diagnostico, '')) LIKE ?", [Busqueda::patronSql($buscar)]);

                if ($contactoIds !== []) {
                    $consulta->orWhereIn('contacto_id', $contactoIds);
                }
            });
        }

        $estados = $criterios['estados'] ?? [];

        if ($estados !== []) {
            $query->whereHas('estadoRelacion', static function ($consulta) use ($estados): void {
                $consulta->whereIn('nombre', $estados);
            });
        }

        if (($criterios['activo'] ?? null) !== null) {
            $query->where('activo', (bool) $criterios['activo']);
        }

        if ((string) ($criterios['fecha_desde'] ?? '') !== '') {
            $query->whereDate('fecha_ingreso', '>=', (string) $criterios['fecha_desde']);
        }

        if ((string) ($criterios['fecha_hasta'] ?? '') !== '') {
            $query->whereDate('fecha_ingreso', '<=', (string) $criterios['fecha_hasta']);
        }

        if ((int) ($criterios['contacto_id'] ?? 0) > 0) {
            $query->where('contacto_id', (int) $criterios['contacto_id']);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $criterios
     */
    private function aplicarOrden(Builder $query, array $criterios): Builder
    {
        $direccion = (string) ($criterios['direccion'] ?? 'desc');
        $query->orderBy((string) ($criterios['orden'] ?? 'fecha_ingreso'), $direccion)
            ->orderBy('id', $direccion);

        return $query;
    }

    private function contarEstado(Builder $query, string $estado): int
    {
        $cantidad = (clone $query)->whereHas('estadoRelacion', static function ($consulta) use ($estado): void {
            $consulta->where('nombre', $estado);
        })->count();

        return $cantidad;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(ReparacionModel $reparacion): array
    {
        $datos = [
            'id' => $reparacion->id,
            'codigo' => $reparacion->codigo,
            'contacto_id' => $reparacion->contacto_id,
            'contacto' => $reparacion->contacto !== null ? [
                'id' => $reparacion->contacto->id,
                'nombre' => $reparacion->contacto->nombre,
                'apellido' => $reparacion->contacto->apellido,
                'telefono' => $reparacion->contacto->telefono,
            ] : null,
            'equipo_id' => $reparacion->equipo_id,
            'equipo' => $reparacion->equipo?->toArray(),
            'estado_id' => $reparacion->estado_id,
            'estado' => $reparacion->estadoRelacion?->toArray(),
            'problema' => $reparacion->problema,
            'diagnostico' => $reparacion->diagnostico,
            'pin_telefono' => $reparacion->pin_telefono,
            'garantia' => $reparacion->garantia,
            'precio' => $reparacion->precio,
            'entrega_parcial' => $reparacion->entrega_parcial,
            'observaciones' => $reparacion->observaciones,
            'fecha_ingreso' => $reparacion->fecha_ingreso,
            'fecha_entrega' => $reparacion->fecha_entrega,
            'activo' => $reparacion->activo,
        ];

        return $datos;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializarPaginador(LengthAwarePaginator $paginador): array
    {
        $reparaciones = $paginador->getCollection()
            ->map(static fn (ReparacionModel $reparacion): array => [
                'id' => $reparacion->id,
                'codigo' => $reparacion->codigo,
                'contacto_id' => $reparacion->contacto_id,
                'cliente' => trim((string) ($reparacion->contacto?->nombre.' '.$reparacion->contacto?->apellido)),
                'telefono' => $reparacion->contacto?->telefono,
                'equipo_id' => $reparacion->equipo_id,
                'equipo' => trim((string) ($reparacion->equipo?->marca.' '.$reparacion->equipo?->modelo.' '.$reparacion->equipo?->serie)),
                'equipo_marca' => $reparacion->equipo?->marca,
                'equipo_modelo' => $reparacion->equipo?->modelo,
                'equipo_accesorios' => $reparacion->equipo?->observaciones,
                'estado_id' => $reparacion->estado_id,
                'estado' => $reparacion->estadoRelacion?->nombre,
                'problema' => $reparacion->problema,
                'diagnostico' => $reparacion->diagnostico,
                'garantia' => $reparacion->garantia,
                'precio' => $reparacion->precio,
                'entrega_parcial' => $reparacion->entrega_parcial,
                'observaciones' => $reparacion->observaciones,
                'fecha_ingreso' => $reparacion->fecha_ingreso?->format('d/m/Y'),
                'fecha_entrega' => $reparacion->fecha_entrega?->format('d/m/Y'),
                'activo' => $reparacion->activo,
                'ticket_id' => $reparacion->ticket?->id,
                'adjuntos_count' => $reparacion->adjuntos_count,
            ])
            ->all();

        return $reparaciones;
    }
}
