{{-- Productos (UI-021). Listado paginado (5 a 25 filas, 10 de entrada), alta y edición en modal, sin JavaScript propio. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $columnas = ['id' => 'ID', 'codigo' => 'Código', 'nombre' => 'Nombre', 'costo_principal' => 'Costo'];
    $columnas += $listasHabilitadas ? ['precios' => 'Precio'] : [];
    $columnas += ['stock' => 'Stock'];
    $columnas += $stockGeneral ? ['tipo' => 'Tipo'] : [];
    $columnas += ['activo' => 'Activo'];
    $chip = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset';
@endphp
<div>
    <x-ui.titulo-pantalla>{{ $panelAbierto && $editandoId === null ? 'Nuevo producto' : 'Productos' }}</x-ui.titulo-pantalla>
    @unless ($panelAbierto && $editandoId === null)
    <x-ui.tarjeta>
        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Nombre o código" /></div>
            <div class="w-36"><x-ui.campo etiqueta="Código" nombre="codigo" tipo="search" wire:model.live.debounce.300ms="codigo" autocomplete="off" /></div>
            <div class="w-32"><x-ui.campo etiqueta="Stock" nombre="stock" tipo="select" wire:model.live="stock">
                <option value="">Todos</option>
                <option value="sin_stock">Sin stock</option>
                <option value="con_stock">Con stock</option>
            </x-ui.campo></div>
            <div class="w-32"><x-ui.campo etiqueta="Estado" nombre="activo" tipo="select" wire:model.live="activo">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </x-ui.campo></div>
            @if ($listasHabilitadas && $listas !== [])
                <div class="w-40"><x-ui.campo etiqueta="Lista" nombre="lista" tipo="select" wire:change="$set('lista', $event.target.value)">
                    @foreach ($listas as $item)
                        <option value="{{ $item['id'] }}" @selected($item['id'] === $idLista)>{{ $item['nombre'] }}</option>
                    @endforeach
                </x-ui.campo></div>
            @endif
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto flex flex-wrap gap-3 pb-1 text-sm text-slate-600">
                <span>Total <strong class="text-slate-900">{{ $resumen['total'] }}</strong></span>
                <span>Sin stock <strong class="text-slate-900">{{ $resumen['sin_stock'] }}</strong></span>
                <span>Con alertas <strong class="text-slate-900">{{ $resumen['alertas'] }}</strong></span>
                <span>Inactivos <strong class="text-slate-900">{{ $resumen['inactivos'] }}</strong></span>
            </p>
            <div class="flex flex-wrap items-end gap-2">
                @if ($puede['crear'])
                <x-ui.boton wire:click="nuevo" accion="nuevo">Nuevo producto</x-ui.boton>
                @endif
            </div>
        </div>

        <x-ui.tabla titulo="Productos" por-letra>
            <x-slot:encabezado>
                @foreach ($columnas as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($productos as $producto)
                @php
                    $precioLista = collect($producto['listas_producto'] ?? [])->firstWhere('id', $idLista);
                    $precioTexto = (string) ($precioLista['precio'] ?? '');
                    $sinPrecio = $precioTexto === '' || str_contains(strtoupper($precioTexto), 'SIN PRECIO');
                    $estaActivo = (bool) ($producto['activo'] ?? true);
                @endphp
                <tr wire:key="producto-{{ $producto['id'] }}">
                    <td>{{ PresentacionVisual::identificador($producto['id'] ?? null) }}</td>
                    <td class="whitespace-nowrap">{{ $producto['cod_barras'] ?? '' }}</td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $producto['nombre'] ?? '' }}">{{ $producto['nombre'] ?? '' }}</span></td>
                    <td class="whitespace-nowrap">{{ $producto['costo_principal_formateado'] ?? '' }}</td>
                    @if ($listasHabilitadas)
                        <td class="whitespace-nowrap {{ $sinPrecio ? 'text-xs text-slate-400' : '' }}">{{ $sinPrecio ? 'Sin precio' : $precioTexto }}</td>
                    @endif
                    <td class="whitespace-nowrap">{{ PresentacionVisual::decimal((string) ($producto['stock_cantidad'] ?? 0)) }} {{ PresentacionVisual::unidad($producto['stock_unidad'] ?? '') }}</td>
                    @if ($stockGeneral)
                        <td>
                            @if (($producto['tipo_stock_etiqueta'] ?? '') === 'Asociado')
                                <span class="{{ $chip }} bg-slate-50 text-slate-700 ring-slate-200">Asociado</span>
                            @else
                                <span class="{{ $chip }} bg-marca-50 text-marca-700 ring-marca-200">Único</span>
                            @endif
                        </td>
                    @endif
                    <td>
                        <button type="button" role="switch" aria-checked="{{ $estaActivo ? 'true' : 'false' }}"
                            aria-label="Cambiar estado de {{ $producto['nombre'] ?? 'producto' }}"
                            wire:click="alternarActivo({{ (int) $producto['id'] }})" wire:loading.attr="disabled" wire:target="alternarActivo({{ (int) $producto['id'] }})"
                            @disabled(! $puede['editar'])
                            @class(['relative inline-flex h-5 w-9 items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-60', 'bg-marca-600' => $estaActivo, 'bg-slate-300' => ! $estaActivo])>
                            <span @class(['inline-block size-4 rounded-full bg-white shadow transition', 'translate-x-4.5' => $estaActivo, 'translate-x-0.5' => ! $estaActivo])></span>
                        </button>
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($puede['editar'])
                            <x-ui.boton data-abrir wire:click="editar({{ (int) $producto['id'] }})" accion="editar({{ (int) $producto['id'] }})">Editar</x-ui.boton>
                        @endif
                        @if ($puede['eliminar'] && ($producto['puede_eliminar'] ?? false) === true)
                            <x-ui.boton variante="peligro" wire:click="pedirEliminar({{ (int) $producto['id'] }})">Eliminar</x-ui.boton>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columnas) + 1 }}" class="text-center text-slate-500">No se encontraron productos.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>
    @endunless

    <x-ui.formulario :abierto="$panelAbierto" :en-pagina="$editandoId === null" :titulo="$editandoId === null ? 'Nuevo producto' : 'Editar producto'" cerrar="cerrar" ancho="max-w-4xl">
        <form wire:submit="guardar" id="form-producto" class="space-y-3">
            <div class="flex flex-wrap items-end gap-3">
                <div class="w-48"><x-ui.campo etiqueta="Código de barras" obligatorio autofocus nombre="formulario.codigo_barras" wire:model.blur="formulario.codigo_barras" autocomplete="off" :error="$errorCodigo !== '' ? $errorCodigo : null" /></div>
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Descripción" obligatorio nombre="formulario.nombre" wire:model="formulario.nombre" autocomplete="off" /></div>
            </div>

            @if ($stockGeneral)
                <fieldset class="flex flex-wrap items-center gap-2">
                    <legend class="sr-only">Tipo de stock</legend>
                    <span class="text-sm font-medium text-slate-800">Tipo de stock</span>
                    @foreach (['general' => 'Stock general', 'unico' => 'Stock único'] as $valor => $etiqueta)
                        <label @class(['inline-flex cursor-pointer items-center gap-2 rounded-md border px-2.5 py-1 text-sm', 'border-marca-600 bg-marca-50 text-marca-700' => ($formulario['tipo_stock_producto'] ?? '') === $valor, 'border-slate-300 text-slate-700' => ($formulario['tipo_stock_producto'] ?? '') !== $valor])>
                            <input type="radio" class="size-3.5" value="{{ $valor }}" wire:model.live="formulario.tipo_stock_producto"> {{ $etiqueta }}
                        </label>
                    @endforeach
                    @error('formulario.tipo_stock_producto')<span class="text-xs font-medium text-peligro-700">{{ $message }}</span>@enderror
                </fieldset>
            @endif

            <div class="flex flex-wrap items-end gap-3">
                @if ($tipoGeneral)
                    <div class="relative min-w-48 flex-1">
                        <x-ui.campo etiqueta="Stock asociado" nombre="buscarStock" tipo="search" wire:model.live.debounce.200ms="buscarStock" autocomplete="off" placeholder="Buscar stock general" />
                        @if (($formulario['id_stock'] ?? '') === '' && trim($buscarStock) !== '')
                            <ul class="absolute inset-x-0 z-10 mt-1 max-h-60 overflow-y-auto rounded-lg bg-white p-1 shadow-lg ring-1 ring-slate-200">
                                @forelse ($stocks as $item)
                                    <li wire:key="stock-{{ $item['id'] }}">
                                        <button type="button" wire:click="elegirStock({{ $item['id'] }})" class="flex w-full min-w-0 items-center justify-between gap-2 rounded-md px-2 py-1 text-left text-sm hover:bg-marca-50">
                                            <span class="truncate" title="{{ $item['nombre'] }}">{{ $item['nombre'] }}</span>
                                            <span class="shrink-0 text-xs text-slate-500">{{ PresentacionVisual::decimal((string) $item['cantidad']) }} {{ PresentacionVisual::unidad($item['unidad']) }}</span>
                                        </button>
                                    </li>
                                @empty
                                    <li class="px-2 py-1 text-xs text-slate-500">Sin stocks generales.</li>
                                @endforelse
                            </ul>
                        @endif
                    </div>
                    <div class="w-32"><x-ui.campo etiqueta="Factor" obligatorio nombre="formulario.factor_conversion" tipo="number" min="0.0001" step="0.0001" wire:model.live.debounce.400ms="formulario.factor_conversion" /></div>
                @else
                    <div class="w-36"><x-ui.campo etiqueta="Costo" obligatorio nombre="formulario.precio_costo" tipo="number" min="0.001" step="0.001" wire:model.live.debounce.400ms="formulario.precio_costo" /></div>
                    <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Moneda" obligatorio nombre="formulario.moneda_costo" tipo="select" wire:model.live="formulario.moneda_costo">
                        @foreach ($monedas as $moneda)
                            <option value="{{ $moneda['codigo'] }}">{{ $moneda['codigo'] }} - {{ $moneda['nombre'] }} ({{ $moneda['simbolo'] }})</option>
                        @endforeach
                    </x-ui.campo></div>
                @endif
                <p class="pb-2 text-sm text-slate-600">Costo del producto <strong class="text-slate-900">{{ $previa['costo'] }}</strong></p>
            </div>

            @if ($listasHabilitadas && $listas !== [])
                <fieldset class="grid gap-2 border-t border-slate-200 pt-3 sm:grid-cols-3 xl:grid-cols-5">
                    <legend class="sr-only">Listas de precios</legend>
                    @foreach ($listas as $item)
                        <div wire:key="lista-{{ $item['id'] }}" class="flex min-w-0 items-end gap-2 rounded-lg p-2 ring-1 ring-slate-200">
                            <div class="w-32 shrink-0"><x-ui.campo :etiqueta="'% ' . $item['nombre']" :nombre="'porcentajes.' . $item['id']" tipo="number" min="-100" step="any" wire:model.live.debounce.400ms="porcentajes.{{ $item['id'] }}" /></div>
                            <p class="min-w-0 pb-2 text-sm"><span class="block truncate font-medium text-slate-900" title="{{ $previa['listas'][$item['id']] ?? '' }}">{{ $previa['listas'][$item['id']] ?? '' }}</span></p>
                        </div>
                    @endforeach
                </fieldset>
            @endif
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrar">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-producto" accion="guardar">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>

    <x-ui.modal :abierto="$confirmandoEliminarId !== null" titulo="Eliminar producto" cerrar="cancelarEliminar">
        ¿Eliminar este producto?
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarEliminar">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" wire:click="eliminar" accion="eliminar">Eliminar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
</div>
