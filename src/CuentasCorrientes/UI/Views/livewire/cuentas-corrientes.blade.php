{{-- Cuentas corrientes (UI-019). Cuotas pendientes paginadas (5 a 25 filas, 10 de entrada), sin JavaScript propio. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    $control = 'rounded-md border border-[#ced4da] bg-white px-2 py-1 text-[13px]';
@endphp
<div>
    <x-ui.tarjeta>
        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Cliente, concepto o comprobante" /></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto flex flex-wrap items-center gap-3 pb-1 text-sm text-slate-600">
                <span>Cuentas <strong class="text-slate-900">{{ $resumen['cuentas'] ?? 0 }}</strong></span>
                <span>Saldo <strong class="text-slate-900">{{ implode(' · ', $resumen['saldos_formateados']) ?: '—' }}</strong></span>
                <button type="button" wire:click="abrirVencidas" class="text-peligro-700 hover:underline">Vencidas <strong>{{ $resumen['vencidas'] ?? 0 }}</strong></button>
                <span>Próximas <strong class="text-slate-900">{{ $resumen['proximas'] ?? 0 }}</strong></span>
            </p>
            <div class="flex flex-wrap items-end gap-2">
                <a href="{{ route('cuentas-corrientes.recibos') }}" wire:navigate class="{{ $enlace }}">Recibos</a>
            </div>
        </div>

        <x-ui.tabla titulo="Cuotas pendientes" por-letra>
            <x-slot:encabezado>
                <x-ui.encabezado-orden campo="cliente" etiqueta="Cliente" :sort="$sort" :direction="$direction" />
                <th>Venta</th>
                <x-ui.encabezado-orden campo="concepto" etiqueta="Concepto" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="vencimiento" etiqueta="Vencimiento" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="monto" etiqueta="Monto" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="pendiente" etiqueta="Pendiente" :sort="$sort" :direction="$direction" />
                <x-ui.encabezado-orden campo="estado" etiqueta="Estado" :sort="$sort" :direction="$direction" />
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($cuotas as $cuota)
                @php $vencida = (bool) ($cuota['vencida'] ?? false); @endphp
                <tr wire:key="cuota-{{ $cuota['id'] }}" @class(['bg-peligro-50' => $vencida])>
                    <td>
                        <span class="block">{{ $cuota['cliente_nombre'] ?? '' }}</span>
                        @if (trim((string) ($cuota['cliente_documento'] ?? '')) !== '')
                            <span class="block text-xs text-slate-500">{{ PresentacionVisual::documento($cuota['cliente_tipo_documento'] ?? '', $cuota['cliente_documento']) }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ PresentacionVisual::identificador($cuota['id_venta'] ?? null) }}</td>
                    <td>{{ PresentacionVisual::referenciasComerciales($cuota['concepto'] ?? '') }}</td>
                    <td class="whitespace-nowrap">{{ $cuota['vencimiento'] ?? '' }}</td>
                    <td class="whitespace-nowrap">{{ $cuota['monto_formateado'] ?? '' }}</td>
                    <td class="whitespace-nowrap font-medium">{{ $cuota['pendiente_formateado'] ?? '' }}</td>
                    <td @class(['font-medium text-peligro-700' => $vencida])>{{ $vencida ? 'Vencida' : 'Pendiente' }}</td>
                    <td class="whitespace-nowrap text-right">
                        @if (bccomp((string) ($cuota['pendiente'] ?? '0'), '0', 30) === 1)
                            @if ($puedeCobrar)
                                <x-ui.boton data-abrir wire:click="cobrar({{ (int) $cuota['id'] }})" accion="cobrar({{ (int) $cuota['id'] }})">Cobrar</x-ui.boton>
                            @endif
                        @elseif ((int) ($cuota['id_venta'] ?? 0) > 0)
                            <a href="{{ route('ventas.show', ['id' => (int) $cuota['id_venta']]) }}" class="{{ $enlace }}">Ver detalle</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-slate-500">No hay cuotas pendientes para mostrar.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>

    {{-- Cobro de una cuota --}}
    <x-ui.formulario :abierto="$cobro !== null" titulo="Cobrar cuota" cerrar="cerrarCobro" ancho="max-w-3xl">
        @if ($cobro !== null)
            <p class="mb-3 flex flex-wrap gap-x-6 gap-y-1 rounded-lg bg-slate-50 p-2">
                <span>Cliente: <strong>{{ $cobro['cliente'] }}</strong></span>
                <span>Venta: <strong>{{ PresentacionVisual::identificador($cobro['id_venta']) }}</strong></span>
                <span>Vencimiento: <strong>{{ $cobro['vencimiento'] }}</strong></span>
                <span>Moneda: <strong>{{ $cobro['moneda'] }}</strong></span>
                <span>Total: <strong>{{ $cobro['total'] }}</strong></span>
                <span>Pendiente: <strong>{{ $cobro['pendiente'] }}</strong></span>
            </p>
            @if ($reciboId > 0)
                <x-ui.aviso tipo="exito">Pago registrado. Recibo Nº {{ $reciboId }}.</x-ui.aviso>
            @else
                <form wire:submit="registrarPago" id="form-cobro" class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
                    <x-ui.campo etiqueta="Importe recibido" obligatorio autofocus nombre="importe" tipo="number" min="0" step="any" wire:model="importe" />
                    <x-ui.campo etiqueta="Forma de pago" nombre="formaPago" tipo="select" wire:model.live="formaPago">
                        <option value="EFECTIVO">Efectivo</option>
                        <option value="TARJETA">Tarjeta</option>
                        <option value="TRANSFERENCIA">Transferencia</option>
                        <option value="QR">QR</option>
                    </x-ui.campo>
                    @if ($formaPago === 'TARJETA')
                        <x-ui.campo etiqueta="Tipo de tarjeta" nombre="tipoTarjeta" tipo="select" wire:model.live="tipoTarjeta">
                            <option value="DEBITO">Débito</option>
                            <option value="CREDITO">Crédito</option>
                        </x-ui.campo>
                        @if ($tipoTarjeta === 'CREDITO')
                            <x-ui.campo etiqueta="Cuotas de tarjeta" nombre="cuotasTarjeta" tipo="number" min="1" step="1" wire:model="cuotasTarjeta" />
                        @endif
                    @endif
                    <div class="sm:col-span-3 xl:col-span-2"><x-ui.campo etiqueta="Observación" nombre="observacion" wire:model="observacion" maxlength="500" /></div>
                </form>
            @endif
        @endif
        <x-slot:pie>
            @if ($reciboId > 0)
                <x-ui.boton variante="secundario" wire:click="imprimirRecibo({{ $reciboId }})" accion="imprimirRecibo">Imprimir recibo</x-ui.boton>
                <x-ui.boton wire:click="cerrarCobro">Cerrar</x-ui.boton>
            @else
                <x-ui.boton variante="secundario" wire:click="cerrarCobro">Cancelar</x-ui.boton>
                <x-ui.boton tipo="submit" form="form-cobro" accion="registrarPago">Cobrar</x-ui.boton>
            @endif
        </x-slot:pie>
    </x-ui.formulario>

    {{-- Cuentas vencidas --}}
    <x-ui.modal :abierto="$vencidasAbiertas" titulo="Cuentas vencidas" cerrar="cerrarVencidas" ancho="max-w-2xl">
        @php $pendientes = count(array_filter($vencidas, static fn (array $cuenta): bool => (int) ($cuenta['leida'] ?? 0) !== 1)); @endphp
        <ul class="divide-y divide-slate-100">
            @forelse ($vencidas as $cuenta)
                @php $leida = (int) ($cuenta['leida'] ?? 0) === 1; @endphp
                <li wire:key="vencida-{{ $cuenta['id_cuota'] }}" class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span>
                        <strong @class(['text-peligro-700' => ! $leida])>{{ $cuenta['cliente'] ?? '' }}</strong>
                        <span class="text-slate-600">· {{ ($cuenta['concepto'] ?? '') ?: 'Sin concepto' }}</span>
                        <span class="block text-xs text-slate-500">Vencimiento {{ $cuenta['vencimiento'] ?? '' }} · {{ $cuenta['importe_formateado'] ?? '' }} · {{ $leida ? 'Leída' : 'Pendiente' }}</span>
                    </span>
                    @if (! $leida)
                        <x-ui.boton variante="secundario" wire:click="marcarLeida({{ (int) $cuenta['id_cuota'] }})" accion="marcarLeida({{ (int) $cuenta['id_cuota'] }})">Marcar como leída</x-ui.boton>
                    @endif
                </li>
            @empty
                <li class="py-2 text-slate-500">No hay cuentas vencidas.</li>
            @endforelse
        </ul>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarVencidas">Cerrar</x-ui.boton>
            <x-ui.boton wire:click="marcarTodasLeidas" accion="marcarTodasLeidas" :disabled="$pendientes === 0">Marcar todas como leídas</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
