<?php

declare(strict_types=1);

namespace Ventas\Ventas\Application;

use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;

final class ObtenerComprobanteVenta
{
    public function __construct(
        private readonly VentaRepository $ventaRepository,
        private readonly FormateadorMoneda $formateadorMoneda
    ) {}

    public function ejecutar(int $idVenta): ?array
    {
        $comprobante = $this->ventaRepository->obtenerComprobante($idVenta);

        if (is_array($comprobante)) {
            $comprobante = $this->formatearComprobante($comprobante);
        }

        return $comprobante;
    }

    /** @param array<string, mixed> $comprobante */
    private function formatearComprobante(array $comprobante): array
    {
        $venta = (array) ($comprobante['venta'] ?? []);
        $contexto = ContextoMonetario::desdeDatosPersistidos($venta);
        $venta['total_formateado'] = $this->formatear((string) ($venta['total'] ?? '0'), $contexto);
        $venta['importe_financiado_formateado'] = $this->formatear((string) ($venta['importe_financiado'] ?? '0'), $contexto);
        $venta['importe_interes_formateado'] = $this->formatear((string) ($venta['importe_interes'] ?? '0'), $contexto);
        $venta['saldo_inicial_formateado'] = $this->formatear((string) ($venta['saldo_inicial'] ?? '0'), $contexto);
        $venta['pago_importe_formateado'] = $this->formatear((string) ($venta['pago_importe'] ?? '0'), $contexto);
        $venta['pago_saldo_formateado'] = $this->formatear((string) ($venta['pago_saldo'] ?? '0'), $contexto);
        $venta['moneda_codigo'] = $contexto->codigo();
        $venta['cuotas_financiacion'] = $this->formatearColeccion(
            (array) ($venta['cuotas_financiacion'] ?? []),
            ['monto', 'saldo_pendiente'],
            $contexto
        );
        $comprobante['venta'] = $venta;
        $comprobante['items'] = $this->formatearColeccion(
            (array) ($comprobante['items'] ?? []),
            ['precio_unit', 'costo_unit', 'subtotal'],
            $contexto
        );
        $comprobante['pagos'] = $this->formatearColeccion(
            (array) ($comprobante['pagos'] ?? []),
            ['importe', 'importe_aplicado', 'saldo_favor'],
            $contexto
        );

        return $comprobante;
    }

    /**
     * @param array<int, array<string, mixed>> $filas
     * @param array<int, string> $campos
     * @return array<int, array<string, mixed>>
     */
    private function formatearColeccion(array $filas, array $campos, ContextoMonetario $contexto): array
    {
        $resultado = [];

        foreach ($filas as $fila) {
            foreach ($campos as $campo) {
                $fila[$campo.'_formateado'] = $this->formatear((string) ($fila[$campo] ?? '0'), $contexto);
            }

            $resultado[] = $fila;
        }

        return $resultado;
    }

    private function formatear(string $importe, ContextoMonetario $contexto): string
    {
        $resultado = $this->formateadorMoneda->formatearContexto($importe, $contexto);

        return $resultado;
    }
}
