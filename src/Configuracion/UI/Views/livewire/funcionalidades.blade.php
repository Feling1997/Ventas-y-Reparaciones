{{-- Configuración › Funcionalidades de la instalación (UI-009). --}}
<div>
    <x-ui.tarjeta titulo="Funcionalidades de la instalación">
        <x-slot:acciones>
            <x-ui.boton tipo="submit" form="form-funcionalidades" accion="guardar">Guardar cambios</x-ui.boton>
        </x-slot:acciones>
        <p class="mb-4 text-sm text-slate-600">Define qué módulos están disponibles en esta PC para todos los usuarios.</p>
        <form wire:submit="guardar" id="form-funcionalidades" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <x-ui.error-general style="flex-basis: 100%; grid-column: 1 / -1" />
            @foreach ($catalogo as $codigo => $funcionalidad)
                <div wire:key="funcionalidad-{{ $codigo }}" class="rounded-lg border border-slate-200 px-3 py-2">
                    <x-ui.interruptor :etiqueta="$funcionalidad['etiqueta']"
                        :descripcion="$funcionalidad['padre'] !== null ? 'Depende de ' . ($catalogo[$funcionalidad['padre']]['etiqueta'] ?? $funcionalidad['padre']) : null"
                        wire:model="habilitadas.{{ $codigo }}" />
                </div>
            @endforeach
        </form>
    </x-ui.tarjeta>
</div>
