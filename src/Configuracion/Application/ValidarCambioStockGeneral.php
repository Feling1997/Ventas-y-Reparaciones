<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Application;

use Ventas\Configuracion\Domain\Excepciones\StockGeneralConDependencias;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Stock\Domain\Repositorios\StockRepository;

final class ValidarCambioStockGeneral
{
    public function __construct(
        private readonly ConfiguracionRepository $configuracionRepository,
        private readonly StockRepository $stockRepository
    ) {
    }

    public function ejecutar(bool $habilitado): void
    {
        $estaHabilitado = $this->configuracionRepository->stockGeneralHabilitado();
        $debeValidarDependencias = $estaHabilitado && ! $habilitado;
        $dependencias = $debeValidarDependencias
            ? $this->stockRepository->resumenDependenciasStockGeneral()
            : ['productos' => 0, 'stocks' => 0];

        if ((int) $dependencias['productos'] > 0) {
            throw new StockGeneralConDependencias(
                (int) $dependencias['productos'],
                (int) $dependencias['stocks']
            );
        }
    }
}
