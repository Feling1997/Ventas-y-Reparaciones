<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Valores;

enum TipoInteresVenta: string
{
    case MENSUAL = 'MENSUAL';
    case TOTAL = 'TOTAL';
}
