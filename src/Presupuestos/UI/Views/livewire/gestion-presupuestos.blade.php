{{-- Presupuestos (UI-018). Listado paginado (5 a 25 filas, 10 de entrada), sin JavaScript propio. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
@endphp
<div>
    <x-ui.tarjeta>
        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Presupuesto, cliente o producto" /></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto pb-1 text-sm text-slate-600">Total <strong class="text-slate-900">{{ $total }}</strong></p>
        </div>

        <x-ui.tabla titulo="Presupuestos" por-letra>
            <x-slot:encabezado>
                <x-ui.encabezado-orden campo="id" etiqueta="Presupuesto" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="cliente" etiqueta="Cliente" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="fecha" etiqueta="Fecha" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="subtotal" etiqueta="Subtotal" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="descuento" etiqueta="Descuento" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="total" etiqueta="Total" :sort="$sort" :direction="$direction" />
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($presupuestos as $presupuesto)
                <tr wire:key="presupuesto-{{ $presupuesto['id'] }}">
                    <td>{{ PresentacionVisual::identificador($presupuesto['id'] ?? null) }}</td>
                    <td>{{ $presupuesto['cliente'] ?? '' }}</td>
                    <td class="whitespace-nowrap">{{ $presupuesto['fecha'] ?? '' }}</td>
                    <td class="whitespace-nowrap">{{ $presupuesto['subtotal_formateado'] ?? '' }}</td>
                    <td class="whitespace-nowrap">{{ $presupuesto['descuento_formateado'] ?? '' }}</td>
                    <td class="whitespace-nowrap font-medium">{{ $presupuesto['total_formateado'] ?? '' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-ui.boton data-abrir variante="secundario" wire:click="verDetalle({{ (int) $presupuesto['id'] }})" accion="verDetalle({{ (int) $presupuesto['id'] }})">Ver detalle</x-ui.boton>
                        <x-ui.boton variante="secundario" wire:click="imprimirPresupuesto({{ (int) $presupuesto['id'] }})" accion="imprimirPresupuesto({{ (int) $presupuesto['id'] }})">Imprimir</x-ui.boton>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-slate-500">No se encontraron presupuestos.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>

    <x-ui.modal :abierto="$detalleId !== null" :titulo="'Presupuesto Nº ' . $detalleId" cerrar="cerrarDetalle" ancho="max-w-3xl">
        @if ($detalle !== null)
            @include('presupuestos::livewire.partes.detalle')
        @else
            <p>Presupuesto no encontrado.</p>
        @endif
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarDetalle">Cerrar</x-ui.boton>
            @if ($detalle !== null)
                <x-ui.boton wire:click="imprimirPresupuesto({{ (int) $detalleId }})" accion="imprimirPresupuesto" autofocus>Imprimir</x-ui.boton>
            @endif
        </x-slot:pie>
    </x-ui.modal>
    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
