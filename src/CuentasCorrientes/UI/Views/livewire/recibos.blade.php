{{-- Cuentas corrientes › Recibos (UI-019). Paginado (5 a 25 filas, 10 de entrada), sin JavaScript propio. --}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    $control = 'rounded-md border border-[#ced4da] bg-white px-2 py-1 text-[13px]';
@endphp
<div>
    <x-ui.tarjeta>
        <form wire:submit.prevent class="mb-3 flex flex-wrap items-end gap-2">
            <label class="min-w-48 flex-1 text-xs text-slate-600">Buscar
                <input type="search" wire:model.live.debounce.300ms="q" placeholder="Número de recibo o cliente" autocomplete="off" class="{{ $control }} block w-full">
            </label>
            <label class="text-xs text-slate-600">Estado
                <select wire:model.live="estado" class="{{ $control }} block">
                    <option value="">Todos</option>
                    <option value="VIGENTE">Vigentes</option>
                    <option value="ANULADO">Anulados</option>
                </select>
            </label>
            <label class="text-xs text-slate-600">Desde <input type="date" wire:model.live="desde" class="{{ $control }} block"></label>
            <label class="text-xs text-slate-600">Hasta <input type="date" wire:model.live="hasta" class="{{ $control }} block"></label>
            <label class="text-xs text-slate-600">Moneda
                <select wire:model.live="moneda" class="{{ $control }} block">
                    <option value="">Todas</option>
                    @foreach ($monedas as $codigo => $nombre)
                        <option value="{{ $codigo }}">{{ $codigo }} - {{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto pb-1 text-sm text-slate-600">Total <strong class="text-slate-900">{{ $total }}</strong></p>
            <div class="flex flex-wrap items-end gap-2">
                <a href="{{ route('cuentas-corrientes.index') }}" wire:navigate class="{{ $enlace }}">Cuentas corrientes</a>
            </div>
        </form>

        <x-ui.tabla titulo="Recibos" por-letra>
            <x-slot:encabezado>
                @foreach (['numero' => 'N.º recibo', 'fecha' => 'Fecha', 'cliente' => 'Cliente', 'venta' => 'Venta', 'importe' => 'Importe', 'moneda' => 'Moneda', 'forma_pago' => 'Medio de pago', 'estado' => 'Estado'] as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($recibos as $recibo)
                @php
                    $idRecibo = (int) ($recibo['id'] ?? 0);
                    $idVenta = (int) ($recibo['id_venta'] ?? 0);
                    $anulado = ($recibo['estado'] ?? 'VIGENTE') === 'ANULADO';
                    $anulable = ! $anulado && in_array(($recibo['tipo'] ?? ''), ['PAGO_CUENTA', 'ANTICIPO'], true);
                @endphp
                <tr wire:key="recibo-{{ $idRecibo }}">
                    <td class="whitespace-nowrap">N.º {{ $idRecibo }}</td>
                    <td class="whitespace-nowrap">{{ $recibo['fecha'] ?? '' }}</td>
                    <td>{{ $recibo['cliente_nombre'] ?? '' }}</td>
                    <td class="whitespace-nowrap">{{ $idVenta > 0 ? PresentacionVisual::identificador($idVenta) : '—' }}</td>
                    <td class="whitespace-nowrap">{{ $recibo['monto_formateado'] ?? '' }}</td>
                    <td>{{ $recibo['moneda_codigo'] ?? '' }}</td>
                    <td>{{ $recibo['forma_pago_nombre'] ?? $recibo['forma_pago'] ?? '' }}</td>
                    <td @class(['font-medium', 'text-peligro-700' => $anulado, 'text-exito-800' => ! $anulado])>{{ $anulado ? 'Anulado' : 'Vigente' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <x-ui.boton variante="secundario" wire:click="imprimirRecibo({{ $idRecibo }})" accion="imprimirRecibo({{ $idRecibo }})">Imprimir</x-ui.boton>
                        @if ($anulable && $puedeAnular)
                            <x-ui.boton variante="peligro" wire:click="pedirAnular({{ $idRecibo }}, {{ $idVenta }})">Anular</x-ui.boton>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-slate-500">No hay recibos para mostrar.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>

    <x-ui.modal :abierto="$anulandoId !== null" :titulo="'Anular recibo Nº ' . $anulandoId" cerrar="cancelarAnular">
        <form wire:submit="anular" id="form-anular" class="space-y-3">
            <p>Esta operación revertirá los efectos económicos del cobro.@if ($anulandoVenta > 0) Venta {{ PresentacionVisual::identificador($anulandoVenta) }}.@endif</p>
            <x-ui.campo etiqueta="Motivo" obligatorio autofocus nombre="motivo" wire:model="motivo" maxlength="500" />
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarAnular">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" tipo="submit" form="form-anular" accion="anular">Anular recibo</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
