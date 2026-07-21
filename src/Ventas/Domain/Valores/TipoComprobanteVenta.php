<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Valores;

enum TipoComprobanteVenta: int
{
    case TICKET = 97;
    case PRESUPUESTO = 99;
}
