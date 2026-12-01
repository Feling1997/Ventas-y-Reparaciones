{{-- Detalle de venta (UI-024; UI-032). La misma información que la ventana flotante de Consultar ventas.
     Imprimir abre el diálogo de impresión de Chrome en la misma ventana. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    $idVenta = (int) ($comprobante['venta']['id'] ?? 0);
@endphp
<div>
    <x-ui.tarjeta :titulo="$comprobante !== null ? 'Venta ' . PresentacionVisual::identificador($idVenta) : 'Detalle de venta'">
        <x-slot:acciones>
            <a href="{{ route('ventas.consultar') }}" wire:navigate class="{{ $enlace }}">Volver</a>
            @if ($comprobante !== null)
                <x-ui.boton wire:click="imprimirVenta" accion="imprimirVenta">Imprimir</x-ui.boton>
            @endif
        </x-slot:acciones>

        @if ($comprobante === null)
            <p class="text-sm text-slate-600">No se encontró la venta solicitada.</p>
        @else
            @include('ventas::livewire.partes.detalle-venta')
        @endif
    </x-ui.tarjeta>
    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
