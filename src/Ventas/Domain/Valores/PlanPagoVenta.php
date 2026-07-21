<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Valores;

enum PlanPagoVenta: string
{
    case CONTADO = 'CONTADO';
    case CUENTA_CORRIENTE = 'CUENTA_CORRIENTE';
}
