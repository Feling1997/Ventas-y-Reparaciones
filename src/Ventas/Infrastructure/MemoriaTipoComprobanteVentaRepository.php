<?php

declare(strict_types=1);

namespace Ventas\Ventas\Infrastructure;

use Ventas\Ventas\Domain\Repositorios\TipoComprobanteVentaRepository;

final class MemoriaTipoComprobanteVentaRepository implements TipoComprobanteVentaRepository
{
    public function listar(): array
    {
        $tiposComprobante = [
            97 => ['letra' => 'T', 'texto' => 'Ticket', 'operacion' => 'ticket', 'fiscal' => false, 'requisito' => 'Comprobante interno de venta'],
            99 => ['letra' => 'P', 'texto' => 'Presupuesto', 'operacion' => 'presupuesto', 'fiscal' => false, 'requisito' => 'No descuenta stock'],
        ];

        return $tiposComprobante;
    }
}
