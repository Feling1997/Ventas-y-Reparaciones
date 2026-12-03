<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Servicios;

interface EnlacesReparaciones
{
    /**
     * Dirección completa de la imagen del encabezado del ticket.
     */
    public function imagenEncabezado(): string;
}
