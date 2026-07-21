<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\NuevaVenta\Repositorios;

interface ConfiguracionVentaRepository
{
    public function configuracionFiscal(): array;

    public function configuracionInicio(): array;

    public function configuracionBalanza(): array;

    public function controlarStockVentas(): bool;

    /**
     * @return array{interes: float, tipo_interes: string, cuotas_maximas: int, aviso_vencimiento_dias: int}
     */
    public function configuracionFinanciacion(): array;
}
