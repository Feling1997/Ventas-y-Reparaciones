<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\UI;

use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

/**
 * Formato monetario de registros de cuentas corrientes según su moneda guardada (UI-019).
 * Trasladado sin cambios desde CuentasCorrientesController; lo usan el controlador y los componentes Livewire.
 */
trait ConFormatoMonetario
{
    /**
     * @param array<int, array<string, mixed>> $registros
     * @param string[] $campos
     * @return array<int, array<string, mixed>>
     */
    private function formatearColeccionMonetaria(array $registros, Container $container, array $campos): array
    {
        $formateados = [];

        foreach ($registros as $registro) {
            $formateados[] = $this->formatearRegistroMonetario($registro, $container, $campos);
        }

        return $formateados;
    }

    /**
     * @param array<string, mixed> $registro
     * @param string[] $campos
     * @return array<string, mixed>
     */
    private function formatearRegistroMonetario(array $registro, Container $container, array $campos): array
    {
        /** @var FormateadorMoneda $formateadorMoneda */
        $formateadorMoneda = $container->get(FormateadorMoneda::class);
        $contexto = ContextoMonetario::desdeDatosPersistidos($registro);

        foreach ($campos as $campo) {
            $registro[$campo . '_formateado'] = $formateadorMoneda->formatearContexto(
                (string) ($registro[$campo] ?? '0'),
                $contexto
            );
        }

        $registro['moneda_codigo'] = $contexto->codigo();

        return $registro;
    }
}
