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
        $tipoInteresSolicitado = strtoupper(trim((string) ($datos['cc_tipo_interes'] ?? $configuracion['tipo_interes'])));
        $tipoInteres = TipoInteresVenta::tryFrom($tipoInteresSolicitado) ?? TipoInteresVenta::TOTAL;
        $cantidadCuotasSolicitada = (int) ($datos['cc_cuotas'] ?? 1);
        $cantidadCuotas = min(max(1, $cantidadCuotasSolicitada), (int) $configuracion['cuotas_maximas']);
        $fechaInicioSolicitada = trim((string) ($datos['cc_fecha_inicio'] ?? ''));
        $fechaInicio = $this->fechaValida($fechaInicioSolicitada) ? $fechaInicioSolicitada : date('Y-m-d');
        $interesSolicitado = (float) ($datos['cc_interes'] ?? $configuracion['interes']);
        $interes = max(0.0, $interesSolicitado);
        $modalidadVencimiento = strtoupper(trim((string) ($datos['cc_modalidad_vencimiento'] ?? 'INTERVALO')));
        $intervaloCantidadSolicitado = (int) ($datos['cc_intervalo_cantidad'] ?? 1);
        $intervaloCantidad = max(1, $intervaloCantidadSolicitado);
        $intervaloUnidad = strtoupper(trim((string) ($datos['cc_intervalo_unidad'] ?? 'MESES')));
        $diaFijoSolicitado = trim((string) ($datos['cc_dia_fijo'] ?? ''));
        $diaFijo = $diaFijoSolicitado !== '' ? (int) $diaFijoSolicitado : null;
        $financiacion = $this->calculadoraFinanciacion->calcular(
            $total,
            $cantidadCuotas,
            $fechaInicio,
            $tipoInteres,
            $interes,
            $modalidadVencimiento,
            $intervaloCantidad,
            $intervaloUnidad,
            $diaFijo
        );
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
            'tipo_interes_valido' => TipoInteresVenta::tryFrom($tipoInteresSolicitado) !== null,
            'cantidad_cuotas_solicitada' => $cantidadCuotasSolicitada,
            'cuotas_maximas' => (int) $configuracion['cuotas_maximas'],
            'fecha_inicio_valida' => $this->fechaValida($fechaInicioSolicitada),
            'interes_solicitado' => $interesSolicitado,
            'modalidad_vencimiento' => $modalidadVencimiento,
            'intervalo_cantidad' => $intervaloCantidad,
            'intervalo_cantidad_solicitada' => $intervaloCantidadSolicitado,
            'intervalo_unidad' => $intervaloUnidad,
            'dia_fijo' => $diaFijo,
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
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && (int) ($condiciones['cantidad_cuotas_solicitada'] ?? 0) < 1) {
            $error = 'La cantidad de cuotas debe ser mayor o igual a 1.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && (int) ($condiciones['cantidad_cuotas_solicitada'] ?? 0) > (int) ($condiciones['cuotas_maximas'] ?? 1)) {
            $error = 'La cantidad de cuotas supera el máximo permitido.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && ($condiciones['tipo_interes_valido'] ?? false) !== true) {
            $error = 'Seleccione un tipo de interes valido.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && (float) ($condiciones['interes_solicitado'] ?? -1) < 0) {
            $error = 'El porcentaje de interes no puede ser negativo.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && ($condiciones['fecha_inicio_valida'] ?? false) !== true) {
            $error = 'Ingrese el primer vencimiento.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && ! in_array((string) ($condiciones['modalidad_vencimiento'] ?? ''), ['INTERVALO', 'DIA_FIJO'], true)) {
            $error = 'Seleccione una modalidad de vencimiento valida.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && (string) ($condiciones['modalidad_vencimiento'] ?? '') === 'INTERVALO' && (int) ($condiciones['intervalo_cantidad_solicitada'] ?? 0) < 1) {
            $error = 'El intervalo entre vencimientos debe ser mayor o igual a 1.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && (string) ($condiciones['modalidad_vencimiento'] ?? '') === 'INTERVALO' && ! in_array((string) ($condiciones['intervalo_unidad'] ?? ''), ['DIAS', 'SEMANAS', 'MESES'], true)) {
            $error = 'Seleccione una unidad de vencimiento valida.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && (string) ($condiciones['modalidad_vencimiento'] ?? '') === 'DIA_FIJO' && ((int) ($condiciones['dia_fijo'] ?? 0) < 1 || (int) ($condiciones['dia_fijo'] ?? 0) > 31)) {
            $error = 'El dia fijo debe estar entre 1 y 31.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && (float) (($condiciones['financiacion']['total'] ?? 0)) < (float) (($condiciones['financiacion']['capital'] ?? 0))) {
            $error = 'El total financiado no puede ser menor al importe original.';
        } elseif ($plan === PlanPagoVenta::CUENTA_CORRIENTE && ! $this->cuotasCoincidenConTotal((array) ($condiciones['financiacion'] ?? []))) {
            $error = 'La suma de las cuotas no coincide con el total financiado.';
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

    private function fechaValida(string $fecha): bool
    {
        $partes = explode('-', $fecha);
        $valida = count($partes) === 3
            && ctype_digit($partes[0])
            && ctype_digit($partes[1])
            && ctype_digit($partes[2])
            && checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);

        return $valida;
    }

    /**
     * @param  array<string, mixed>  $financiacion
     */
    private function cuotasCoincidenConTotal(array $financiacion): bool
    {
        $suma = 0.0;

        foreach ((array) ($financiacion['cuotas'] ?? []) as $cuota) {
            $suma = round($suma + (float) ($cuota['monto'] ?? 0), 2);
        }

        $coincide = abs($suma - (float) ($financiacion['total'] ?? 0)) < 0.001;

        return $coincide;
    }
}
