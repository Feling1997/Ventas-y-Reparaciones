<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\AdjuntoRepository;

final class ListarAdjuntos
{
    public function __construct(private readonly AdjuntoRepository $adjuntos) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ejecutar(int $reparacionId): array
    {
        $adjuntos = $this->adjuntos->listar($reparacionId);

        return $adjuntos;
    }
}
