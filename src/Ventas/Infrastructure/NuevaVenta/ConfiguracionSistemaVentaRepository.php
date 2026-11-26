<?php

declare(strict_types=1);

namespace Ventas\Ventas\Infrastructure\NuevaVenta;

use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\ConfiguracionVentaRepository;

final class ConfiguracionSistemaVentaRepository implements ConfiguracionVentaRepository
{
    public function __construct(private readonly ConfiguracionRepository $configuracionRepository) {}

    public function configuracionFiscal(): array
    {
        $configuracion = $this->configuracionRepository->obtenerFiscal();

        return $configuracion;
    }

    public function controlarStockVentas(): bool
    {
        $configuracion = $this->configuracionRepository->obtenerVenta();
        $controlar = (bool) ($configuracion['controlar_stock_ventas'] ?? true);

        return $controlar;
    }

    public function configuracionFinanciacion(): array
    {
        $configuracion = $this->configuracionRepository->obtenerVenta();
        $interesConfigurado = trim(str_replace(',', '.', (string) ($configuracion['ventas_interes_predeterminado'] ?? '0')));
        $interes = preg_match('/^\d+(?:\.\d+)?$/D', $interesConfigurado) === 1 ? $interesConfigurado : '0';
        $financiacion = [
            'interes' => $interes,
            'tipo_interes' => (string) ($configuracion['ventas_tipo_interes_predeterminado'] ?? 'TOTAL'),
            'cuotas_maximas' => max(1, (int) ($configuracion['ventas_cuotas_maximas'] ?? 12)),
            'aviso_vencimiento_dias' => max(0, (int) ($configuracion['ventas_aviso_vencimiento_dias'] ?? 3)),
        ];

        return $financiacion;
    }

    public function configuracionInicio(): array
    {
        $configuracion = $this->configuracionRepository->obtenerVenta();
        $inicio = [
            'mostrar_reparaciones' => (string) ($configuracion['mostrar_reparaciones'] ?? '1'),
            'url_reparaciones' => (string) ($configuracion['url_reparaciones'] ?? '/reparaciones'),
        ];

        return $inicio;
    }

    public function configuracionBalanza(): array
    {
        $configuracion = $this->configuracionRepository->obtenerBalanza();

        return $configuracion;
    }
}
