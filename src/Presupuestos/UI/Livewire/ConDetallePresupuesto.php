<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\UI\Livewire;

use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Application\BuscarPresupuestoPorId;
use Ventas\Presupuestos\Application\ObtenerDetallePresupuesto;
use Ventas\Presupuestos\Domain\Entidades\DetallePresupuesto;
use Ventas\Presupuestos\Domain\Entidades\Presupuesto;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

/**
 * Datos de un presupuesto con su detalle para mostrar (UI-018). Trasladado sin cambios desde PresupuestosController::presupuestoJson.
 */
trait ConDetallePresupuesto
{
    private function datosPresupuesto(int $id): ?array
    {
        $container = app(Container::class);
        /** @var BuscarPresupuestoPorId $buscarPresupuestoPorId */
        $buscarPresupuestoPorId = $container->get(BuscarPresupuestoPorId::class);
        /** @var ObtenerDetallePresupuesto $obtenerDetallePresupuesto */
        $obtenerDetallePresupuesto = $container->get(ObtenerDetallePresupuesto::class);
        $presupuesto = $buscarPresupuestoPorId->ejecutar($id);
        $datos = null;

        if ($presupuesto instanceof Presupuesto) {
            /** @var FormateadorMoneda $formateadorMoneda */
            $formateadorMoneda = $container->get(FormateadorMoneda::class);
            /** @var CalculadoraImportesVenta $calculadoraImportes */
            $calculadoraImportes = $container->get(CalculadoraImportesVenta::class);
            $contexto = $presupuesto->contextoMonetario();
            $detalles = $this->detallesJson(
                $obtenerDetallePresupuesto->ejecutar($id),
                $contexto,
                $formateadorMoneda,
                $calculadoraImportes
            );
            $subtotal = $this->subtotal($detalles, $contexto, $calculadoraImportes);
            $descuento = $this->descuento($detalles, $contexto, $calculadoraImportes);
            $datos = [
                'id' => $presupuesto->id(),
                'fecha' => $presupuesto->fecha(),
                'cliente' => $presupuesto->clienteNombre(),
                'usuario' => $presupuesto->usuarioNombre(),
                'moneda_codigo' => $contexto->codigo(),
                'subtotal' => $subtotal,
                'subtotal_formateado' => $formateadorMoneda->formatearContexto($subtotal, $contexto),
                'descuento' => $descuento,
                'descuento_formateado' => $formateadorMoneda->formatearContexto($descuento, $contexto),
                'total' => $presupuesto->total(),
                'total_formateado' => $formateadorMoneda->formatearContexto($presupuesto->total(), $contexto),
                'detalles' => $detalles,
            ];
        }

        return $datos;
    }
    /**
     * @param  array<int, DetallePresupuesto>  $detalles
     * @return array<int, array<string, mixed>>
     */
    private function detallesJson(
        array $detalles,
        ContextoMonetario $contexto,
        FormateadorMoneda $formateadorMoneda,
        CalculadoraImportesVenta $calculadoraImportes
    ): array {
        $datos = [];

        foreach ($detalles as $detalle) {
            if ($detalle instanceof DetallePresupuesto) {
                $bruto = $calculadoraImportes->multiplicar(
                    $detalle->cantidad(),
                    $detalle->precioUnit(),
                    $contexto->decimales()
                );
                $datos[] = [
                    'id' => $detalle->id(),
                    'id_producto' => $detalle->idProducto(),
                    'producto' => $detalle->productoNombre(),
                    'cantidad' => $detalle->cantidad(),
                    'precio_unit' => $detalle->precioUnit(),
                    'precio_unit_formateado' => $formateadorMoneda->formatearContexto($detalle->precioUnit(), $contexto),
                    'descuento' => $detalle->descuento(),
                    'subtotal_bruto' => $bruto,
                    'subtotal' => $detalle->subtotal(),
                    'subtotal_formateado' => $formateadorMoneda->formatearContexto($detalle->subtotal(), $contexto),
                ];
            }
        }

        return $datos;
    }
    /**
     * @param  array<int, array<string, mixed>>  $detalles
     */
    private function subtotal(
        array $detalles,
        ContextoMonetario $contexto,
        CalculadoraImportesVenta $calculadoraImportes
    ): string
    {
        $subtotal = '0';

        foreach ($detalles as $detalle) {
            $subtotal = $calculadoraImportes->sumar(
                $subtotal,
                (string) ($detalle['subtotal_bruto'] ?? '0'),
                $contexto->decimales()
            );
        }

        return $subtotal;
    }
    /**
     * @param  array<int, array<string, mixed>>  $detalles
     */
    private function descuento(
        array $detalles,
        ContextoMonetario $contexto,
        CalculadoraImportesVenta $calculadoraImportes
    ): string
    {
        $descuento = '0';

        foreach ($detalles as $detalle) {
            $diferencia = bcsub(
                (string) ($detalle['subtotal_bruto'] ?? '0'),
                (string) ($detalle['subtotal'] ?? '0'),
                30
            );
            $descuento = $calculadoraImportes->sumar(
                $descuento,
                $diferencia,
                $contexto->decimales()
            );
        }

        return $descuento;
    }
}
