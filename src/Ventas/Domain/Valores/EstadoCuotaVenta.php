<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Valores;

enum EstadoCuotaVenta: string
{
    case PENDIENTE = 'PENDIENTE';
    case PAGADA = 'PAGADA';
    case PARCIAL = 'PARCIAL';
    case VENCIDA = 'VENCIDA';
}
