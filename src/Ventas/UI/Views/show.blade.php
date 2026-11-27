@extends('core::layouts.app')

@section('titulo', 'Detalle de venta')

@section('contenido')
<div class="compact-screen venta-detalle-screen">
    <div class="module-header">
        <div>
            <h1>Detalle de venta</h1>
            <p class="text-muted mb-0">Consulta de una operación registrada.</p>
        </div>
        <div class="module-toolbar">
            <a class="btn btn-light-action" href="{{ route('ventas.consultar') }}">Volver al listado</a>
            @if ($existe)
                <a class="btn btn-primary" href="{{ route('ventas.imprimir', ['id' => $comprobante['venta']['id']]) }}" target="_blank" rel="noopener">Imprimir</a>
            @endif
        </div>
    </div>

    @if ($existe)
        @php($venta = $comprobante['venta'])
        <section class="erp-card p-3 mb-3">
            <div class="row g-3">
                <div class="col-md-3"><span class="text-muted d-block">Venta</span><strong>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::identificador($venta['id']) }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Fecha</span><strong>{{ $venta['fecha'] }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Cliente</span><strong>{{ $venta['cliente_nombre'] }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Documento</span><strong>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::documento($venta['tipo_documento'] ?? '', $venta['cliente_documento'] ?? '') }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Comprobante</span><strong>Ticket</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Lista de precios</span><strong>{{ $venta['lista_precio_nombre'] ?? 'No registrada' }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Plan de pago</span><strong>{{ $venta['plan_pago'] === 'CUENTA_CORRIENTE' ? 'Cuenta corriente' : 'Contado' }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Forma de pago</span><strong>{{ $venta['forma_pago_nombre'] ?? 'No aplica' }}</strong></div>
                @if ($venta['plan_pago'] === 'CUENTA_CORRIENTE')
                    <div class="col-md-3"><span class="text-muted d-block">Importe financiado</span><strong>{{ $venta['importe_financiado_formateado'] }}</strong></div>
                    <div class="col-md-3"><span class="text-muted d-block">Primer vencimiento</span><strong>{{ $venta['fecha_inicio'] ?? '' }}</strong></div>
                    <div class="col-md-3"><span class="text-muted d-block">Interés</span><strong>{{ $venta['tipo_interes'] ?? '' }} {{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimal((string) ($venta['porcentaje_interes'] ?? 0)) }}%</strong></div>
                @endif
            </div>
        </section>

        <div class="fill-panel table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio unitario</th>
                        <th>Descuento</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($comprobante['items'] as $item)
                        <tr>
                            <td>{{ $item['producto_nombre'] }}</td>
                            <td>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimal((string) $item['cantidad']) }}</td>
                            <td>{{ $item['precio_unit_formateado'] }}</td>
                            <td>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimal((string) $item['descuento']) }}%</td>
                            <td>{{ $item['subtotal_formateado'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Total</th>
                        <th>{{ $venta['total_formateado'] }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($venta['plan_pago'] === 'CUENTA_CORRIENTE')
            <section class="erp-card p-3 mt-3">
                <h2 class="h5 mb-3">Historial de pagos</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Forma de pago</th>
                                <th>Importe</th>
                                <th>Usuario</th>
                                <th>Observación</th>
                                <th>Recibo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (($comprobante['pagos'] ?? []) as $pago)
                                <tr>
                                    <td>{{ $pago['fecha'] ?? '' }}</td>
                                    <td>{{ $pago['forma_pago'] ?? '' }}</td>
                                    <td>{{ $pago['importe_formateado'] }}</td>
                                    <td>{{ $pago['usuario'] ?? 'Sistema' }}</td>
                                    <td>{{ $pago['observacion'] ?: 'Sin observación' }}</td>
                                    <td>
                                        @if ((int) ($pago['id_recibo'] ?? 0) > 0)
                                            <a
                                                class="btn btn-light-action btn-sm"
                                                href="{{ route('cuentas-corrientes.recibo', ['id' => (int) $pago['id_recibo']]) }}"
                                            >Ver recibo</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">Todavía no se registraron pagos.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    @else
        <div class="erp-card p-4">No se encontró la venta solicitada.</div>
    @endif
</div>
@endsection
