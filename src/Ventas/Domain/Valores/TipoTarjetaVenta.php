<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Valores;

enum TipoTarjetaVenta: string
{
    case DEBITO = 'DEBITO';
    case CREDITO = 'CREDITO';
}
