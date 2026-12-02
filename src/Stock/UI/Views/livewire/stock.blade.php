{{-- Stock (UI-022). Listado paginado (5 a 25 filas, 10 de entrada), alta, edición, ajuste y alertas en modales, sin JavaScript propio. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $columnas = ['id' => 'ID', 'nombre' => 'Nombre', 'unidad' => 'Unidad'];
    $columnas += $stockGeneral ? ['tipo' => 'Tipo'] : [];
    $columnas += ['costo' => 'Costo', 'cantidad' => 'Actual', 'minimo' => 'Mínimo', 'activo' => 'Activo'];
    $chip = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset';
@endphp
<div>
    <x-ui.titulo-pantalla>{{ $panelAbierto && $editandoId === null ? 'Nuevo stock' : 'Stock' }}</x-ui.titulo-pantalla>
    @unless ($panelAbierto && $editandoId === null)
    <x-ui.tarjeta>
        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Nombre o ID" /></div>
            <div class="w-36"><x-ui.campo :etiqueta="$stockGeneral ? 'Tipo' : 'Alertas'" nombre="tipo" tipo="select" wire:model.live="tipo">
                <option value="">Todos</option>
                @if ($stockGeneral)
                    <option value="asociado">Asociado</option>
                    <option value="unico">Único</option>
                @endif
                <option value="alertas">Alertas</option>
            </x-ui.campo></div>
            <div class="w-32"><x-ui.campo etiqueta="Estado" nombre="activo" tipo="select" wire:model.live="activo">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </x-ui.campo></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto flex flex-wrap items-center gap-3 pb-1 text-sm text-slate-600">
                <span>Ítems <strong class="text-slate-900">{{ $total }}</strong></span>
                <button type="button" wire:click="abrirAlertas" class="rounded-md px-1 hover:bg-slate-100">Alertas <strong class="text-advertencia-800">{{ $resumen['total'] ?? 0 }}</strong></button>
                <span>Pendientes <strong class="text-slate-900">{{ $resumen['pendientes'] ?? 0 }}</strong></span>
                <span>Activos <strong class="text-slate-900">{{ $resumen['activos'] ?? 0 }}</strong></span>
            </p>
            <div class="flex flex-wrap items-end gap-2">
                @if ($puede['crear'])
                <x-ui.boton wire:click="nuevo" accion="nuevo">Nuevo stock</x-ui.boton>
                @endif
            </div>
        </div>

        <x-ui.tabla titulo="Stock" por-letra>
            <x-slot:encabezado>
                @foreach ($columnas as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($stocks as $stock)
                @php
                    $id = (int) $stock->id();
                    $bajo = $stock->stockMinimo() > 0 && $stock->cantidad() <= $stock->stockMinimo();
                @endphp
                <tr wire:key="stock-{{ $id }}">
                    <td>{{ PresentacionVisual::identificador($id) }}</td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $stock->nombre() }}">{{ $stock->nombre() }}</span></td>
                    <td class="whitespace-nowrap">{{ PresentacionVisual::unidad($stock->unidad()) }}</td>
                    @if ($stockGeneral)
                        <td>
                            @if ($stock->esGeneral())
                                <span class="{{ $chip }} bg-slate-50 text-slate-700 ring-slate-200">Asociado</span>
                            @else
                                <span class="{{ $chip }} bg-marca-50 text-marca-700 ring-marca-200">Único</span>
                            @endif
                        </td>
                    @endif
                    <td class="whitespace-nowrap">{{ $detalles[$id]['costo'] ?? '' }}</td>
                    <td @class(['whitespace-nowrap', 'font-medium text-peligro-700' => $bajo])>{{ PresentacionVisual::decimal((string) $stock->cantidad()) }}</td>
                    <td class="whitespace-nowrap">{{ PresentacionVisual::decimal((string) $stock->stockMinimo()) }}</td>
                    <td>
                        <button type="button" role="switch" aria-checked="{{ $stock->activo() ? 'true' : 'false' }}"
                            aria-label="Cambiar estado de {{ $stock->nombre() }}"
                            wire:click="alternarActivo({{ $id }})" wire:loading.attr="disabled" wire:target="alternarActivo({{ $id }})"
                            @disabled(! $puede['editar'])
                            @class(['relative inline-flex h-5 w-9 items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-60', 'bg-marca-600' => $stock->activo(), 'bg-slate-300' => ! $stock->activo()])>
                            <span @class(['inline-block size-4 rounded-full bg-white shadow transition', 'translate-x-4.5' => $stock->activo(), 'translate-x-0.5' => ! $stock->activo()])></span>
                        </button>
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($puede['editar'])
                            <x-ui.boton data-abrir wire:click="editar({{ $id }})" accion="editar({{ $id }})">Editar</x-ui.boton>
                        @endif
                        @if ($puede['movimientos'])
                            <x-ui.boton variante="secundario" wire:click="abrirAjuste({{ $id }})" accion="abrirAjuste({{ $id }})">Ajustar</x-ui.boton>
                        @endif
                        @if ($puede['eliminar'] && ($detalles[$id]['puede_eliminar'] ?? false))
                            <x-ui.boton variante="peligro" wire:click="pedirEliminar({{ $id }})">Eliminar</x-ui.boton>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columnas) + 1 }}" class="text-center text-slate-500">No se encontró stock.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>
    @endunless

    <x-ui.formulario :abierto="$panelAbierto" :en-pagina="$editandoId === null" :titulo="$editandoId === null ? 'Nuevo stock' : 'Editar stock'" cerrar="cerrar" ancho="max-w-3xl">
        <form wire:submit="guardar" id="form-stock" class="space-y-3">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Nombre" nombre="formulario.nombre" wire:model="formulario.nombre" autocomplete="off" obligatorio autofocus /></div>
                <div class="w-36"><x-ui.campo etiqueta="Unidad" nombre="formulario.unidad" tipo="select" wire:model="formulario.unidad">
                    @foreach ($unidades as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </x-ui.campo></div>
                @if ($editandoId === null)
                    <div class="w-32"><x-ui.campo etiqueta="Cantidad inicial" nombre="formulario.cantidad" tipo="number" step="0.001" min="0" wire:model="formulario.cantidad" /></div>
                @else
                    <p class="pb-2 text-sm text-slate-600">Cantidad actual <strong class="text-slate-900">{{ PresentacionVisual::decimal($formulario['cantidad'] ?? '0') }}</strong></p>
                @endif
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <div class="w-36"><x-ui.campo etiqueta="Precio costo" obligatorio nombre="formulario.precio_costo" tipo="number" step="0.001" wire:model="formulario.precio_costo" /></div>
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Moneda" nombre="formulario.moneda_costo" tipo="select" wire:model="formulario.moneda_costo">
                    @foreach ($monedas as $moneda)
                        <option value="{{ $moneda['codigo'] }}">{{ $moneda['codigo'] }} - {{ $moneda['nombre'] }} ({{ $moneda['simbolo'] }})</option>
                    @endforeach
                </x-ui.campo></div>
                <div class="w-32"><x-ui.campo etiqueta="Stock mínimo" nombre="formulario.stock_minimo" tipo="number" step="0.001" wire:model="formulario.stock_minimo" /></div>
                <div class="w-32"><x-ui.campo etiqueta="Stock máximo" nombre="formulario.stock_maximo" tipo="number" step="0.001" wire:model="formulario.stock_maximo" /></div>
            </div>
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrar">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-stock" accion="guardar">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>

    <x-ui.formulario :abierto="$ajuste !== null" titulo="Ajustar stock" cerrar="cerrarAjuste" ancho="max-w-2xl">
        @if ($ajuste !== null)
            <p class="mb-3 flex min-w-0 flex-wrap gap-x-4 gap-y-1">
                <span class="min-w-0 truncate" title="{{ $ajuste['nombre'] }}"><strong class="text-slate-900">{{ $ajuste['nombre'] }}</strong></span>
                <span>Actual <strong class="text-slate-900">{{ PresentacionVisual::decimal((string) $ajuste['cantidad']) }} {{ PresentacionVisual::unidad($ajuste['unidad']) }}</strong></span>
            </p>
            <form wire:submit="ajustar" id="form-ajuste" class="flex flex-wrap items-end gap-3">
                <div class="w-56"><x-ui.campo etiqueta="Cantidad (+ suma, − resta)" nombre="ajusteCantidad" tipo="number" step="0.001" wire:model="ajusteCantidad" obligatorio autofocus /></div>
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Observación" nombre="ajusteMotivo" wire:model="ajusteMotivo" autocomplete="off" /></div>
            </form>
        @endif
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarAjuste">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-ajuste" accion="ajustar">Ajustar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>

    <x-ui.modal :abierto="$alertasAbiertas" titulo="Alertas de stock" cerrar="cerrarAlertas" ancho="max-w-2xl">
        <ul class="divide-y divide-slate-100">
            @forelse ($alertas as $alerta)
                <li wire:key="alerta-{{ $alerta['id_producto'] }}" class="flex min-w-0 items-center gap-3 py-2">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-slate-900" title="{{ $alerta['producto'] ?: $alerta['nombre'] }}">{{ $alerta['producto'] ?: $alerta['nombre'] }}</p>
                        <p class="text-xs text-slate-500">
                            Actual {{ PresentacionVisual::decimal((string) $alerta['cantidad']) }} {{ PresentacionVisual::unidad($alerta['unidad']) }}
                            · Mínimo {{ PresentacionVisual::decimal((string) $alerta['minimo']) }}
                            @if ($alerta['fecha'] !== '') · {{ $alerta['fecha'] }} @endif
                        </p>
                    </div>
                    @if ($alerta['pendiente'])
                        <span class="{{ $chip }} bg-advertencia-50 text-advertencia-800 ring-advertencia-200">Pendiente</span>
                        <x-ui.boton variante="secundario" wire:click="marcarLeida({{ (int) $alerta['id_producto'] }})" accion="marcarLeida({{ (int) $alerta['id_producto'] }})">Leída</x-ui.boton>
                    @else
                        <span class="{{ $chip }} bg-exito-50 text-exito-800 ring-exito-200">Leída</span>
                    @endif
                </li>
            @empty
                <li class="py-2 text-slate-500">No hay alertas de stock.</li>
            @endforelse
        </ul>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarAlertas">Cerrar</x-ui.boton>
            <x-ui.boton wire:click="marcarTodas" accion="marcarTodas" :disabled="($resumen['pendientes'] ?? 0) === 0">Marcar todas como leídas</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    <x-ui.modal :abierto="$confirmacion !== null" titulo="Confirmar" cerrar="cancelarConfirmacion">
        {{ $confirmacion['mensaje'] ?? '' }}
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="responder(false)" accion="responder(false)">{{ $confirmacion['no'] ?? 'Cancelar' }}</x-ui.boton>
            <x-ui.boton :variante="($confirmacion['accion'] ?? '') === 'eliminar' ? 'peligro' : 'primario'" wire:click="responder(true)" accion="responder(true)">{{ $confirmacion['si'] ?? 'Aceptar' }}</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
</div>
