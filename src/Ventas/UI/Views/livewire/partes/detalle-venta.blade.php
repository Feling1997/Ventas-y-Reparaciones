{{-- Detalle de una venta (UI-024; UI-032): datos, productos y pagos. Se usa en la página del detalle y en la ventana
     flotante de Consultar ventas. Recibo e Imprimir abren el diálogo de impresión en la misma ventana. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $venta = (array) ($comprobante['venta'] ?? []);
    $cuentaCorriente = ($venta['plan_pago'] ?? '') === 'CUENTA_CORRIENTE';
@endphp
<div class="space-y-3">
    @php
        $datos = [
            'Fecha' => $venta['fecha'] ?? '',
            'Cliente' => $venta['cliente_nombre'] ?? '',
            'Documento' => PresentacionVisual::documento($venta['tipo_documento'] ?? '', $venta['cliente_documento'] ?? ''),
            'Comprobante' => 'Ticket',
            'Lista de precios' => $venta['lista_precio_nombre'] ?? 'No registrada',
            'Plan de pago' => $cuentaCorriente ? 'Cuenta corriente' : 'Contado',
            'Forma de pago' => $venta['forma_pago_nombre'] ?? 'No aplica',
            'Total' => $venta['total_formateado'] ?? '',
        ];
        if ($cuentaCorriente) {
            $datos['Importe financiado'] = $venta['importe_financiado_formateado'] ?? '';
            $datos['Primer vencimiento'] = $venta['fecha_inicio'] ?? '';
            $datos['Interés'] = trim(($venta['tipo_interes'] ?? '') . ' ' . PresentacionVisual::decimal((string) ($venta['porcentaje_interes'] ?? 0)) . '%');
        }
    @endphp
    <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
        @foreach ($datos as $etiqueta => $valor)
            <div class="min-w-0">
                <dt class="text-xs text-slate-500">{{ $etiqueta }}</dt>
                <dd class="max-w-64 truncate font-medium text-slate-900" title="{{ $valor }}">{{ $valor !== '' ? $valor : '—' }}</dd>
            </div>
        @endforeach
    </dl>
        <div @class(['grid items-start gap-3', 'xl:grid-cols-2' => $cuentaCorriente])>
            <x-ui.tarjeta titulo="Productos" class="min-w-0">
                <x-ui.tabla titulo="Productos de la venta">
                    <x-slot:encabezado>
                        <th scope="col">Producto</th><th scope="col" class="text-right">Cantidad</th><th scope="col" class="text-right">Precio</th>
                        <th scope="col" class="text-right">Desc.</th><th scope="col" class="text-right">Subtotal</th>
                    </x-slot:encabezado>
                    @foreach ($comprobante['items'] as $item)
                        <tr>
                            <td class="max-w-64"><span class="block truncate" title="{{ $item['producto_nombre'] }}">{{ $item['producto_nombre'] }}</span></td>
                            <td class="whitespace-nowrap text-right">{{ PresentacionVisual::decimal((string) $item['cantidad']) }}</td>
                            <td class="whitespace-nowrap text-right tabular-nums">{{ $item['precio_unit_formateado'] }}</td>
                            <td class="whitespace-nowrap text-right">{{ PresentacionVisual::decimal((string) $item['descuento']) }}%</td>
                            <td class="whitespace-nowrap text-right tabular-nums">{{ $item['subtotal_formateado'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="font-semibold">
                        <td colspan="4">Total</td>
                        <td class="whitespace-nowrap text-right tabular-nums">{{ $venta['total_formateado'] ?? '' }}</td>
                    </tr>
                </x-ui.tabla>
            </x-ui.tarjeta>

            @if ($cuentaCorriente)
                <x-ui.tarjeta titulo="Pagos" class="min-w-0">
                    <x-ui.tabla titulo="Historial de pagos">
                        <x-slot:encabezado>
                            <th scope="col">Fecha</th><th scope="col">Forma</th><th scope="col" class="text-right">Importe</th>
                            <th scope="col">Usuario</th><th scope="col">Observación</th><th scope="col" class="text-right"><span class="sr-only">Recibo</span></th>
                        </x-slot:encabezado>
                        @forelse (($comprobante['pagos'] ?? []) as $pago)
                            <tr>
                                <td class="whitespace-nowrap">{{ $pago['fecha'] ?? '' }}</td>
                                <td class="whitespace-nowrap">{{ $pago['forma_pago'] ?? '' }}</td>
                                <td class="whitespace-nowrap text-right tabular-nums">{{ $pago['importe_formateado'] }}</td>
                                <td class="whitespace-nowrap">{{ $pago['usuario'] ?? 'Sistema' }}</td>
                                <td class="max-w-64"><span class="block truncate" title="{{ $pago['observacion'] ?? '' }}">{{ ($pago['observacion'] ?? '') !== '' ? $pago['observacion'] : '—' }}</span></td>
                                <td class="whitespace-nowrap text-right">
                                    @if ((int) ($pago['id_recibo'] ?? 0) > 0)
                                        <x-ui.boton variante="secundario" wire:click="imprimirRecibo({{ (int) $pago['id_recibo'] }})" accion="imprimirRecibo({{ (int) $pago['id_recibo'] }})">Recibo</x-ui.boton>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-slate-500">Todavía no se registraron pagos.</td></tr>
                        @endforelse
                    </x-ui.tabla>
                </x-ui.tarjeta>
            @endif
        </div>
</div>
