{{-- Reparaciones › Datos del negocio (UI-023; UI-031): imagen, formato, datos que se imprimen, horarios y pie del ticket.
     «Usar datos de Ventas» aparece solo con Ventas instalado y con datos cargados. --}}
@php
    use Ventas\Reparaciones\UI\Livewire\Configuracion as Pantalla;
    $base = 'rounded-lg border-0 bg-white px-3 py-1.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-marca-600';
    $control = 'block w-full ' . $base;
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
@endphp
<div>
    <form wire:submit="guardar">
        <x-ui.error-general style="flex-basis: 100%; grid-column: 1 / -1" />
        <x-ui.tarjeta>

            <div class="mb-4 flex flex-wrap items-end gap-3">
                <div class="flex h-16 w-36 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-dashed border-slate-300 bg-slate-50">
                    @if ($vistaPrevia !== '')
                        <img src="{{ $vistaPrevia }}" alt="Vista previa del encabezado" @class(['max-h-16 w-full object-contain', 'grayscale contrast-150 brightness-105' => $monocromatica])>
                    @else
                        <span class="text-xs text-slate-500">Sin imagen</span>
                    @endif
                </div>
                <label class="inline-flex cursor-pointer items-center rounded-md border border-marca-600 focus-within:ring-2 focus-within:ring-marca-600 px-2.5 py-1 text-[13px] leading-5 text-marca-600 hover:bg-marca-600 hover:text-white">
                    <span wire:loading.remove wire:target="imagen">{{ $vistaPrevia !== '' ? 'Cambiar imagen' : 'Subir imagen' }}</span>
                    <span wire:loading wire:target="imagen">Subiendo…</span>
                    <input type="file" wire:model="imagen" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                @if ($vistaPrevia !== '')
                    <x-ui.boton variante="peligro" wire:click="quitarImagen">Quitar imagen</x-ui.boton>
                @endif
                <div class="pb-1"><x-ui.interruptor etiqueta="Monocromático" wire:model.live="monocromatica" /></div>
                <div class="w-48"><x-ui.campo etiqueta="Formato" nombre="formato" tipo="select" wire:model="formato">
                    @foreach (Pantalla::FORMATOS as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.campo></div>
                <div class="ms-auto flex flex-wrap items-end gap-2">
                    @if ($hayDatosVentas)
                    <x-ui.boton variante="contorno" wire:click="usarDatosVentas" accion="usarDatosVentas">Usar datos de Ventas</x-ui.boton>
                    @endif
                    <a href="{{ route('reparaciones.index') }}" wire:navigate class="{{ $enlace }}">Volver</a>
                    <x-ui.boton tipo="submit" accion="guardar">Guardar</x-ui.boton>
                </div>
            </div>
            @error('imagen') <p class="-mt-2 mb-3 text-xs font-medium text-peligro-700">{{ $message }}</p> @enderror

            <h3 class="mb-2 text-sm font-semibold text-slate-900">Datos impresos</h3>
            <div class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach (Pantalla::CAMPOS as $clave => [$etiqueta, $tipo, $ejemplo])
                    <div wire:key="campo-{{ $clave }}" class="min-w-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                        <div class="flex items-center justify-between gap-2">
                            <label for="campo-{{ $clave }}" class="truncate text-xs font-semibold text-slate-700">{{ $etiqueta }}</label>
                            <input type="checkbox" role="switch" wire:model.live="imprimir.{{ $clave }}" aria-label="Imprimir {{ $etiqueta }}"
                                class="size-4 rounded border-slate-300 text-marca-600 focus:ring-marca-600">
                        </div>
                        @if ($imprimir[$clave] ?? false)
                            <input id="campo-{{ $clave }}" type="{{ $tipo }}" wire:model="campos.{{ $clave }}" placeholder="{{ $ejemplo }}" class="mt-1 {{ $control }}">
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="grid gap-4 xl:grid-cols-2">
                <div class="min-w-0">
                    <div class="mb-2 flex flex-wrap items-center gap-3">
                        <h3 class="text-sm font-semibold text-slate-900">Horarios</h3>
                        <x-ui.boton variante="contorno" wire:click="agregarHorario">Agregar horario</x-ui.boton>
                    </div>
                    <div class="space-y-2">
                        @forelse ($horarios as $indice => $horario)
                            <div wire:key="horario-{{ $indice }}" class="flex flex-wrap items-center gap-2">
                                <select wire:model="horarios.{{ $indice }}.dias" aria-label="Días del horario {{ $indice + 1 }}" class="w-48 {{ $base }}">
                                    @foreach (Pantalla::DIAS as $dia)
                                        <option value="{{ $dia }}">{{ $dia }}</option>
                                    @endforeach
                                </select>
                                <input type="time" step="60" wire:model="horarios.{{ $indice }}.desde" aria-label="Desde" class="w-32 {{ $base }}">
                                <span class="text-sm text-slate-500">a</span>
                                <input type="time" step="60" wire:model="horarios.{{ $indice }}.hasta" aria-label="Hasta" class="w-32 {{ $base }}">
                                <x-ui.boton variante="peligro" wire:click="quitarHorario({{ $indice }})">Quitar</x-ui.boton>
                                @error('horarios.' . $indice) <span class="text-xs font-medium text-peligro-700">{{ $message }}</span> @enderror
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Sin horarios configurados.</p>
                        @endforelse
                    </div>
                </div>
                <div class="min-w-0">
                    <label for="campo-pie" class="mb-2 block text-sm font-semibold text-slate-900">Pie del ticket</label>
                    <textarea id="campo-pie" wire:model="pie" rows="3" placeholder="Gracias por elegirnos." class="{{ $control }}"></textarea>
                </div>
            </div>

            @error('formato') <p class="mt-2 text-xs font-medium text-peligro-700">{{ $message }}</p> @enderror
        </x-ui.tarjeta>
    </form>
</div>
