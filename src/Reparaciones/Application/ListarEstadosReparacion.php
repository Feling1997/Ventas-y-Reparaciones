<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\EstadoReparacionRepository;

final class ListarEstadosReparacion
{
    private const ESTADOS = [
        ['nombre' => 'EN_REPARACION', 'orden' => 1, 'finaliza' => false],
        ['nombre' => 'ENTREGADO', 'orden' => 2, 'finaliza' => true],
        ['nombre' => 'SIN_SOLUCION', 'orden' => 3, 'finaliza' => true],
    ];

    public function __construct(private readonly EstadoReparacionRepository $estados) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ejecutar(): array
    {
        $this->estados->asegurar(self::ESTADOS);
        $estados = $this->estados->listarActivos(array_column(self::ESTADOS, 'nombre'));

        return $estados;
    }
}
