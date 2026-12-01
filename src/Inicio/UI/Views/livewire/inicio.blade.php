{{--
    Inicio (UI-026). Tablero compacto con Tailwind: saludo y accesos en una línea, indicadores, ventas de 7 días y actividad.
    Cada cuadro de indicador es un enlace a su listado ya filtrado (solo si el usuario tiene ese permiso).
    Sin AdminLTE, sin Chart.js y sin JavaScript propio: las barras se dibujan con altura en píxeles proporcional a cada día
    (style, porque Tailwind no genera valores calculados en el servidor). Alpine solo para teclado y foco (DEC-2026-11-30-01).
--}}
@php
    $tarjeta = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200';
    $titulo = 'text-sm font-semibold text-slate-900';
    $vacio = 'py-5 text-center text-sm text-slate-400';
    $azul = '#0d6efd';
    $altoBarras = 120;
    $tonos = [
        'azul' => 'bg-marca-50 text-marca-600',
        'verde' => 'bg-exito-50 text-exito-800',
        'ambar' => 'bg-advertencia-50 text-advertencia-800',
        'neutro' => 'bg-slate-100 text-slate-600',
    ];
    // Íconos de contorno (24x24) por clave: los de AutorizarInicio::ACCESOS y los de cada indicador.
    $iconos = [
        'bi-cart-plus' => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z',
        'bi-box-seam' => 'm21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
        'bi-people' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'bi-boxes' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
        'bi-file-earmark-text' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
        'bi-wallet2' => 'M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3',
        'bi-receipt' => 'M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0c1.1.128 1.907 1.077 1.907 2.185Z',
        'bi-bag-check' => 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z',
        'bi-cash-stack' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'bi-graph-up-arrow' => 'M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941',
    ];
    $iconoDefecto = $iconos['bi-receipt'];
    $grafico = $inicio['grafico'];
    $dias = $grafico !== null && $grafico['estado'] === 'ok' ? $grafico['datos']['dias'] : [];
    $totalSemana = $grafico !== null && $grafico['estado'] === 'ok' ? (int) $grafico['datos']['total'] : 0;
