{{-- Detalle de un presupuesto (UI-018), compartido por el modal del listado y la página presupuestos.show. --}}
@php use Ventas\Core\Domain\Servicios\PresentacionVisual; @endphp
<p class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
    <span>Cliente: <strong>{{ $detalle['cliente'] ?? '' }}</strong></span>
    <span>Fecha: <strong>{{ $detalle['fecha'] ?? '' }}</strong></span>
    <span>Moneda: <strong>{{ $detalle['moneda_codigo'] ?? '' }}</strong></span>
    <span>Usuario: <strong>{{ $detalle['usuario'] ?? '' }}</strong></span>
</p>
<x-ui.tabla titulo="Detalle del presupuesto">
    <x-slot:encabezado>
        <th scope="col">Producto</th>
        <th scope="col" class="text-right">Cantidad</th>
        <th scope="col" class="text-right">Precio</th>
        <th scope="col" class="text-right">Descuento</th>
        <th scope="col" class="text-right">Subtotal</th>
    </x-slot:encabezado>
    @foreach (($detalle['detalles'] ?? []) as $item)
        <tr wire:key="item-{{ $item['id'] ?? $loop->index }}">
            <td>{{ $item['producto'] ?? '' }}</td>
            <td class="text-right">{{ PresentacionVisual::decimal((string) ($item['cantidad'] ?? 0)) }}</td>
            <td class="whitespace-nowrap text-right">{{ $item['precio_unit_formateado'] ?? '' }}</td>
            <td class="text-right">{{ PresentacionVisual::decimal((string) ($item['descuento'] ?? 0)) }}</td>
            <td class="whitespace-nowrap text-right">{{ $item['subtotal_formateado'] ?? '' }}</td>
        </tr>
    @endforeach
</x-ui.tabla>
<p class="mt-2 flex flex-wrap justify-end gap-x-4 text-sm">
    <span>Subtotal: <strong>{{ $detalle['subtotal_formateado'] ?? '' }}</strong></span>
    <span>Descuento: <strong>{{ $detalle['descuento_formateado'] ?? '' }}</strong></span>
    <span>Total: <strong>{{ $detalle['total_formateado'] ?? '' }}</strong></span>
</p>
