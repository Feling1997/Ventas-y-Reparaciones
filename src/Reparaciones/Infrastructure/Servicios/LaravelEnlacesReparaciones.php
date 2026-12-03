<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Servicios;

use Ventas\Reparaciones\Domain\Servicios\EnlacesReparaciones;

final class LaravelEnlacesReparaciones implements EnlacesReparaciones
{
    public function imagenEncabezado(): string
    {
        $url = url('/reparaciones/configuracion/imagen');

        return $url;
    }
}
