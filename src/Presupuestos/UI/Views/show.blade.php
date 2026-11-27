@extends('core::layouts.app')

@section('titulo', 'Presupuesto')

@section('contenido')
@if ($existe)
            <h1>Presupuesto Nº {{ $presupuesto['id'] ?? '' }}</h1>
            <p>Cliente: {{ $presupuesto['cliente'] ?? '' }}</p>
            <p>Fecha: {{ $presupuesto['fecha'] ?? '' }}</p>
            <p>Moneda: {{ $presupuesto['moneda_codigo'] ?? '' }}</p>
            <p>Subtotal: {{ $presupuesto['subtotal_formateado'] ?? '' }}</p>
            <p>Descuento: {{ $presupuesto['descuento_formateado'] ?? '' }}</p>
            <p>Total: {{ $presupuesto['total_formateado'] ?? '' }}</p>

            <p>
                <a href="{{ url('/presupuestos/' . ($presupuesto['id'] ?? 0) . '/ticket') }}">Ticket</a>
            </p>

            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Descuento</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (($presupuesto['detalles'] ?? []) as $detalle)
                        <tr>
                            <td>{{ $detalle['producto'] ?? '' }}</td>
                            <td>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimal((string) ($detalle['cantidad'] ?? 0)) }}</td>
                            <td>{{ $detalle['precio_unit_formateado'] ?? '' }}</td>
                            <td>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimal((string) ($detalle['descuento'] ?? 0)) }}</td>
                            <td>{{ $detalle['subtotal_formateado'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <h1>Presupuesto no encontrado</h1>
        @endif
@endsection

