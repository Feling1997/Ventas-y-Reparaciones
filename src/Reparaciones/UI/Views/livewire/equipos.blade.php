{{-- Equipos de Reparaciones (UI-023). Listado paginado (5 a 25 filas, 10 de entrada) y alta/edición en modal, sin JavaScript propio. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    $control = 'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-marca-600';
@endphp
<div>
    <x-ui.tarjeta>

        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Marca o modelo" /></div>
            <div class="w-40"><x-ui.campo etiqueta="Marca" nombre="marca" tipo="search" wire:model.live.debounce.300ms="marca" autocomplete="off" /></div>
            <div class="w-40"><x-ui.campo etiqueta="Modelo" nombre="modelo" tipo="search" wire:model.live.debounce.300ms="modelo" autocomplete="off" /></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto pb-1 text-sm text-slate-600">Equipos <strong class="text-slate-900">{{ $total }}</strong></p>
            <div class="flex flex-wrap items-end gap-2">
                <x-ui.boton wire:click="nuevo" accion="nuevo">Nuevo equipo</x-ui.boton>
                <a href="{{ route('reparaciones.index') }}" wire:navigate class="{{ $enlace }}">Reparaciones</a>
            </div>
        </div>

        <x-ui.tabla titulo="Equipos" por-letra>
            <x-slot:encabezado>
                @foreach (['id' => 'ID', 'marca' => 'Marca', 'modelo' => 'Modelo', 'serie' => 'Serie', 'contacto' => 'Contacto'] as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($equipos as $equipo)
                @php $id = (int) $equipo['id']; @endphp
                <tr wire:key="equipo-{{ $id }}">
                    <td>{{ PresentacionVisual::identificador($id) }}</td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $equipo['marca'] }}">{{ $equipo['marca'] }}</span></td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $equipo['modelo'] }}">{{ $equipo['modelo'] }}</span></td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $equipo['serie'] }}">{{ $equipo['serie'] }}</span></td>
                    <td>{{ $equipo['contacto_id'] }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-ui.boton data-abrir wire:click="editar({{ $id }})" accion="editar({{ $id }})">Editar</x-ui.boton>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-slate-500">No se encontraron equipos.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>

    <x-ui.formulario :abierto="$panelAbierto" :titulo="$editandoId === null ? 'Nuevo equipo' : 'Editar equipo'" cerrar="cerrar" ancho="max-w-4xl">
        <form wire:submit="guardar" id="form-equipo" class="space-y-3">
            <div class="flex flex-wrap items-start gap-3">
                <div class="w-32"><x-ui.campo etiqueta="ID contacto" obligatorio nombre="formulario.contacto_id" tipo="number" min="1" wire:model="formulario.contacto_id" autofocus /></div>
                <div class="w-40"><x-ui.campo etiqueta="Tipo" nombre="formulario.tipo" wire:model="formulario.tipo" autocomplete="off" /></div>
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Marca" nombre="formulario.marca" wire:model="formulario.marca" autocomplete="off" /></div>
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Modelo" nombre="formulario.modelo" wire:model="formulario.modelo" autocomplete="off" /></div>
                <div class="w-40"><x-ui.campo etiqueta="Serie" nombre="formulario.serie" wire:model="formulario.serie" autocomplete="off" /></div>
            </div>
            <div>
                <label for="campo-observaciones-equipo" class="mb-1 block text-sm font-medium text-slate-800">Observaciones</label>
                <textarea id="campo-observaciones-equipo" wire:model="formulario.observaciones" rows="2" class="{{ $control }}"></textarea>
            </div>
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrar">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-equipo" accion="guardar">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>
</div>
