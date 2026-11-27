{{-- Configuración › Monedas (UI-008). Sin JavaScript propio: todo con acciones Livewire. --}}
<div class="mx-auto max-w-6xl space-y-6">
    <x-ui.tarjeta titulo="Monedas">
        <x-slot:acciones>
            <x-ui.boton wire:click="abrirNueva" accion="abrirNueva">
                <span aria-hidden="true">+</span> Nueva moneda
            </x-ui.boton>
        </x-slot:acciones>

        <x-ui.tabla titulo="Monedas registradas">
            <x-slot:encabezado>
                <th scope="col">Nombre</th>
                <th scope="col">Código</th>
                <th scope="col">Símbolo</th>
                <th scope="col" class="text-center">Decimales</th>
                <th scope="col" class="text-right">Valor</th>
                <th scope="col">Principal</th>
                <th scope="col">Activa</th>
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($monedas as $moneda)
                <tr wire:key="moneda-{{ $moneda['id'] }}">
                    <td class="font-medium">{{ $moneda['nombre'] }}</td>
                    <td>{{ $moneda['codigo'] }}</td>
                    <td>{{ $moneda['simbolo'] }}</td>
                    <td class="text-center">{{ $moneda['decimales'] }}</td>
                    <td class="text-right tabular-nums">{{ $moneda['valor'] }}</td>
                    <td>
                        @if ($moneda['es_base'])
                            <span class="inline-flex rounded-full bg-marca-50 px-2 py-0.5 text-xs font-semibold text-marca-700 ring-1 ring-marca-200">Principal</span>
                        @else
                            <span class="text-slate-500">No</span>
                        @endif
                    </td>
                    <td>
                        <button type="button" role="switch" aria-checked="{{ $moneda['activa'] ? 'true' : 'false' }}"
                            aria-label="{{ $moneda['activa'] ? 'Desactivar' : 'Activar' }} {{ $moneda['nombre'] }}"
                            wire:click="alternarActiva({{ $moneda['id'] }})" wire:loading.attr="disabled" wire:target="alternarActiva({{ $moneda['id'] }})"
                            @disabled($moneda['es_base'])
                            @class([
                                'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-60',
                                'bg-marca-600' => $moneda['activa'],
                                'bg-slate-300' => ! $moneda['activa'],
                            ])>
                            <span @class([
                                'inline-block size-5 rounded-full bg-white shadow transition',
                                'translate-x-5' => $moneda['activa'],
                                'translate-x-0.5' => ! $moneda['activa'],
                            ])></span>
                        </button>
                    </td>
                    <td class="text-right">
                        <x-ui.boton variante="secundario" wire:click="editar({{ $moneda['id'] }})" accion="editar({{ $moneda['id'] }})">Editar</x-ui.boton>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-slate-500">No hay monedas registradas.</td></tr>
            @endforelse
        </x-ui.tabla>
    </x-ui.tarjeta>

    {{-- Alta --}}
    <x-ui.modal :abierto="$creando" titulo="Nueva moneda" cerrar="cerrarNueva" ancho="max-w-2xl">
        <form wire:submit="crear" id="form-nueva-moneda" class="space-y-4">
            <div class="relative">
                <x-ui.campo etiqueta="Buscar en el catálogo internacional" nombre="busquedaCatalogo" tipo="search"
                    wire:model.live.debounce.250ms="busquedaCatalogo" autocomplete="off" placeholder="Nombre, código o símbolo"
                    ayuda="Elegí una moneda para completar sus datos; después indicá el valor de conversión." />
                @if ($sugerencias !== [])
                    <ul class="absolute z-10 mt-1 max-h-60 w-full overflow-y-auto rounded-lg bg-white py-1 text-sm shadow-lg ring-1 ring-slate-200" role="listbox" aria-label="Monedas del catálogo">
                        @foreach ($sugerencias as $sugerida)
                            <li wire:key="catalogo-{{ $sugerida['codigo'] }}">
                                <button type="button" wire:click="completarDesdeCatalogo('{{ $sugerida['codigo'] }}')" class="flex w-full items-center gap-3 px-3 py-2 text-left hover:bg-marca-50 focus-visible:bg-marca-50">
                                    <span class="w-12 font-semibold text-marca-700">{{ $sugerida['codigo'] }}</span>
                                    <span class="text-slate-700">{{ $sugerida['nombre'] }} · {{ $sugerida['simbolo'] }} · {{ $sugerida['decimales'] }} dec.</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @include('monedas::livewire.partes.campos-moneda', ['prefijo' => 'nueva', 'esBase' => false, 'mostrarPrincipal' => false])
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarNueva">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-nueva-moneda" accion="crear">Guardar nueva moneda</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    {{-- Edición --}}
    <x-ui.modal :abierto="$editandoId !== null && ! $confirmandoPrincipal" titulo="Editar moneda" cerrar="cerrarEdicion" ancho="max-w-2xl">
        <form wire:submit="guardarEdicion" id="form-editar-moneda" class="space-y-4">
            @include('monedas::livewire.partes.campos-moneda', ['prefijo' => 'edicion', 'esBase' => $editandoEsBase, 'mostrarPrincipal' => true])
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarEdicion">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-editar-moneda" accion="guardarEdicion">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    {{-- Confirmación de cambio de moneda principal --}}
    <x-ui.modal :abierto="$confirmandoPrincipal" titulo="Cambiar moneda principal" cerrar="cancelarPrincipal">
        <x-ui.aviso tipo="advertencia">
            Al cambiar la moneda principal se convertirán todos los costos y precios actuales de Productos y los importes operativos de Stock.
            Los datos históricos no serán modificados. ¿Desea continuar?
        </x-ui.aviso>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarPrincipal">Cancelar</x-ui.boton>
            <x-ui.boton wire:click="confirmarPrincipal" accion="confirmarPrincipal">Continuar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
</div>
