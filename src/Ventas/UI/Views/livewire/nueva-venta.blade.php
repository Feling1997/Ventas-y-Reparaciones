{{--
    Nueva venta (UI-024) con la disposición de la referencia y manejo completo con teclado.
    Atributos de Alpine solo para teclado y foco (DEC-2026-11-30-01): Tab con el código vacío abre el listado,
    F4 cobra (la forma de pago se elige en el panel derecho; la ventana pide monto o cuotas y Enter confirma), F12 vacía, Esc cierra, y el evento «enfocar» del servidor deja el cursor donde corresponde.
--}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;
    use Ventas\Ventas\UI\Livewire\NuevaVenta as Pantalla;
    $caja = 'block min-w-0 rounded-md bg-white px-3 py-1 ring-1 ring-inset ring-slate-300';
    $entrada = 'block w-full border-0 bg-transparent p-0 text-base text-slate-900 placeholder:text-slate-400 outline-none rounded-sm focus:ring-2 focus:ring-marca-600';
    $control = 'block w-full rounded-md border-0 bg-white px-2 py-1.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-marca-600';
    $celda = 'block rounded-md border-0 bg-white px-2 py-1 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-marca-600';
    $enlace = 'inline-flex items-center justify-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    $cuentaCorriente = $planPago === 'CUENTA_CORRIENTE';
@endphp
<div x-data
    x-init="$nextTick(() => document.getElementById('campo-codigo')?.focus())"
    x-on:enfocar.window="setTimeout(() => { const e = document.getElementById($event.detail.id); if (e) { e.focus(); if (e.select) e.select(); } }, 30)"
    x-on:keydown.f4.window.prevent="$wire.pedirCobro()"
    x-on:keydown.f12.window.prevent="$wire.teclaCancelar()"
    x-on:keydown.escape.window="$wire.escape()"
    class="flex items-start gap-3">

    <div class="min-w-0 flex-1 space-y-3" style="min-width: 34rem">
        @if ($operacion !== null && ($operacion['id'] ?? 0) > 0)
            {{-- Al terminar una venta se imprime sola (diálogo de Chrome) y queda lista la siguiente: este renglón permite reimprimir. --}}
            <div class="flex flex-wrap items-center gap-2 rounded-md bg-exito-50 px-3 py-1.5 text-sm text-exito-800 ring-1 ring-exito-200" role="status">
                <span class="font-medium">{{ ($operacion['tipo'] ?? '') === 'presupuesto' ? 'Presupuesto' : 'Venta' }} Nº {{ $operacion['id'] }} registrada.</span>
                @if (($operacion['id'] ?? 0) > 0)
                    <button type="button" id="boton-imprimir" wire:click="reimprimir" class="{{ $enlace }}">Reimprimir</button>
                @endif
                <button type="button" wire:click="cerrarOperacion" class="ms-auto rounded-md px-2 text-exito-800 hover:bg-exito-200/50" aria-label="Cerrar aviso">✕</button>
            </div>
        @endif
        <div class="flex flex-wrap gap-2">
            <div class="relative min-w-48 flex-1">
                <label class="flex items-center gap-2 rounded-md bg-white px-3 py-2 ring-1 ring-inset ring-slate-300">
                    <span class="shrink-0 text-sm text-slate-500">Cliente</span>
                    <input id="campo-cliente" type="search" wire:model.live.debounce.300ms="clienteTexto" wire:keydown.enter.prevent="elegirPrimerCliente" autocomplete="off" class="{{ $entrada }} font-semibold">
                </label>
                @if ($clientes !== [])
                    <ul class="absolute left-0 right-0 z-10 mt-1 max-h-60 overflow-y-auto rounded-lg bg-white p-1 shadow-lg ring-1 ring-slate-200">
                        @foreach ($clientes as $cliente)
                            <li wire:key="cliente-{{ $cliente['id'] }}">
                                <button type="button" wire:click="elegirCliente({{ $cliente['id'] }})" class="flex w-full min-w-0 items-center gap-2 rounded-md px-2 py-1 text-left hover:bg-marca-50">
                                    <span class="min-w-0 flex-1 truncate font-medium text-slate-900" title="{{ $cliente['nombre'] }}">{{ $cliente['nombre'] }}</span>
                                    <span class="shrink-0 text-xs text-slate-500">{{ trim($cliente['documento_visible'] . ' ' . $cliente['telefono']) }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="flex min-w-48 flex-1 gap-1">
                <label class="flex min-w-0 flex-1 items-center rounded-md bg-white px-3 py-2 ring-1 ring-inset ring-slate-300">
                    <span class="sr-only">Código de barras</span>
                    <input id="campo-codigo" type="text" wire:model="codigo" wire:keydown.enter.prevent="procesarCodigo"
                        x-on:keydown.tab="if (! $event.shiftKey && $el.value.trim() === '') { $event.preventDefault(); $wire.abrirBuscador(); }"
                        placeholder="Código de barras" autocomplete="off" spellcheck="false" class="{{ $entrada }}">
                </label>
                <button type="button" wire:click="abrirBuscador" title="Buscar artículo (Tab)" aria-label="Buscar artículo" class="shrink-0 rounded-md bg-white px-3 text-slate-600 ring-1 ring-inset ring-slate-300 hover:bg-slate-50">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                </button>
            </div>
            <label class="{{ $caja }} w-40">
                <span class="block text-xs text-slate-500">Lista</span>
                <select wire:model.live="lista" class="{{ $entrada }} text-sm">
                    @foreach ($listas as $item)
                        <option value="{{ $item['id'] }}">{{ $item['nombre'] }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        @error('codigo')<p class="-mt-2 text-xs font-medium text-peligro-700" role="alert">{{ $message }}</p>@enderror

        <form wire:submit="agregar" class="flex flex-wrap gap-2">
            <label @class([$caja, 'w-36', 'ring-2 ring-peligro-600 bg-peligro-50' => $errors->has('cantidad')])>
                <span class="block text-xs text-slate-500">Cantidad</span>
                <input id="campo-cantidad" type="number" min="0.001" step="0.001" wire:model="cantidad" @error('cantidad') aria-invalid="true" @enderror class="{{ $entrada }}">
                @error('cantidad')<span class="block text-xs font-medium text-peligro-700">{{ $message }}</span>@enderror
            </label>
            <label @class([$caja, 'w-36', 'ring-2 ring-peligro-600 bg-peligro-50' => $errors->has('descuento')])>
                <span class="block text-xs text-slate-500">Descuento %</span>
                <input id="campo-descuento" type="number" min="0" max="100" step="0.01" wire:model="descuento" @error('descuento') aria-invalid="true" @enderror class="{{ $entrada }}">
                @error('descuento')<span class="block text-xs font-medium text-peligro-700">{{ $message }}</span>@enderror
            </label>
            <label @class([$caja, 'min-w-48 flex-1', 'ring-2 ring-peligro-600 bg-peligro-50' => $errors->has('precio')])>
                <span class="block text-xs text-slate-500">Precio</span>
                @if ($producto !== null && $producto['sin_precio'])
                    <input id="campo-precio" type="number" min="0" step="0.01" wire:model="precio" placeholder="Ingresá el precio" @error('precio') aria-invalid="true" @enderror class="{{ $entrada }}">
                @else
                    <span class="block truncate text-base text-slate-900" title="{{ $producto['nombre'] ?? '' }}">{{ $producto['precio_texto'] ?? '—' }}</span>
                @endif
                @error('precio')<span class="block text-xs font-medium text-peligro-700">{{ $message }}</span>@enderror
            </label>
            <div class="{{ $caja }} w-32">
                <span class="block text-xs text-slate-500">Stock</span>
                <span class="block text-base text-slate-900">{{ $producto !== null ? PresentacionVisual::decimal($producto['stock']) : '—' }}</span>
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="agregar" class="w-40 rounded-md border border-marca-600 bg-white text-marca-600 hover:bg-marca-600 hover:text-white">Agregar</button>
        </form>
        @if ($producto !== null)
            <p class="truncate text-sm text-slate-600" title="{{ $producto['nombre'] }}">{{ $producto['nombre'] }}</p>
        @endif

        @if ($buscadorAbierto)
            {{-- Buscador de artículos en una ventana flotante (UI-036): se abre con Tab y Esc vuelve al código. --}}
            <div class="fixed inset-0 z-40 flex items-start justify-center bg-slate-900/50 p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="titulo-buscador" wire:key="buscador-articulos">
            {{-- El cursor queda en el buscador; el primero de la lista está elegido: ↑ ↓ mueven la selección, Enter la carga. --}}
            <section class="max-h-[90dvh] w-full max-w-6xl overflow-hidden rounded-xl bg-white p-3 shadow-xl ring-1 ring-slate-200"
                x-data="{ sel: 0,
                    filas() { return [...$el.querySelectorAll('#lista-articulos [data-id]')]; },
                    mover(i) { const f = this.filas(); if (f.length) { this.sel = Math.max(0, Math.min(i, f.length - 1)); f[this.sel].scrollIntoView({ block: 'nearest' }); } },
                    elegir() { const f = this.filas()[this.sel]; if (f) { $wire.elegirProducto(Number(f.dataset.id)); } else { $wire.elegirPrimero(); } } }">
                <header class="mb-2 flex items-center justify-between gap-3">
                    <h2 id="titulo-buscador" class="text-base font-semibold text-slate-900">Buscar artículo</h2>
                    <button type="button" wire:click="cerrarBuscador" tabindex="-1" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="Cerrar">✕</button>
                </header>
                <div class="mb-2 flex flex-wrap items-center gap-1 border-b border-slate-200">
                    @foreach ($campos as $clave => $etiqueta)
                        <button type="button" wire:click="cambiarCampo('{{ $clave }}')" x-on:click="sel = 0" tabindex="-1"
                            @class(['-mb-px border-b-2 px-3 py-1.5 text-sm', 'border-marca-600 font-semibold text-marca-700' => $campo === $clave, 'border-transparent text-slate-600 hover:text-slate-900' => $campo !== $clave])>{{ $etiqueta }}</button>
                    @endforeach
                </div>
                <input id="campo-filtro" type="search" wire:model.live.debounce.250ms="filtro" autofocus
                    x-on:input="sel = 0"
                    x-on:keydown.enter.prevent="elegir()"
                    x-on:keydown.arrow-down.prevent="mover(sel + 1)"
                    x-on:keydown.arrow-up.prevent="mover(sel - 1)"
                    x-on:keydown.page-down.prevent="mover(sel + 10)"
                    x-on:keydown.page-up.prevent="mover(sel - 10)"
                    placeholder="Buscar" autocomplete="off" class="{{ $control }} mb-2">
                <div id="lista-articulos" wire:key="lista-{{ $campo }}-{{ md5($filtro) }}"
                    class="overflow-y-auto rounded-lg ring-1 ring-slate-200" style="max-height: calc(100dvh - 20rem)">
                    <table class="min-w-full divide-y divide-slate-100 bg-white text-left text-sm">
                        <thead class="sticky top-0 bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                            <tr><th class="px-3 py-2">Código</th><th class="px-3 py-2">Código de barras</th><th class="px-3 py-2">Descripción</th><th class="px-3 py-2 text-right">Precio</th><th class="px-3 py-2 text-right">Stock</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($articulos as $item)
                                <tr wire:key="articulo-{{ $item['id'] }}" data-id="{{ $item['id'] }}" data-clave="{{ mb_strtolower((string) $item[$campo]) }}"
                                    wire:click="elegirProducto({{ $item['id'] }})"
                                    x-bind:class="sel === {{ $loop->index }} ? 'bg-marca-50 text-marca-700' : ''" class="cursor-pointer hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-3 py-1.5">{{ $item['codigo'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-1.5">{{ $item['codigo_barras'] }}</td>
                                    <td class="max-w-64 px-3 py-1.5"><span class="block truncate" title="{{ $item['nombre'] }}">{{ $item['nombre'] }}</span></td>
                                    <td @class(['whitespace-nowrap px-3 py-1.5 text-right', 'text-peligro-700' => $item['sin_precio']])>{{ $item['precio_texto'] }}</td>
                                    <td class="whitespace-nowrap px-3 py-1.5 text-right">{{ PresentacionVisual::decimal($item['stock']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-2 text-center text-slate-500">No se encontraron artículos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-slate-500">↑ ↓ elegir · Enter cargar · Esc cerrar</p>
            </section>
            </div>
        @endif
        @error('carrito')<p class="text-xs font-medium text-peligro-700" role="alert">{{ $message }}</p>@enderror
        @if ($carrito['items'] === [])
            <div class="flex flex-col items-center gap-3 text-slate-500" style="padding: 4rem 0">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11L21 7H6"/></svg>
                <p class="text-base">Buscá o escaneá un artículo para comenzar.</p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl bg-white ring-1 ring-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Artículos de la venta</caption>
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                        <tr><th scope="col" class="px-2 py-2">Cant.</th><th scope="col" class="px-2 py-2">Descripción</th><th scope="col" class="px-2 py-2">Precio</th><th scope="col" class="px-2 py-2">Desc. %</th><th scope="col" class="px-2 py-2 text-right">Subtotal</th><th scope="col" class="px-2 py-2"><span class="sr-only">Quitar</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-800">
                        @foreach ($carrito['items'] as $item)
                            <tr wire:key="item-{{ $item['clave'] }}" class="hover:bg-slate-50">
                                <td class="px-2 py-1.5"><input type="number" min="0.001" step="0.001" value="{{ $item['cantidad'] }}" aria-label="Cantidad de {{ $item['nombre'] }}" wire:change="actualizarItem({{ $item['idx'] }}, 'cantidad', $event.target.value)" class="{{ $celda }}" style="width: 5rem"></td>
                                <td class="w-full max-w-64 px-2 py-1.5"><span class="block truncate" title="{{ $item['nombre'] }}">{{ $item['nombre'] }}</span></td>
                                <td class="px-2 py-1.5"><input type="number" min="0" step="0.01" value="{{ $item['precio_unit'] }}" aria-label="Precio de {{ $item['nombre'] }}" wire:change="actualizarItem({{ $item['idx'] }}, 'precio_unit', $event.target.value)" class="{{ $celda }}" style="width: 6rem"></td>
                                <td class="px-2 py-1.5"><input type="number" min="0" max="100" step="0.01" value="{{ $item['descuento'] }}" aria-label="Descuento de {{ $item['nombre'] }}" wire:change="actualizarItem({{ $item['idx'] }}, 'descuento', $event.target.value)" class="{{ $celda }}" style="width: 4.5rem"></td>
                                <td class="whitespace-nowrap px-2 py-1.5 text-right tabular-nums">{{ $item['subtotal_formateado'] }}</td>
                                <td class="whitespace-nowrap px-2 py-1.5 text-right"><x-ui.boton variante="peligro" wire:click="quitar({{ $item['idx'] }})" accion="quitar({{ $item['idx'] }})" aria-label="Quitar {{ $item['nombre'] }}" title="Quitar">✕</x-ui.boton></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <aside class="flex min-w-0 flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200" style="flex: 0 0 24rem; position: sticky; top: 4.5rem; min-height: calc(100dvh - 6.5rem)">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-slate-900">Resumen</h2>
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $carrito['cantidad_items'] }} artículos</span>
        </div>
        <label class="block"><span class="mb-1 block text-xs text-slate-500">Comprobante</span>
            <select wire:model.live="tipoComprobante" class="{{ $control }}">
                @foreach ($tipos as $codigoTipo => $tipo)
                    <option value="{{ $codigoTipo }}">{{ $tipo['texto'] ?? $codigoTipo }}</option>
                @endforeach
            </select>
        </label>
        <div>
            <p class="mb-1 text-xs text-slate-500">Forma de pago</p>
            <div class="grid grid-cols-2 gap-2">
                @foreach (Pantalla::FORMAS as $clave => $etiqueta)
                    <button type="button" wire:click="elegirMedio('{{ $clave }}')" aria-pressed="{{ $medio === $clave ? 'true' : 'false' }}"
                        @class(['flex min-w-0 items-center gap-2 rounded-md border px-2.5 py-2 text-left text-[13px] font-semibold', 'border-marca-600 bg-marca-50 text-marca-700' => $medio === $clave, 'border-[#ced4da] hover:bg-[#f8f9fa]' => $medio !== $clave])>
                        <span class="inline-block shrink-0 rounded-sm border-2" style="width: 1rem; height: 0.75rem; border-color: #e8590c"></span>
                        <span class="truncate">{{ $etiqueta }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-auto space-y-3">
            <dl class="space-y-1 text-base">
                <div class="flex justify-between gap-2"><dt class="text-slate-600">Original</dt><dd class="font-semibold tabular-nums">{{ $carrito['subtotal_formateado'] }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-600">Descuentos</dt><dd class="font-semibold tabular-nums">{{ $carrito['descuento_formateado'] }}</dd></div>
                <div class="flex justify-between gap-2 text-xl text-slate-900"><dt>Total final</dt><dd class="font-semibold tabular-nums">{{ $carrito['total_formateado'] }}</dd></div>
            </dl>
            <button type="button" wire:click="vaciar" class="flex w-full items-center justify-center gap-2 rounded-md border border-[#ced4da] bg-white py-2 text-base text-slate-800 hover:bg-slate-50">Vaciar venta <span class="text-xs text-slate-500">(F12)</span></button>
            <button type="button" wire:click="pedirCobro" @disabled($carrito['cantidad_items'] === 0) class="flex w-full items-center justify-center gap-2 rounded-md py-2 text-base text-white disabled:opacity-65" style="background: #e8590c">Cobrar {{ $carrito['total_formateado'] }} <span class="text-xs text-white">(F4)</span></button>
        </div>
    </aside>

    {{-- Ventana de cobro con la forma de pago elegida en el panel: efectivo pide monto y muestra el vuelto; cuenta corriente
         pide cuotas y «vence en» (el primer vencimiento se calcula solo). Enter confirma (en un botón, lo hace el botón), Esc cancela. --}}
    <x-ui.modal :abierto="$cobrando" titulo="Cobrar" cerrar="cancelarCobro" :ancho="$cuentaCorriente ? 'max-w-2xl' : 'max-w-xl'"
        x-on:keydown.enter="if ($event.target.tagName !== 'BUTTON') { $event.preventDefault(); $wire.cobrar(); }">
        <div class="space-y-3">
            <div class="flex items-baseline justify-between gap-2 text-xl text-slate-900"><span>Total</span><strong class="tabular-nums">{{ $carrito['total_formateado'] }}</strong></div>
            <p class="text-sm text-slate-600">Forma de pago: <strong class="text-slate-900">{{ Pantalla::FORMAS[$medio] ?? '' }}</strong></p>

            @if ($efectivo)
                <label class="block"><span class="mb-1 block text-sm text-slate-700">Monto recibido</span>
                    <input id="campo-recibido" type="number" min="0" step="0.01" wire:model.live.debounce.200ms="recibido" placeholder="Importe justo" @error('recibido') aria-invalid="true" @enderror @class([$control, 'text-base', 'ring-2 ring-peligro-600 bg-peligro-50' => $errors->has('recibido')])>
                    @error('recibido')<span class="mt-1 block text-xs font-medium text-peligro-700">{{ $message }}</span>@enderror
                </label>
                <div class="flex items-center justify-between gap-2 rounded-lg bg-exito-50 px-3 py-2 ring-1 ring-exito-200">
                    <span class="text-sm font-semibold uppercase text-exito-800">Vuelto</span>
                    <strong class="text-xl tabular-nums text-exito-800">{{ $vuelto }}</strong>
                </div>
            @elseif ($credito)
                <label class="block w-32"><span class="mb-1 block text-sm text-slate-700">Cuotas</span>
                    <input id="campo-cuotas-tarjeta" type="number" min="1" step="1" wire:model="cuotasTarjeta" class="{{ $control }}">
                </label>
            @elseif ($cuentaCorriente)
                <div class="flex flex-wrap items-end gap-2">
                    <label class="block" style="width: 6rem"><span class="mb-1 block text-xs text-slate-500">Cuotas</span>
                        <input id="campo-cuotas" type="number" min="1" max="{{ $cuotasMaximas }}" step="1" wire:model.live.debounce.300ms="cc.cuotas" class="{{ $control }}">
                    </label>
                    <label class="block" style="width: 6rem"><span class="mb-1 block text-xs text-slate-500">Vence en</span>
                        <input id="campo-vence" type="number" min="1" step="1" wire:model.live.debounce.300ms="cc.intervalo_cantidad" class="{{ $control }}">
                    </label>
                    <label class="block w-32"><span class="mb-1 block text-xs text-slate-500">&nbsp;</span>
                        <select id="campo-unidad" wire:model.live="cc.intervalo_unidad" aria-label="Unidad del vencimiento" class="{{ $control }}">
                            <option value="DIAS">Días</option>
                            <option value="SEMANAS">Semanas</option>
                            <option value="MESES">Meses</option>
                        </select>
                    </label>
                    <label class="block" style="width: 6rem"><span class="mb-1 block text-xs text-slate-500">Interés %</span>
                        <input type="number" min="0" step="0.01" wire:model.live.debounce.300ms="cc.interes" class="{{ $control }}">
                    </label>
                    <div class="min-w-0 flex-1 rounded-md bg-slate-50 px-3 py-1.5 ring-1 ring-slate-200">
                        <span class="block text-xs text-slate-500">Primer vencimiento</span>
                        <strong class="block truncate tabular-nums">{{ preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($cc['fecha_inicio'] ?? '')) === 1 ? \Carbon\CarbonImmutable::parse($cc['fecha_inicio'])->format('d/m/Y') : '—' }}</strong>
                    </div>
                </div>
                @if ($financiacion !== null)
                    <div class="rounded-lg bg-slate-50 p-3 text-sm ring-1 ring-slate-200">
                        <div class="flex flex-wrap gap-x-6 gap-y-1">
                            <p class="min-w-0"><span class="block text-xs text-slate-500">Interés</span><strong class="block truncate tabular-nums">{{ $financiacion['interes'] }}</strong></p>
                            <p class="min-w-0"><span class="block text-xs text-slate-500">Financiado</span><strong class="block truncate tabular-nums">{{ $financiacion['total'] }}</strong></p>
                            <p class="min-w-0"><span class="block text-xs text-slate-500">Cuota</span><strong class="block truncate tabular-nums">{{ $financiacion['cuota'] }}</strong></p>
                        </div>
                        @if ($financiacion['error'] !== '')
                            <p class="mt-2 text-xs font-medium text-peligro-700" role="alert">{{ $financiacion['error'] }}</p>
                        @elseif ($financiacion['cuotas'] !== [])
                            <ul class="mt-2 max-h-48 divide-y divide-slate-200 overflow-y-auto text-xs">
                                @foreach ($financiacion['cuotas'] as $cuota)
                                    <li wire:key="cuota-{{ $cuota['numero'] }}" class="flex justify-between gap-2 py-1"><span>Cuota {{ $cuota['numero'] }} · {{ $cuota['vencimiento'] }}</span><span class="tabular-nums">{{ $cuota['monto'] }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            @endif
        </div>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarCobro">Cancelar <span class="text-xs">(Esc)</span></x-ui.boton>
            <x-ui.boton variante="exito" wire:click="cobrar" accion="cobrar" id="boton-confirmar">Confirmar <span class="text-xs">(Enter)</span></x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    <x-ui.imprimir :url="$imprimirUrl" :vez="$imprimirVez" />
</div>
