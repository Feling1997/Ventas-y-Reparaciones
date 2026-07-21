<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Valores;

enum MedioPagoVenta: string
{
    case EFECTIVO = 'EFECTIVO';
    case TARJETA = 'TARJETA';
    case TRANSFERENCIA = 'TRANSFERENCIA';
    case QR = 'QR';
}
