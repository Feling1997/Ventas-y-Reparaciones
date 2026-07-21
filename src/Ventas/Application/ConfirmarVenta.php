<?php

declare(strict_types=1);

namespace Ventas\Ventas\Application;

use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\ConfiguracionVentaRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\FormularioVentaRepository;
use Ventas\Ventas\Domain\Repositorios\VentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraFinanciacionVenta;
use Ventas\Ventas\Domain\Valores\MedioPagoVenta;
use Ventas\Ventas\Domain\Valores\PlanPagoVenta;
use Ventas\Ventas\Domain\Valores\TipoComprobanteVenta;
use Ventas\Ventas\Domain\Valores\TipoInteresVenta;
use Ventas\Ventas\Domain\Valores\TipoTarjetaVenta;

final class ConfirmarVenta
{
    public function __construct(
        private readonly VentaRepository $ventaRepository,
        private readonly CarritoVentaRepository $carritoVentaRepository,
        private readonly FormularioVentaRepository $formularioVentaRepository,
        private readonly ConfiguracionVentaRepository $configuracionVentaRepository,
        private readonly CalculadoraFinanciacionVenta $calculadoraFinanciacion
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function ejecutar(array $datos): array
    {
        $carrito = $this->carritoVentaRepository->obtener();
        $condiciones = $this->condiciones($datos, $this->calcularTotalCarrito($carrito));
        $error = $this->validar($datos, $carrito, $condiciones);
        $resultado = [
            'ok' => false,
            'error' => $error,
            'id_venta' => 0,
            'mensaje' => '',
            'tipo_comprobante' => TipoComprobanteVenta::TICKET->value,
            'generar_pdf' => false,
        ];

        if ($error === '') {
            $resultado = $this->ventaRepository->confirmarVenta(
                max(1, (int) ($datos['id_cliente'] ?? 1)),
                (int) ($datos['id_usuario'] ?? 0),
                $carrito,
                $this->configuracionVentaRepository->controlarStockVentas(),
                $condiciones
            );

            if (($resultado['ok'] ?? false) === true) {
                $this->carritoVentaRepository->guardar([]);
                $this->formularioVentaRepository->guardar([]);
                $resultado['mensaje'] = 'Ticket registrado correctamente.';
                $resultado['tipo_comprobante'] = TipoComprobanteVenta::TICKET->value;
                $resultado['generar_pdf'] = true;
            }
        }

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function condiciones(array $datos, float $total): array
    {
        $plan = PlanPagoVenta::tryFrom(strtoupper(trim((string) ($datos['plan_pago'] ?? 'CONTADO'))));
        $medio = MedioPagoVenta::tryFrom(strtoupper(trim((string) ($datos['medio_pago'] ?? 'EFECTIVO'))));
        $tipoTarjeta = TipoTarjetaVenta::tryFrom(strtoupper(trim((string) ($datos['tipo_tarjeta'] ?? ''))));
        $configuracion = $this->configuracionVentaRepository->configuracionFinanciacion();
        $tipoInteres = TipoInteresVenta::tryFrom(strtoupper(trim((string) ($datos['cc_tipo_interes'] ?? $configuracion['tipo_interes'])))) ?? TipoInteresVenta::TOTAL;
        $cantidadCuotas = min(
            max(1, (int) ($datos['cc_cuotas'] ?? 1)),
            (int) $configuracion['cuotas_maximas']
        );
        $fechaInicio = trim((string) ($datos['cc_fecha_inicio'] ?? date('Y-m-d')));
        $fechaInicio = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) === 1 ? $fechaInicio : date('Y-m-d');
        $interes = max(0.0, (float) ($datos['cc_interes'] ?? $configuracion['interes']));
        $financiacion = $this->calculadoraFinanciacion->calcular($total, $cantidadCuotas, $fechaInicio, $tipoInteres, $interes);
        $condiciones = [
            'tipo_comprobante' => TipoComprobanteVenta::TICKET->value,
            'id_lista_precio' => max(0, (int) ($datos['id_lista_precio'] ?? 0)),
            'plan_pago' => ($plan ?? PlanPagoVenta::CONTADO)->value,
            'medio_pago' => $plan === PlanPagoVenta::CUENTA_CORRIENTE ? null : ($medio ?? MedioPagoVenta::EFECTIVO)->value,
            'tipo_tarjeta' => $medio === MedioPagoVenta::TARJETA ? $tipoTarjeta?->value : null,
            'cuotas_tarjeta' => $medio === MedioPagoVenta::TARJETA && $tipoTarjeta === TipoTarjetaVenta::CREDITO
                ? max(1, (int) ($datos['cuotas_tarjeta'] ?? 1))
                : null,
            'financiacion' => $financiacion,
            'fecha_inicio' => $fechaInicio,
            'observaciones' => trim((string) ($datos['cc_observaciones'] ?? '')),
            'tipo_interes' => $tipoInteres->value,
            'porcentaje_interes' => $interes,
        ];

        return $condiciones;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, array<string, mixed>>  $carrito
     * @param  array<string, mixed>  $condiciones
     */
    private function validar(array $datos, array $carrito, array $condiciones): string
    {
        $error = '';
        $tipo = TipoComprobanteVenta::tryFrom((int) ($datos['tipo_comprobante'] ?? 0));
        $plan = PlanPagoVenta::tryFrom(strtoupper(trim((string) ($datos['plan_pago'] ?? ''))));
        $medio = MedioPagoVenta::tryFrom(strtoupper(trim((string) ($datos['medio_pago'] ?? ''))));

        if ($tipo !== TipoComprobanteVenta::TICKET) {
            $error = 'Tipo de comprobante invalido para una venta.';
        } elseif (count($carrito) === 0) {
            $error = 'El carrito esta vacio.';
        } elseif ($plan === null) {
            $error = 'Plan de pago invalido.';
        } elseif ($plan === PlanPagoVenta::CONTADO && $medio === null) {
            $error = 'Seleccione un medio de pago valido.';
        } elseif ($plan === PlanPagoVenta::CONTADO && $medio === MedioPagoVenta::TARJETA && ($condiciones['tipo_tarjeta'] ?? null) === null) {
            $error = 'Seleccione debito o credito para el pago con tarjeta.';
        }

        return $error;
    }

    /**
     * @param  array<int, array<string, mixed>>  $carrito
     */
    private function calcularTotalCarrito(array $carrito): float
    {
        $total = 0.0;

        foreach ($carrito as $item) {
            $cantidad = max(0.0, (float) ($item['cantidad'] ?? 0));
            $precio = max(0.0, (float) ($item['precio_unit'] ?? 0));
            $descuento = min(100.0, max(0.0, (float) ($item['descuento'] ?? 0)));
            $total += ($cantidad * $precio) * (1 - ($descuento / 100));
        }

        return round($total, 2);
    }
}
