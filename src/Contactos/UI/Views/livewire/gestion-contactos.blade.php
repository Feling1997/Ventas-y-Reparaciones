{{-- Contactos (UI-010). --}}
<div class="space-y-4">
    <x-ui.tarjeta>
        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Nombre, teléfono o documento (hasta 10 resultados)" /></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <div class="ms-auto flex flex-wrap items-end gap-2">
                <x-ui.boton wire:click="nuevo" accion="nuevo">Nuevo contacto</x-ui.boton>
            </div>
        </div>
        <x-ui.tabla titulo="Contactos encontrados">
            <x-slot:encabezado>
                @foreach ($columnas as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($contactos as $contacto)
                <tr wire:key="contacto-{{ $contacto['id'] }}">
                    <td>{{ $contacto['id'] }}</td>
                    <td class="font-medium">{{ trim($contacto['nombre'] . ' ' . ($contacto['apellido'] ?? '')) }}</td>
                    <td>{{ $contacto['telefono'] }}</td>
                    <td>{{ $contacto['documento'] }}</td>
                    <td>{{ $contacto['correo'] }}</td>
                    <td>{{ $contacto['direccion'] }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-ui.boton data-abrir variante="secundario" wire:click="editar({{ $contacto['id'] }})" accion="editar({{ $contacto['id'] }})">Editar</x-ui.boton>
                        <x-ui.boton variante="peligro" wire:click="pedirDesactivar({{ $contacto['id'] }})">Desactivar</x-ui.boton>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-slate-500">{{ trim($q) === '' ? 'Escribí para buscar contactos.' : 'No se encontraron contactos.' }}</td></tr>
            @endforelse
        </x-ui.tabla>
    </x-ui.tarjeta>

    <x-ui.formulario :abierto="$panelAbierto" :titulo="$editandoId === null ? 'Nuevo contacto' : 'Editar contacto'" cerrar="cerrar" ancho="max-w-4xl">
        <form wire:submit="guardar" id="form-contacto" class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
            <x-ui.campo etiqueta="Nombre" obligatorio autofocus nombre="formulario.nombre" wire:model="formulario.nombre" />
            <x-ui.campo etiqueta="Apellido" nombre="formulario.apellido" wire:model="formulario.apellido" />
            <x-ui.campo etiqueta="Teléfono" nombre="formulario.telefono" wire:model="formulario.telefono" />
            <x-ui.campo etiqueta="Documento" nombre="formulario.documento" wire:model="formulario.documento" />
            <x-ui.campo etiqueta="Correo" nombre="formulario.correo" tipo="email" wire:model="formulario.correo" />
            <x-ui.campo etiqueta="Dirección" nombre="formulario.direccion" wire:model="formulario.direccion" />
            <div class="sm:col-span-2 xl:col-span-5">
                <label for="contacto-observaciones" class="block text-sm font-medium text-slate-800">Observaciones</label>
                <textarea id="contacto-observaciones" rows="1" wire:model="formulario.observaciones" class="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-marca-600"></textarea>
            </div>
            <x-ui.campo etiqueta="Activo" nombre="formulario.activo" tipo="select" wire:model="formulario.activo">
                <option value="1">Sí</option>
                <option value="0">No</option>
            </x-ui.campo>
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrar">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-contacto" accion="guardar">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>

    <x-ui.modal :abierto="$confirmandoId !== null" titulo="Desactivar contacto" cerrar="cancelarDesactivar">
        ¿Desactivar este contacto? Dejará de aparecer en las búsquedas.
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarDesactivar">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" wire:click="desactivar" accion="desactivar">Desactivar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
</div>
