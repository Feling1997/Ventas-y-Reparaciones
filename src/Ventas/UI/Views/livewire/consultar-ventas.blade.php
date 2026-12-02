{{-- Consultar ventas (UI-024; UI-032). Listado paginado en el servidor; el detalle se ve en una ventana flotante y la
     impresión abre el diálogo de Chrome en la misma ventana. Sin JavaScript propio. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    use Ventas\Ventas\UI\Livewire\ConsultarVentas as Pantalla;
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    $columnas = ['id' => 'Venta', 'fecha' => 'Fecha', 'comprobante' => 'Comprobante', 'cliente' => 'Cliente', 'plan' => 'Plan', 'forma_pago' => 'Forma de pago', 'total' => 'Total'];
@endphp
<div>
    <x-ui.tarjeta>

        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="ID, cliente o documento" /></div>
            <div class="w-40"><x-ui.campo etiqueta="Desde" nombre="desde" tipo="date" wire:model.live="desde" /></div>
            <div class="w-40"><x-ui.campo etiqueta="Hasta" nombre="hasta" tipo="date" wire:model.live="hasta" /></div>
            <div class="w-40"><x-ui.campo etiqueta="Comprobante" nombre="tipo" tipo="select" wire:model.live="tipo">
                <option value="0">Todos</option>
                @foreach (Pantalla::TIPOS as $codigo => $nombre)
                    <option value="{{ $codigo }}">{{ $nombre }}</option>
                @endforeach
            </x-ui.campo></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto pb-1 text-sm text-slate-600">Ventas <strong class="text-slate-900">{{ $total }}</strong></p>
            <div class="flex flex-wrap items-end gap-2">
                @if ($puedeCrear)
                <a href="{{ route('ventas.nueva') }}" wire:navigate class="inline-flex items-center rounded-md border border-marca-600 bg-marca-600 px-2.5 py-1 text-[13px] leading-5 text-white hover:bg-marca-700">Nueva venta</a>
                @endif
            </div>
        </div>

        <x-ui.tabla titulo="Ventas" por-letra>
            <x-slot:encabezado>
                @foreach ($columnas as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($ventas as $venta)
                @php $id = (int) $venta['id']; @endphp
                <tr wire:key="venta-{{ $id }}">
                    <td class="whitespace-nowrap">{{ PresentacionVisual::identificador($id) }}</td>
                    <td class="whitespace-nowrap">{{ $venta['fecha'] }}</td>
                    <td>{{ Pantalla::TIPOS[(int) $venta['tipo_comprobante']] ?? 'Comprobante' }}</td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $venta['cliente_nombre'] }}">{{ $venta['cliente_nombre'] }}</span></td>
                    <td class="whitespace-nowrap">{{ Pantalla::PLANES[$venta['plan_pago']] ?? $venta['plan_pago'] }}</td>
                    <td class="whitespace-nowrap">{{ ($venta['forma_pago_nombre'] ?? '') !== '' ? $venta['forma_pago_nombre'] : 'No aplica' }}</td>
                    <td class="whitespace-nowrap tabular-nums">{{ $venta['total_formateado'] }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-ui.boton data-abrir variante="secundario" wire:click="verDetalle({{ $id }})" accion="verDetalle({{ $id }})">Ver detalle</x-ui.boton>
                        <x-ui.boton variante="secundario" wire:click="imprimirVenta({{ $id }})" accion="imprimirVenta({{ $id }})">Imprimir</x-ui.boton>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-slate-500">No se encontraron ventas.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>

    <x-ui.modal :abierto="$detalleId !== null" :titulo="'Venta ' . PresentacionVisual::identificador($detalleId)" cerrar="cerrarDetalle" ancho="max-w-6xl">
        @if ($comprobante !== null)
            @include('ventas::livewire.partes.detalle-venta')
        @else
            <p class="text-sm text-slate-600">No se encontró la venta solicitada.</p>
        @endif
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarDetalle">Cerrar <span class="text-xs">(Esc)</span></x-ui.boton>
            @if ($comprobante !== null)
                <x-ui.boton wire:click="imprimirVenta({{ (int) $detalleId }})" accion="imprimirVenta" autofocus>Imprimir</x-ui.boton>
            @endif
        </x-slot:pie>
    </x-ui.modal>
    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
