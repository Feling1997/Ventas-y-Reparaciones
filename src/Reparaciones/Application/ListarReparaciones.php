<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Core\Domain\Servicios\Busqueda;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;
use Ventas\Reparaciones\Infrastructure\Models\ReparacionModel;

final class ListarReparaciones
{
    public function __construct(private readonly ContactoRepository $contactos) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function ejecutar(array $filtros = [], int $pagina = 1, int $limite = 20): array
    {
        $query = ReparacionModel::query()
            ->with(['contacto', 'equipo', 'estadoRelacion', 'ticket'])
            ->withCount('adjuntos');
        $query = $this->aplicarOrden($this->aplicarFiltros($query, $filtros), $filtros);

        $paginador = $query->paginate(max(1, min(25, $limite)), ['*'], 'page', max(1, $pagina));
        $reparaciones = $this->serializarPaginador($paginador);
        $resultado = [
            'data' => $reparaciones,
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
     * Cliente de cada fila filtrada, en el orden del listado, sin paginar (UI-041: ubicar una fila por letra).
     *
     * @param  array<string, mixed>  $filtros
     * @return array<int, string>
     */
    public function clientesEnOrden(array $filtros = []): array
    {
        $query = $this->aplicarOrden($this->aplicarFiltros(ReparacionModel::query()->with('contacto'), $filtros), $filtros);
        $modelo = $query->getModel();
        $clientes = $query->get([$modelo->qualifyColumn('id'), $modelo->qualifyColumn('contacto_id')])
            ->map(static fn (ReparacionModel $reparacion): string => trim((string) ($reparacion->contacto?->nombre.' '.$reparacion->contacto?->apellido)))
            ->all();

        return $clientes;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function resumir(array $filtros = []): array
    {
        $query = $this->aplicarFiltros(ReparacionModel::query(), $filtros);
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
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarFiltros(Builder $query, array $filtros): Builder
    {
        $buscar = trim((string) ($filtros['q'] ?? ''));

        if ($buscar !== '') {
            $contactoIds = $this->contactoIds($buscar);
            $query->where(function ($consulta) use ($buscar, $contactoIds): void {
                $consulta->where('codigo', 'like', trim($buscar).'%')
                    ->orWhereRaw("CONCAT(' ', COALESCE(problema, '')) LIKE ?", [Busqueda::patronSql($buscar)])
                    ->orWhereRaw("CONCAT(' ', COALESCE(diagnostico, '')) LIKE ?", [Busqueda::patronSql($buscar)]);

                if ($contactoIds !== []) {
                    $consulta->orWhereIn('contacto_id', $contactoIds);
                }
            });
        }

        if ((string) ($filtros['estado'] ?? '') !== '') {
            $estados = $this->estadosFiltro((string) $filtros['estado']);
            $query->whereHas('estadoRelacion', static function ($consulta) use ($estados): void {
                $consulta->whereIn('nombre', $estados);
            });
        }

        if ((string) ($filtros['activo'] ?? '') !== '') {
            $query->where('activo', $this->activo($filtros['activo']));
        }

        if ((string) ($filtros['fecha_desde'] ?? '') !== '') {
            $query->whereDate('fecha_ingreso', '>=', (string) $filtros['fecha_desde']);
        }

        if ((string) ($filtros['fecha_hasta'] ?? '') !== '') {
            $query->whereDate('fecha_ingreso', '<=', (string) $filtros['fecha_hasta']);
        }

        if ((int) ($filtros['contacto_id'] ?? 0) > 0) {
            $query->where('contacto_id', (int) $filtros['contacto_id']);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarOrden(Builder $query, array $filtros): Builder
    {
        $ordenamiento = OrdenamientoListado::resolver(
            (string) ($filtros['sort'] ?? 'ingreso'),
            (string) ($filtros['direction'] ?? 'desc'),
            ['cliente', 'equipo', 'estado', 'ingreso', 'precio'],
            'ingreso',
            'desc'
        );
        $columnas = [
            'cliente' => 'cliente_nombre',
            'equipo' => 'equipo_id',
            'estado' => 'estado_id',
            'ingreso' => 'fecha_ingreso',
            'precio' => 'precio',
        ];
        $query->orderBy($columnas[$ordenamiento['sort']], $ordenamiento['direction'])
            ->orderBy('id', $ordenamiento['direction']);

        return $query;
    }

    /** @return array<int, string> */
    private function estadosFiltro(string $estado): array
    {
        $estados = $estado === 'TERMINADAS' ? ['ENTREGADO', 'SIN_SOLUCION'] : [$estado];

        return $estados;
    }

    private function contarEstado(Builder $query, string $estado): int
    {
        $cantidad = (clone $query)->whereHas('estadoRelacion', static function ($consulta) use ($estado): void {
            $consulta->where('nombre', $estado);
        })->count();

        return $cantidad;
    }

    private function activo(mixed $valor): bool
    {
        $activo = in_array((string) $valor, ['1', 'true', 'SI', 'si', 'activo'], true);

        return $activo;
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

    /**
     * @return array<int, int>
     */
    private function contactoIds(string $buscar): array
    {
        $ids = [];

        foreach ($this->contactos->autocompletar($buscar) as $contacto) {
            if ($contacto->id() !== null) {
                $ids[] = $contacto->id();
            }
        }

        return $ids;
    }
}
