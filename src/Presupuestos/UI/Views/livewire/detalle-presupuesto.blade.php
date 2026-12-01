{{-- Presupuesto › detalle (UI-018). --}}
@php $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]'; @endphp
<div>
    @if ($detalle !== null)
        <x-ui.tarjeta :titulo="'Presupuesto Nº ' . $detalle['id']">
            <x-slot:acciones>
                <a href="{{ route('presupuestos.index') }}" wire:navigate class="{{ $enlace }}">Volver</a>
                <x-ui.boton wire:click="imprimirPresupuesto({{ (int) $detalle['id'] }})" accion="imprimirPresupuesto">Imprimir</x-ui.boton>
            </x-slot:acciones>
            @include('presupuestos::livewire.partes.detalle')
        </x-ui.tarjeta>
    @else
        <x-ui.aviso tipo="error">Presupuesto no encontrado</x-ui.aviso>
    @endif
    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
