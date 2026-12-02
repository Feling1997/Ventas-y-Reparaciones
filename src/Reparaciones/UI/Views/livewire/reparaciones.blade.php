{{-- Reparaciones (UI-023; UI-028; UI-030). Listado paginado. Alta y edición con la disposición de Nueva venta (datos a la izquierda,
     confirmación a la derecha con F4/F12). Historial, detalle, entrega y eliminación en modales. Alpine solo para teclado (DEC-2026-11-30-01). --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    use Ventas\Reparaciones\UI\Livewire\Reparaciones as Pantalla;
    $nombres = Pantalla::NOMBRES_ESTADO;
    $chip = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset';
    $chips = [
        'EN_REPARACION' => 'bg-advertencia-50 text-advertencia-800 ring-advertencia-200',
        'ENTREGADO' => 'bg-exito-50 text-exito-800 ring-exito-200',
        'SIN_SOLUCION' => 'bg-peligro-50 text-peligro-700 ring-peligro-200',
    ];
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    $control = 'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-marca-600';
    $sugerencias = 'mt-1 max-h-48 overflow-y-auto rounded-lg bg-white p-1 shadow-lg ring-1 ring-slate-200';
@endphp
<div>
    <x-ui.titulo-pantalla>{{ $panelAbierto ? ($editandoId === null ? 'Nueva reparación' : 'Editar reparación Nº ' . $editandoId) : 'Reparaciones' }}</x-ui.titulo-pantalla>
    @if ($panelAbierto)
        {{-- Alta y edición con la misma disposición que Nueva venta: datos a la izquierda y, a la derecha, el panel de confirmación
             (estado, ingreso, precio, seña y saldo) con Confirmar (F4) y Cancelar (F12), cada uno con su confirmación. Esc cierra sugerencias o pide cancelar. --}}
        @php
            $precioNumero = (float) ($formulario['precio'] ?? 0);
            $senaNumero = (float) ($formulario['entrega_parcial'] ?? 0);
            $saldo = PresentacionVisual::decimal($precioNumero - $senaNumero, 2);
        @endphp
        <form wire:submit="pedirConfirmar" wire:keydown.escape="escape" autocomplete="off"
            x-on:keydown.f4.window.prevent="$wire.pedirConfirmar()"
            x-on:keydown.f12.window.prevent="$wire.pedirDescartar()"
            class="flex items-start gap-3">

            <div class="min-w-0 flex-1 space-y-3" style="min-width: 34rem">
                {{-- El título va en la barra de arriba (UI-037); acá solo quedan Historial y Ticket cuando corresponden. --}}
                @if ((int) ($formulario['contacto_id'] ?? 0) > 0 || $editandoId !== null)
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        @if ((int) ($formulario['contacto_id'] ?? 0) > 0)
                            <x-ui.boton variante="secundario" wire:click="abrirHistorial">Historial</x-ui.boton>
                        @endif
                        @if ($editandoId !== null)
                            <x-ui.boton variante="secundario" wire:click="imprimirTicket({{ $editandoId }})" accion="imprimirTicket">Ticket</x-ui.boton>
                        @endif
                    </div>
                @endif
                @if ($guardadaId !== null)
                    {{-- Al guardar una nueva se imprime sola (diálogo de Chrome) y queda lista la siguiente: este renglón permite reimprimir. --}}
                    <div class="flex flex-wrap items-center gap-2 rounded-md bg-exito-50 px-3 py-1.5 text-sm text-exito-800 ring-1 ring-exito-200" role="status">
                        <span class="font-medium">Reparación Nº {{ $guardadaId }} registrada.</span>
                        <x-ui.boton variante="secundario" wire:click="imprimirTicket({{ $guardadaId }})" accion="imprimirTicket">Reimprimir</x-ui.boton>
                        <button type="button" wire:click="cerrarGuardada" class="ms-auto rounded-md px-2 text-exito-800 hover:bg-exito-200/50" aria-label="Cerrar aviso">✕</button>
                    </div>
                @endif

                <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="relative min-w-48 flex-1">
                            <x-ui.campo etiqueta="Cliente" obligatorio nombre="formulario.cliente_nombre_completo" tipo="search" wire:model.live.debounce.300ms="formulario.cliente_nombre_completo" autocomplete="off" placeholder="Nombre, apellido o teléfono" autofocus />
                            @if ($sugerenciasClientes !== [])
                                <ul class="{{ $sugerencias }} absolute inset-x-0 z-10">
                                    @foreach ($sugerenciasClientes as $contacto)
                                        @php $nombreContacto = trim(($contacto['nombre'] ?? '') . ' ' . ($contacto['apellido'] ?? '')); @endphp
                                        <li wire:key="cliente-{{ $contacto['id'] }}" class="flex min-w-0 items-center gap-1">
                                            <button type="button" wire:click="elegirCliente({{ (int) $contacto['id'] }})" class="flex min-w-0 flex-1 items-center gap-2 rounded-md px-2 py-1 text-left hover:bg-marca-50">
                                                <span class="min-w-0 flex-1 truncate font-medium text-slate-900" title="{{ $nombreContacto }}">{{ $nombreContacto }}</span>
                                                <span class="shrink-0 text-xs text-slate-500">{{ $contacto['telefono'] ?: '-' }}</span>
                                            </button>
                                            <button type="button" wire:click="pedirOcultarContacto({{ (int) $contacto['id'] }})" class="shrink-0 rounded-md px-2 py-1 text-xs text-peligro-700 hover:bg-slate-100" title="Quitar sugerencia" aria-label="Quitar sugerencia {{ $nombreContacto }}">✕</button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        <div class="w-40"><x-ui.campo etiqueta="Teléfono" obligatorio nombre="formulario.cliente_telefono" tipo="tel" wire:model="formulario.cliente_telefono" /></div>
                        <div class="w-48">
                            <label for="campo-pin" class="mb-1 block text-sm font-medium text-slate-800">PIN</label>
                            <div class="flex gap-1">
                                <input id="campo-pin" type="{{ $verPin ? 'text' : 'password' }}" wire:model.live.debounce.300ms="formulario.pin_telefono" maxlength="120" autocomplete="new-password" spellcheck="false" class="{{ $control }} min-w-0">
                                <button type="button" wire:click="alternarPin" class="shrink-0 rounded-md px-2 text-xs text-slate-600 ring-1 ring-inset ring-slate-300 hover:bg-slate-50" aria-pressed="{{ $verPin ? 'true' : 'false' }}">{{ $verPin ? 'Ocultar' : 'Ver' }}</button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-start gap-3">
                        @foreach (['marca' => 'Marca', 'modelo' => 'Modelo'] as $campo => $etiqueta)
                            <div class="relative w-48">
                                <x-ui.campo :etiqueta="$etiqueta" obligatorio nombre="formulario.equipo_{{ $campo }}" tipo="search" wire:model.live.debounce.300ms="formulario.equipo_{{ $campo }}" autocomplete="off" />
                                @if ($sugerir === $campo && $sugerenciasEquipos !== [])
                                    <ul class="{{ $sugerencias }} absolute inset-x-0 z-10">
                                        @foreach ($sugerenciasEquipos as $equipo)
                                            @php $textoEquipo = trim(($equipo['marca'] ?: 'Sin marca') . ' ' . ($equipo['modelo'] ?? '')); @endphp
                                            <li wire:key="equipo-{{ $campo }}-{{ $equipo['id'] }}">
                                                <button type="button" wire:click="elegirEquipo({{ (int) $equipo['id'] }})" class="block w-full truncate rounded-md px-2 py-1 text-left hover:bg-marca-50" title="{{ $textoEquipo }}">{{ $textoEquipo }}</button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                        <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Accesorios" nombre="formulario.equipo_accesorios" wire:model="formulario.equipo_accesorios" autocomplete="off" placeholder="Cargador, funda…" /></div>
                    </div>

                    <div class="mt-3 grid gap-3 xl:grid-cols-3">
                        @foreach (['problema' => 'Problema', 'diagnostico' => 'Diagnóstico', 'observaciones' => 'Observaciones'] as $campo => $etiqueta)
                            <div class="min-w-0">
                                <label for="campo-{{ $campo }}" class="mb-1 block text-sm font-medium text-slate-800">{{ $etiqueta }}</label>
                                <textarea id="campo-{{ $campo }}" wire:model="formulario.{{ $campo }}" rows="3" class="{{ $control }}"></textarea>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <aside class="flex min-w-0 flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200" style="flex: 0 0 24rem; position: sticky; top: 4.5rem; min-height: calc(100dvh - 6.5rem)">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">Confirmar reparación</h2>
                    @if ($editandoId !== null)
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Nº {{ $editandoId }}</span>
                    @endif
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <x-ui.campo etiqueta="Estado" nombre="formulario.estado_id" tipo="select" wire:model="formulario.estado_id">
                        @foreach ($estados as $item)
                            <option value="{{ $item['id'] }}" @disabled($item['nombre'] === 'ENTREGADO')>{{ $nombres[$item['nombre']] ?? $item['nombre'] }}</option>
                        @endforeach
                    </x-ui.campo>
                    <x-ui.campo etiqueta="Ingreso" obligatorio nombre="formulario.fecha_ingreso" tipo="datetime-local" wire:model="formulario.fecha_ingreso" />
                    <x-ui.campo etiqueta="Precio" obligatorio nombre="formulario.precio" tipo="number" min="0" step="0.01" wire:model.live.debounce.300ms="formulario.precio" />
                    <x-ui.campo etiqueta="Seña" nombre="formulario.entrega_parcial" tipo="number" min="0" step="0.01" wire:model.live.debounce.300ms="formulario.entrega_parcial" />
                </div>
                @if (trim($formulario['pin_telefono'] ?? '') !== '')
                    <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" wire:model.live="incluirPin" class="size-4 rounded border-slate-300 text-marca-600"> Imprimir el PIN en el ticket</label>
                @endif

                <div class="mt-auto space-y-3">
                    <dl class="space-y-1 text-base">
                        <div class="flex justify-between gap-2"><dt class="text-slate-600">Precio</dt><dd class="font-semibold tabular-nums">{{ PresentacionVisual::decimal($precioNumero, 2) }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-600">Seña</dt><dd class="font-semibold tabular-nums">{{ PresentacionVisual::decimal($senaNumero, 2) }}</dd></div>
                        <div class="flex justify-between gap-2 text-xl text-slate-900"><dt>Saldo</dt><dd class="font-semibold tabular-nums">{{ $saldo }}</dd></div>
                    </dl>
                    <x-ui.error-general />
                    <button type="button" wire:click="pedirDescartar" class="flex w-full items-center justify-center gap-2 rounded-md border border-[#ced4da] bg-white py-2 text-base text-slate-800 hover:bg-slate-50">Cancelar <span class="text-xs text-slate-500">(F12)</span></button>
                    <button type="button" wire:click="pedirConfirmar" class="flex w-full items-center justify-center gap-2 rounded-md py-2 text-base text-white" style="background: #e8590c">{{ $editandoId === null ? 'Confirmar' : 'Guardar cambios' }} <span class="text-xs text-white">(F4)</span></button>
                </div>
            </aside>
        </form>

        <x-ui.modal :abierto="$confirmando" titulo="{{ $editandoId === null ? 'Confirmar reparación' : 'Guardar cambios' }}" cerrar="cancelarConfirmacion" ancho="max-w-md">
            <dl class="space-y-1 text-sm">
                <div class="flex justify-between gap-2"><dt class="text-slate-600">Cliente</dt><dd class="min-w-0 truncate font-medium" title="{{ $formulario['cliente_nombre_completo'] ?? '' }}">{{ $formulario['cliente_nombre_completo'] ?? '' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-600">Equipo</dt><dd class="min-w-0 truncate font-medium">{{ trim(($formulario['equipo_marca'] ?? '') . ' ' . ($formulario['equipo_modelo'] ?? '')) }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-600">Seña</dt><dd class="font-medium tabular-nums">{{ PresentacionVisual::decimal($senaNumero, 2) }}</dd></div>
                <div class="flex justify-between gap-2 text-xl text-slate-900"><dt>Saldo</dt><dd class="font-semibold tabular-nums">{{ $saldo }}</dd></div>
            </dl>
            <x-slot:pie>
                <x-ui.boton variante="secundario" wire:click="cancelarConfirmacion">Volver <span class="text-xs">(Esc)</span></x-ui.boton>
                <x-ui.boton variante="exito" id="boton-confirmar-reparacion" wire:click="guardar" accion="guardar" autofocus>Confirmar <span class="text-xs">(Enter · F4)</span></x-ui.boton>
            </x-slot:pie>
        </x-ui.modal>

        <x-ui.modal :abierto="$descartando" titulo="Cancelar" cerrar="noDescartar" ancho="max-w-md">
            {{ $editandoId === null ? '¿Descartar los datos cargados de esta reparación?' : '¿Salir sin guardar los cambios?' }}
            <x-slot:pie>
                <x-ui.boton variante="secundario" wire:click="noDescartar">No <span class="text-xs">(Esc)</span></x-ui.boton>
                <x-ui.boton variante="peligro" id="boton-descartar-reparacion" wire:click="descartar" accion="descartar" autofocus>Sí, cancelar <span class="text-xs">(Enter · F12)</span></x-ui.boton>
            </x-slot:pie>
        </x-ui.modal>
    @else
        @if ($guardadaId !== null)
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-lg bg-exito-50 px-3 py-2 text-sm text-exito-800 ring-1 ring-exito-200" role="status">
                <span class="font-medium">Reparación guardada.</span>
                <x-ui.boton variante="secundario" wire:click="imprimirTicket({{ $guardadaId }})" accion="imprimirTicket">Ticket</x-ui.boton>
                @if ($puede['crear'])
                    <x-ui.boton variante="exito" wire:click="nuevo" accion="nuevo">Nueva reparación</x-ui.boton>
                @endif
                <button type="button" wire:click="cerrarGuardada" class="ms-auto rounded-md px-2 py-1 text-exito-800 hover:bg-exito-200/50" aria-label="Cerrar aviso">✕</button>
            </div>
        @endif
        <x-ui.tarjeta>

            <div class="mb-3 flex flex-wrap items-end gap-2">
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Código, cliente, teléfono o problema" /></div>
                <div class="w-40"><x-ui.campo etiqueta="Estado" nombre="estado" tipo="select" wire:model.live="estado">
                    <option value="">Todos</option>
                    @foreach ($estados as $item)
                        <option value="{{ $item['nombre'] }}">{{ $nombres[$item['nombre']] ?? $item['nombre'] }}</option>
                    @endforeach
                    <option value="TERMINADAS">Terminadas</option>
                </x-ui.campo></div>
                <div class="w-32"><x-ui.campo etiqueta="Activo" nombre="activo" tipo="select" wire:model.live="activo">
                    <option value="1">Activos</option>
                    <option value="">Todos</option>
                    <option value="0">Inactivos</option>
                </x-ui.campo></div>
                <div class="w-40"><x-ui.campo etiqueta="Desde" nombre="desde" tipo="date" wire:model.live="desde" /></div>
                <div class="w-40"><x-ui.campo etiqueta="Hasta" nombre="hasta" tipo="date" wire:model.live="hasta" /></div>
                <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
                <div class="ms-auto flex flex-wrap items-end gap-2">
                    @if ($puede['crear'])
                    <x-ui.boton wire:click="nuevo" accion="nuevo">Nueva reparación</x-ui.boton>
                    @endif
                    @if ($puede['equipos'])
                    <a href="{{ route('reparaciones.equipos.index') }}" wire:navigate class="{{ $enlace }}">Equipos</a>
                    @endif
                    @if ($puede['configuracion'])
                    <a href="{{ route('reparaciones.configuracion') }}" wire:navigate class="{{ $enlace }}">Configuración</a>
                    @endif
                </div>
            </div>

            <x-ui.tabla titulo="Reparaciones" por-letra>
                <x-slot:encabezado>
                    @foreach (['cliente' => 'Cliente', 'equipo' => 'Equipo', 'estado' => 'Estado', 'ingreso' => 'Ingreso', 'precio' => 'Precio'] as $campo => $etiqueta)
                        <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                    @endforeach
                    <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
                </x-slot:encabezado>
                @forelse ($reparaciones as $reparacion)
                    @php
                        $id = (int) $reparacion['id'];
                        $estadoNombre = (string) ($reparacion['estado'] ?? '');
                    @endphp
                    <tr wire:key="reparacion-{{ $id }}">
                        <td class="max-w-64">
                            <span class="block truncate font-medium text-slate-900" title="{{ $reparacion['cliente'] }}">{{ $reparacion['cliente'] }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $reparacion['telefono'] ?? '' }}</span>
                        </td>
                        <td class="max-w-64"><span class="block truncate" title="{{ $reparacion['equipo'] }}">{{ $reparacion['equipo'] }}</span></td>
                        <td><span class="{{ $chip }} {{ $chips[$estadoNombre] ?? 'bg-slate-50 text-slate-700 ring-slate-200' }}">{{ $nombres[$estadoNombre] ?? $estadoNombre }}</span></td>
                        <td class="whitespace-nowrap">{{ $reparacion['fecha_ingreso'] ?? '' }}</td>
                        <td class="whitespace-nowrap">{{ PresentacionVisual::decimal($reparacion['precio'] ?? 0, 2) }}</td>
                        <td class="whitespace-nowrap text-right">
                            @if ($puede['editar'])
                                <x-ui.boton data-abrir wire:click="editar({{ $id }})" accion="editar({{ $id }})">Editar</x-ui.boton>
                                @if ($estadoNombre === 'EN_REPARACION')
                                    <x-ui.boton variante="exito" wire:click="abrirEntrega({{ $id }})" accion="abrirEntrega({{ $id }})">Entregar</x-ui.boton>
                                @endif
                            @endif
                            <x-ui.boton variante="secundario" wire:click="imprimirTicket({{ $id }})" accion="imprimirTicket({{ $id }})">Ticket</x-ui.boton>
                            @if ($puede['eliminar'])
                                <x-ui.boton variante="peligro" wire:click="pedirEliminar({{ $id }})">Eliminar</x-ui.boton>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-500">No se encontraron reparaciones.</td></tr>
                @endforelse
            </x-ui.tabla>

            <x-ui.paginacion :pagina="$pagina" :paginas="$paginas">
                <p class="flex flex-wrap items-center gap-3 text-sm text-slate-600">
                    <span>Total <strong class="text-slate-900">{{ $resumen['total'] ?? 0 }}</strong></span>
                    <span>En reparación <strong class="text-advertencia-800">{{ $resumen['en_reparacion'] ?? 0 }}</strong></span>
                    <span>Entregadas <strong class="text-exito-800">{{ $resumen['entregadas'] ?? 0 }}</strong></span>
                    <span>Sin solución <strong class="text-peligro-700">{{ $resumen['sin_solucion'] ?? 0 }}</strong></span>
                    <span>Presupuestado <strong class="text-slate-900">{{ PresentacionVisual::decimal($resumen['total_presupuestado'] ?? 0, 2) }}</strong></span>
                </p>
            </x-ui.paginacion>
        </x-ui.tarjeta>
    @endif

    <x-ui.formulario :abierto="$entregaId !== null" titulo="Entregar reparación" cerrar="cerrarEntrega" ancho="max-w-3xl">
        <form wire:submit="entregar" id="form-entrega" class="space-y-3">
            <div class="flex flex-wrap items-start gap-3">
                <div class="w-40"><x-ui.campo etiqueta="Fecha" obligatorio autofocus nombre="entrega.fecha_entrega" tipo="date" wire:model="entrega.fecha_entrega" /></div>
                <div class="w-32"><x-ui.campo etiqueta="Hora" obligatorio nombre="entrega.hora_entrega" tipo="time" wire:model="entrega.hora_entrega" /></div>
                <div class="w-36"><x-ui.campo etiqueta="Precio final" obligatorio nombre="entrega.precio" tipo="number" min="0" step="0.01" wire:model="entrega.precio" /></div>
                <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Garantía" obligatorio nombre="entrega.garantia" wire:model="entrega.garantia" autocomplete="off" /></div>
            </div>
            <div>
                <label for="campo-observaciones-finales" class="mb-1 block text-sm font-medium text-slate-800">Observaciones finales</label>
                <textarea id="campo-observaciones-finales" wire:model="entrega.observaciones_finales" rows="2" class="{{ $control }}"></textarea>
            </div>
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarEntrega">Cancelar</x-ui.boton>
            <x-ui.boton variante="exito" tipo="submit" form="form-entrega" accion="entregar">Entregar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>

    <x-ui.modal :abierto="$ocultarContactoId !== null" titulo="Quitar sugerencia" cerrar="cancelarOcultarContacto">
        ¿Quitar este cliente del autocompletado? Sus reparaciones, tickets y equipos se conservan.
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarOcultarContacto">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" wire:click="ocultarContacto" accion="ocultarContacto">Quitar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    <x-ui.modal :abierto="$historialAbierto && $detalle === null" titulo="Historial del cliente" cerrar="cerrarHistorial" ancho="max-w-6xl">
        <x-ui.tabla titulo="Historial del cliente">
            <x-slot:encabezado>
                <th scope="col">Ingreso</th><th scope="col">Equipo</th><th scope="col">Problema</th><th scope="col">Estado</th>
                <th scope="col" class="text-right">Precio</th><th scope="col">Entrega</th><th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($historial as $item)
                @php $idItem = (int) $item['id']; @endphp
                <tr wire:key="historial-{{ $idItem }}">
                    <td class="whitespace-nowrap">{{ $item['fecha_ingreso'] ?? '' }}</td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $item['equipo'] }}">{{ trim(($item['equipo_marca'] ?? '') . ' ' . ($item['equipo_modelo'] ?? '')) }}</span></td>
                    <td class="max-w-64"><span class="block truncate" title="{{ $item['problema'] }}">{{ $item['problema'] }}</span></td>
                    <td class="whitespace-nowrap">{{ $nombres[$item['estado'] ?? ''] ?? ($item['estado'] ?? '') }}</td>
                    <td class="whitespace-nowrap text-right">{{ PresentacionVisual::decimal($item['precio'] ?? 0, 2) }}</td>
                    <td class="whitespace-nowrap">{{ $item['fecha_entrega'] ?? '' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-ui.boton data-abrir variante="secundario" wire:click="verDetalle({{ $idItem }})">Ver</x-ui.boton>
                        @if ($puede['editar'])
                            <x-ui.boton wire:click="editar({{ $idItem }})" accion="editar({{ $idItem }})">Editar</x-ui.boton>
                        @endif
                        <x-ui.boton variante="secundario" wire:click="imprimirTicket({{ $idItem }})" accion="imprimirTicket({{ $idItem }})">Ticket</x-ui.boton>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-slate-500">Sin reparaciones anteriores.</td></tr>
            @endforelse
        </x-ui.tabla>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarHistorial">Volver</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    <x-ui.modal :abierto="$detalle !== null" titulo="Detalle de reparación" cerrar="cerrarDetalle" ancho="max-w-2xl">
        @if ($detalle !== null)
            <dl class="grid gap-x-4 gap-y-2 sm:grid-cols-2">
                @foreach ([
                    'Fecha' => $detalle['fecha_ingreso'] ?? '',
                    'Equipo' => $detalle['equipo'] ?? '',
                    'Problema' => $detalle['problema'] ?? '',
                    'Diagnóstico' => $detalle['diagnostico'] ?? '',
                    'Estado' => $nombres[$detalle['estado'] ?? ''] ?? ($detalle['estado'] ?? ''),
                    'Precio' => PresentacionVisual::decimal($detalle['precio'] ?? 0, 2),
                ] as $etiqueta => $valor)
                    <div class="min-w-0">
                        <dt class="text-xs font-semibold text-slate-500">{{ $etiqueta }}</dt>
                        <dd class="break-words text-slate-900">{{ $valor !== '' && $valor !== null ? $valor : '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarDetalle">Volver</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>


    <x-ui.modal :abierto="$eliminarId !== null" titulo="Confirmar" cerrar="cancelarEliminar">
        ¿Eliminar esta reparación?
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarEliminar">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" wire:click="eliminar" accion="eliminar">Eliminar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
