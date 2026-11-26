<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Domain\Excepciones;

use RuntimeException;

final class StockGeneralConDependencias extends RuntimeException
{
    public function __construct(int $productos, int $stocks)
    {
        parent::__construct(
            'No se puede desactivar Stock General porque existen productos asociados a stocks generales. '
            .'Existen '.$productos.' productos asociados a '.$stocks.' stocks generales.'
        );
    }
}
