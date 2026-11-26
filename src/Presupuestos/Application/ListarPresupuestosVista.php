<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Application;

use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;

final class ListarPresupuestosVista
{
    public function __construct(
        private readonly PresupuestoRepository $presupuestoRepository,
        private readonly FormateadorMoneda $formateadorMoneda
    ) {}

    public function ejecutar(string $buscar, string $orden, string $direccion): array
    {
        $presupuestos = $this->presupuestoRepository->listarParaVista($buscar, $orden, $direccion);

        foreach ($presupuestos as &$presupuesto) {
            $contexto = ContextoMonetario::desdeDatosPersistidos($presupuesto);
            $presupuesto['moneda_codigo'] = $contexto->codigo();
            $presupuesto['subtotal_formateado'] = $this->formateadorMoneda->formatearContexto(
                (string) ($presupuesto['subtotal'] ?? '0'),
                $contexto
            );
            $presupuesto['descuento_formateado'] = $this->formateadorMoneda->formatearContexto(
                (string) ($presupuesto['descuento'] ?? '0'),
                $contexto
            );
            $presupuesto['total_formateado'] = $this->formateadorMoneda->formatearContexto(
                (string) ($presupuesto['total'] ?? '0'),
                $contexto
            );
        }

        unset($presupuesto);

        return $presupuestos;
    }
}
