<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Contactos\Domain\Repositorios\ContactoRepository;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Reparaciones\Domain\Repositorios\ReparacionRepository;

final class ListarReparaciones
{
    public function __construct(
        private readonly ContactoRepository $contactos,
        private readonly ReparacionRepository $reparaciones
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function ejecutar(array $filtros = [], int $pagina = 1, int $limite = 20): array
    {
        $resultado = $this->reparaciones->listar($this->criterios($filtros), max(1, $pagina), max(1, min(25, $limite)));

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
        $clientes = $this->reparaciones->clientesEnOrden($this->criterios($filtros));

        return $clientes;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function resumir(array $filtros = []): array
    {
        $resumen = $this->reparaciones->resumir($this->criterios($filtros));

        return $resumen;
    }

    /**
     * Pasa los filtros de la pantalla a criterios del repositorio.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function criterios(array $filtros): array
    {
        $buscar = trim((string) ($filtros['q'] ?? ''));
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
        $estado = (string) ($filtros['estado'] ?? '');
        $activo = (string) ($filtros['activo'] ?? '');
        $criterios = [
            'q' => $buscar,
            'contacto_ids' => $buscar !== '' ? $this->contactoIds($buscar) : [],
            'estados' => $estado !== '' ? $this->estadosFiltro($estado) : [],
            'activo' => $activo !== '' ? $this->activo($filtros['activo']) : null,
            'fecha_desde' => (string) ($filtros['fecha_desde'] ?? ''),
            'fecha_hasta' => (string) ($filtros['fecha_hasta'] ?? ''),
            'contacto_id' => (int) ($filtros['contacto_id'] ?? 0),
            'orden' => $columnas[$ordenamiento['sort']],
            'direccion' => $ordenamiento['direction'],
        ];

        return $criterios;
    }

    /** @return array<int, string> */
    private function estadosFiltro(string $estado): array
    {
        $estados = $estado === 'TERMINADAS' ? ['ENTREGADO', 'SIN_SOLUCION'] : [$estado];

        return $estados;
    }

    private function activo(mixed $valor): bool
    {
        $activo = in_array((string) $valor, ['1', 'true', 'SI', 'si', 'activo'], true);

        return $activo;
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
