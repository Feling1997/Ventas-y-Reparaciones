{{-- Clientes comerciales (UI-010). Listado paginado de a 25. --}}
<div>
    <x-ui.tarjeta titulo="Clientes comerciales">
        <x-slot:acciones>
            <a href="{{ url('/exportaciones') }}" class="inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]">Exportar</a>
            @if ($puede['crear'])
                <x-ui.boton wire:click="nuevo" accion="nuevo">Nuevo cliente</x-ui.boton>
            @endif
        </x-slot:acciones>
        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Nombre, documento, teléfono o email" /></div>
            <div class="w-36"><x-ui.campo etiqueta="Estado" nombre="estado" tipo="select" wire:model.live="estado">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </x-ui.campo></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto flex gap-3 pb-1 text-sm text-slate-600">
                <span>Total <strong class="text-slate-900">{{ $resumen['total'] }}</strong></span>
                <span>Activos <strong class="text-slate-900">{{ $resumen['activos'] }}</strong></span>
                <span>Inactivos <strong class="text-slate-900">{{ $resumen['inactivos'] }}</strong></span>
            </p>
        </div>

        <x-ui.tabla titulo="Clientes">
            <x-slot:encabezado>
                @foreach (['cliente' => 'Cliente', 'documento' => 'Documento', 'contacto' => 'Contacto', 'ubicacion' => 'Ubicación', 'lista' => 'Lista', 'condicion' => 'Condición', 'estado' => 'Estado'] as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($clientes as $cliente)
                <tr wire:key="cliente-{{ $cliente['id'] }}">
                    <td>
                        <span class="font-medium">{{ $cliente['nombre_completo'] ?: $cliente['razon_social'] }}</span>
                        @if ($cliente['es_sistema'])
                            <span class="block text-xs text-marca-700">Cliente del sistema</span>
                        @elseif ($cliente['razon_social'])
                            <span class="block text-xs text-slate-500">{{ $cliente['razon_social'] }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::documento($cliente['tipo_documento'], $cliente['numero_documento']) }}</td>
                    <td>{{ $cliente['telefono'] ?: $cliente['celular'] }}<span class="block text-xs text-slate-500">{{ $cliente['email'] }}</span></td>
                    <td>{{ collect([$cliente['direccion'], $cliente['ciudad'], $cliente['provincia']])->filter()->implode(', ') }}</td>
                    <td>{{ $cliente['lista_precio'] ?: 'Sin asignar' }}</td>
                    <td>{{ $cliente['condicion_comercial'] }}</td>
                    <td>
                        <button type="button" role="switch" aria-checked="{{ $cliente['activo'] ? 'true' : 'false' }}"
                            aria-label="Cambiar estado de {{ $cliente['nombre_completo'] ?: 'cliente' }}"
                            wire:click="alternarActivo({{ $cliente['id'] }})" wire:loading.attr="disabled" wire:target="alternarActivo({{ $cliente['id'] }})"
                            @disabled($cliente['es_sistema'] || ! $puede['editar'])
                            @class(['relative inline-flex h-5 w-9 items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-60', 'bg-marca-600' => $cliente['activo'], 'bg-slate-300' => ! $cliente['activo']])>
                            <span @class(['inline-block size-4 rounded-full bg-white shadow transition', 'translate-x-4.5' => $cliente['activo'], 'translate-x-0.5' => ! $cliente['activo']])></span>
                        </button>
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($puede['editar'] && ! $cliente['es_sistema'])
                            <x-ui.boton wire:click="editar({{ $cliente['id'] }})" accion="editar({{ $cliente['id'] }})">Editar</x-ui.boton>
                        @endif
                        @if ($puede['eliminar'] && $cliente['puede_eliminar'])
                            <x-ui.boton variante="peligro" wire:click="pedirEliminar({{ $cliente['id'] }})">Eliminar</x-ui.boton>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-slate-500">No se encontraron clientes.</td></tr>
            @endforelse
        </x-ui.tabla>

        @if ($paginas > 1)
            <nav class="mt-3 flex items-center justify-end gap-2 text-sm text-slate-600" aria-label="Paginación">
                <x-ui.boton variante="secundario" wire:click="previousPage" :disabled="$pagina <= 1">Anterior</x-ui.boton>
                <span>Página {{ $pagina }} de {{ $paginas }}</span>
                <x-ui.boton variante="secundario" wire:click="nextPage" :disabled="$pagina >= $paginas">Siguiente</x-ui.boton>
            </nav>
        @endif
    </x-ui.tarjeta>

    <x-ui.modal :abierto="$panelAbierto" :titulo="$editandoId === null ? 'Nuevo cliente' : 'Editar cliente'" cerrar="cerrar" ancho="max-w-3xl">
        <form wire:submit="guardar" id="form-cliente" class="grid gap-4 sm:grid-cols-2">
            <x-ui.campo etiqueta="Nombre completo (*)" nombre="formulario.nombre_completo" wire:model="formulario.nombre_completo" required />
            <x-ui.campo etiqueta="Razón social (opcional)" nombre="formulario.razon_social" wire:model="formulario.razon_social" />
            <x-ui.campo etiqueta="Tipo de documento (*)" nombre="formulario.tipo_documento" tipo="select" wire:model="formulario.tipo_documento">
                <option value="DNI">DNI</option>
                <option value="CUIT">CUIT</option>
            </x-ui.campo>
            <x-ui.campo etiqueta="Número de documento (*)" nombre="formulario.numero_documento" wire:model="formulario.numero_documento" required />
            <x-ui.campo etiqueta="Teléfono (opcional)" nombre="formulario.telefono" wire:model="formulario.telefono" />
            <x-ui.campo etiqueta="Email (opcional)" nombre="formulario.email" tipo="email" wire:model="formulario.email" />
            <div class="sm:col-span-2"><x-ui.campo etiqueta="Dirección (opcional)" nombre="formulario.direccion" wire:model="formulario.direccion" /></div>
            <x-ui.campo etiqueta="Ciudad (opcional)" nombre="formulario.ciudad" wire:model="formulario.ciudad" />
            <x-ui.campo etiqueta="Provincia (opcional)" nombre="formulario.provincia" wire:model="formulario.provincia" />
            <x-ui.campo etiqueta="Código postal (opcional)" nombre="formulario.codigo_postal" wire:model="formulario.codigo_postal" />
            <x-ui.campo etiqueta="Lista de precios (opcional)" nombre="formulario.id_lista_precio" tipo="select" wire:model="formulario.id_lista_precio">
                <option value="">Seleccionar</option>
                @foreach ($listasPrecios as $lista)
                    <option value="{{ $lista['id'] }}">{{ $lista['nombre'] }}</option>
                @endforeach
            </x-ui.campo>
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrar">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-cliente" accion="guardar">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    <x-ui.modal :abierto="$confirmandoEliminarId !== null" titulo="Eliminar cliente" cerrar="cancelarEliminar">
        ¿Eliminar este cliente comercial? Esta acción no se puede deshacer.
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarEliminar">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" wire:click="eliminar" accion="eliminar">Eliminar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
</div>