@endphp
<div class="space-y-4">
    {{-- Saludo y accesos rápidos en una sola línea --}}
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="truncate text-xl font-bold text-slate-900" title="{{ $saludo }}{{ $nombre !== '' ? ', ' . $nombre : '' }}">{{ $saludo }}{{ $nombre !== '' ? ', ' . $nombre : '' }}</h1>
            <p class="text-xs text-slate-500">{{ ucfirst($diaSemana) }} {{ $inicio['fecha'] }} · {{ $inicio['zona'] }}</p>
        </div>
        @if ($inicio['accesos'])
            <nav aria-label="Accesos rápidos" class="flex flex-wrap items-center gap-2"
                x-data x-init="$nextTick(() => $el.querySelector('a')?.focus())"
                x-on:keydown.arrow-right.prevent="($event.target.nextElementSibling ?? $el.firstElementChild).focus()"
                x-on:keydown.arrow-left.prevent="($event.target.previousElementSibling ?? $el.lastElementChild).focus()">
                @foreach ($inicio['accesos'] as $acceso)
                    <a href="{{ $acceso['url'] }}" wire:navigate @class([
                        'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium shadow-sm',
                        'bg-marca-600 text-white hover:bg-marca-700' => $loop->first,
                        'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-marca-50' => ! $loop->first,
                    ])>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconos[$acceso['icono']] ?? $iconoDefecto }}" /></svg>
                        {{ $acceso['titulo'] }}
                    </a>
                @endforeach
            </nav>
        @endif
    </header>

    @if ($inicio['error_acceso'])
        <x-ui.aviso tipo="error">No se pudieron verificar los accesos. Volvé a cargar Inicio.</x-ui.aviso>
    @endif

    {{-- Indicadores del día: todos en una fila, cada uno crece según el espacio libre --}}
    @if ($inicio['tarjetas'])
        <div class="flex flex-wrap gap-4" aria-label="Indicadores del día">
            @foreach ($inicio['tarjetas'] as $indicador)
                @php $etiqueta = ($indicador['url'] ?? null) ? 'a' : 'div'; @endphp
                <{{ $etiqueta }} @if ($indicador['url'] ?? null) href="{{ $indicador['url'] }}" wire:navigate title="Ver {{ mb_strtolower($indicador['titulo']) }}" @endif @class([
                    $tarjeta . ' block min-w-48 flex-1',
                    'transition hover:ring-marca-600 focus:outline-none focus:ring-2 focus:ring-marca-600' => $indicador['url'] ?? null,
                ])>
                    <div class="flex items-center gap-2">
                        <span class="flex shrink-0 items-center justify-center rounded-full {{ $tonos[$indicador['color']] ?? $tonos['neutro'] }}" style="width: 32px; height: 32px">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconos[$indicador['icono']] ?? $iconoDefecto }}" /></svg>
                        </span>
                        <p class="min-w-0 truncate text-sm text-slate-600" title="{{ $indicador['titulo'] }}">{{ $indicador['titulo'] }}</p>
                    </div>
                    @if ($indicador['estado'] === 'error')
                        <p class="mt-2 text-base font-semibold text-peligro-700">No disponible</p>
                    @elseif ($indicador['valores'] === [])
                        <p class="mt-2 text-sm text-slate-400">Sin ventas registradas hoy.</p>
                    @else
                        @foreach ($indicador['valores'] as $valor)
                            <p @class(['truncate text-slate-900', 'mt-2 text-xl font-bold' => $loop->first, 'text-sm font-semibold' => ! $loop->first]) title="{{ $valor }}">{{ $valor }}</p>
                        @endforeach
                    @endif
                    @if ($indicador['icono'] === 'bi-boxes' && $inicio['stock'] !== null && ($inicio['stock']['cantidad'] ?? 0) > 0)
                        <span class="mt-1 inline-block text-xs font-medium text-advertencia-800">Revisar stock</span>
                    @elseif ($indicador['icono'] === 'bi-boxes' && ($inicio['stock']['cantidad'] ?? null) === 0)
                        <p class="mt-0.5 text-xs text-slate-500">Sin stock crítico</p>
                    @endif
                </{{ $etiqueta }}>
            @endforeach
        </div>
    @endif

    {{-- Ventas de 7 días y actividad reciente, lado a lado --}}
    @if ($grafico !== null || $inicio['actividad'] !== null)
        <div class="grid gap-4 xl:grid-cols-2">
            @if ($grafico !== null)
                <section class="{{ $tarjeta }}" aria-labelledby="inicio-semana">
                    <header class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="inicio-semana" class="{{ $titulo }}">Ventas · últimos 7 días</h2>
                            @if ($grafico['estado'] === 'ok')
                                <span class="rounded-full bg-marca-50 px-2 py-0.5 text-xs font-semibold text-marca-700">{{ $totalSemana }} {{ $totalSemana === 1 ? 'venta' : 'ventas' }}</span>
                            @endif
                        </div>
                        @if ($inicio['estadisticas_url'])
                            <a href="{{ $inicio['estadisticas_url'] }}" wire:navigate class="text-xs font-medium text-marca-600 hover:underline">Estadísticas</a>
                        @endif
                    </header>
                    @if ($grafico['estado'] === 'error')
                        <p class="{{ $vacio }} text-peligro-700" role="status">No se pudo consultar la evolución de ventas.</p>
                    @else
                        <div class="flex items-end gap-3" style="height: {{ $altoBarras + 36 }}px" role="img" aria-label="Cantidad diaria de ventas de los últimos 7 días">
                            @foreach ($dias as $dia)
                                @php $altura = $dia['ventas'] > 0 ? max(4, (int) round($dia['altura'] * $altoBarras / 100)) : 2; @endphp
                                <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-1" title="{{ $dia['etiqueta'] }}: {{ $dia['ventas'] }} {{ $dia['ventas'] === 1 ? 'venta' : 'ventas' }}">
                                    <span @class(['text-xs', 'font-semibold text-slate-900' => $dia['ventas'] > 0, 'text-slate-400' => $dia['ventas'] === 0])>{{ $dia['ventas'] }}</span>
                                    <span class="block w-full rounded-t-lg" style="height: {{ $altura }}px; max-width: 48px; background: {{ $azul }}; opacity: {{ $loop->last ? '1' : ($dia['ventas'] > 0 ? '.55' : '.2') }}"></span>
                                    <span @class(['text-xs', 'font-semibold text-marca-700' => $loop->last, 'text-slate-500' => ! $loop->last])>{{ $loop->last ? 'Hoy' : $dia['etiqueta'] }}</span>
                                </div>
                            @endforeach
                        </div>
                        @if ($totalSemana === 0)
                            <p class="mt-2 text-center text-xs text-slate-400">Sin ventas registradas en los últimos 7 días.</p>
                        @endif
                    @endif
                </section>
            @endif

            @if ($inicio['actividad'] !== null)
                <section class="{{ $tarjeta }} min-w-0" aria-labelledby="inicio-actividad">
                    <h2 id="inicio-actividad" class="{{ $titulo }} mb-3">Actividad reciente</h2>
                    @if ($inicio['actividad']['estado'] === 'error')
                        <p class="{{ $vacio }} text-peligro-700" role="status">No se pudo consultar la actividad reciente.</p>
                    @elseif (! $inicio['actividad']['datos'])
                        <p class="{{ $vacio }}">No hay actividad reciente.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 text-left text-xs text-slate-500">
                                        <th scope="col" class="py-1.5 pr-2 font-medium">Fecha</th>
                                        <th scope="col" class="py-1.5 pr-2 font-medium">Venta</th>
                                        <th scope="col" class="py-1.5 pr-2 font-medium">Cliente</th>
                                        <th scope="col" class="py-1.5 pr-2 text-right font-medium">Total</th>
                                        <th scope="col" class="py-1.5 font-medium">Estado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($inicio['actividad']['datos'] as $venta)
                                        <tr>
                                            <td class="whitespace-nowrap py-1.5 pr-2 text-slate-500">{{ $venta['fecha'] }}</td>
                                            <td class="whitespace-nowrap py-1.5 pr-2">
                                                @if ($venta['url'])
                                                    <a href="{{ $venta['url'] }}" wire:navigate class="font-medium text-marca-600 hover:underline">Nº {{ $venta['id'] }}</a>
                                                @else
                                                    Nº {{ $venta['id'] }}
                                                @endif
                                            </td>
                                            <td class="truncate py-1.5 pr-2" style="max-width: 12rem" title="{{ $venta['cliente'] }}">{{ $venta['cliente'] }}</td>
                                            <td class="whitespace-nowrap py-1.5 pr-2 text-right font-semibold text-slate-900">{{ $venta['total'] }}</td>
                                            <td class="py-1.5"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $venta['estado'] }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    @endif

    @if (! $inicio['tarjetas'] && ! $inicio['error_acceso'])
        <section class="{{ $tarjeta }}">
            <h2 class="{{ $titulo }}">Bienvenido al sistema</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $inicio['accesos'] ? 'Usá los accesos de arriba para comenzar.' : 'No hay secciones disponibles con tus permisos.' }}</p>
        </section>
    @endif
</div>
