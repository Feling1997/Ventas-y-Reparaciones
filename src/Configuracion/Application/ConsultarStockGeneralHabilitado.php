<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Application;

use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;

final class ConsultarStockGeneralHabilitado
{
    public function __construct(private readonly ConfiguracionRepository $configuracionRepository)
    {
    }

    public function ejecutar(): bool
    {
        $habilitado = $this->configuracionRepository->stockGeneralHabilitado();

        return $habilitado;
    }
}
