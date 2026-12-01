{{--
    Inicio de Reparaciones (ARQ-010). Mismo diseño que el Inicio de Ventas: saludo y accesos en una línea, indicadores,
    reparto por estado y últimos ingresos lado a lado. Cuadros y barras abren el listado ya filtrado. El largo de cada barra es proporcional a su cantidad (máximo 100 %),
    en style porque Tailwind no genera valores calculados en el servidor. Alpine solo para teclado y foco.
--}}
@php
    $tarjeta = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200';
    $titulo = 'text-sm font-semibold text-slate-900';
    $vacio = 'py-5 text-center text-sm text-slate-400';
    $iconos = [
        'nueva' => 'M12 4.5v15m7.5-7.5h-15',
        'lista' => 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm0 5.25h.007v.008H3.75V12Zm0 5.25h.007v.008H3.75v-.008Z',
        'reloj' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'equipo' => 'M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3',
        'personas' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'herramienta' => 'M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085',
        'check' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'alerta' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
    ];
    $r = $resumen['estado'] === 'ok' ? $resumen['datos'] : [];
    $indicadores = [
        ['titulo' => 'Activas', 'clave' => 'activas', 'icono' => 'lista', 'tono' => 'bg-marca-50 text-marca-600', 'filtro' => ''],
        ['titulo' => 'En reparación', 'clave' => 'en_reparacion', 'icono' => 'herramienta', 'tono' => 'bg-advertencia-50 text-advertencia-800', 'filtro' => '?estado=EN_REPARACION'],
        ['titulo' => 'Entregadas', 'clave' => 'entregadas', 'icono' => 'check', 'tono' => 'bg-exito-50 text-exito-800', 'filtro' => '?estado=ENTREGADO'],
        ['titulo' => 'Sin solución', 'clave' => 'sin_solucion', 'icono' => 'alerta', 'tono' => 'bg-slate-100 text-slate-600', 'filtro' => '?estado=SIN_SOLUCION'],
    ];
    $activas = (int) ($r['activas'] ?? 0);
    $enReparacion = (int) ($r['en_reparacion'] ?? 0);
    $entregadas = (int) ($r['entregadas'] ?? 0);
    $sinSolucion = (int) ($r['sin_solucion'] ?? 0);
    $barras = [
        ['etiqueta' => 'En reparación', 'valor' => $enReparacion, 'color' => '#d97706', 'filtro' => '?estado=EN_REPARACION'],
        ['etiqueta' => 'Entregadas', 'valor' => $entregadas, 'color' => '#059669', 'filtro' => '?estado=ENTREGADO'],
        ['etiqueta' => 'Sin solución', 'valor' => $sinSolucion, 'color' => '#64748b', 'filtro' => '?estado=SIN_SOLUCION'],
        ['etiqueta' => 'Otros estados', 'valor' => max(0, $activas - $enReparacion - $entregadas - $sinSolucion), 'color' => '#0d6efd', 'filtro' => ''],
    ];
    $maximo = max(1, ...array_column($barras, 'valor'));
@endphp
<div class="space-y-4">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="truncate text-xl font-bold text-slate-900" title="{{ $saludo }}{{ $nombre !== '' ? ', ' . $nombre : '' }}">{{ $saludo }}{{ $nombre !== '' ? ', ' . $nombre : '' }}</h1>
            <p class="text-xs text-slate-500">Reparaciones · {{ $fecha }}</p>
        </div>
        @if ($accesos)
            <nav aria-label="Accesos rápidos" class="flex flex-wrap items-center gap-2"
                x-data x-init="$nextTick(() => $el.querySelector('a')?.focus())"
                x-on:keydown.arrow-right.prevent="($event.target.nextElementSibling ?? $el.firstElementChild).focus()"
                x-on:keydown.arrow-left.prevent="($event.target.previousElementSibling ?? $el.lastElementChild).focus()">
                @foreach ($accesos as $acceso)
                    <a href="{{ $acceso['url'] }}" wire:navigate @class([
                        'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium shadow-sm',
                        'bg-marca-600 text-white hover:bg-marca-700' => $loop->first,
                        'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-marca-50' => ! $loop->first,
                    ])>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconos[$acceso['icono']] }}" /></svg>
                        {{ $acceso['titulo'] }}
                    </a>
                @endforeach
            </nav>
        @endif
    </header>

    <div class="flex flex-wrap gap-4" aria-label="Indicadores de reparaciones">
        @foreach ($indicadores as $indicador)
            @php $etiqueta = $listado ? 'a' : 'div'; @endphp
            <{{ $etiqueta }} @if ($listado) href="{{ $listado . $indicador['filtro'] }}" wire:navigate title="Ver {{ mb_strtolower($indicador['titulo']) }}" @endif @class([
                $tarjeta . ' block min-w-48 flex-1',
                'transition hover:ring-marca-600 focus:outline-none focus:ring-2 focus:ring-marca-600' => $listado,
            ])>
                <div class="flex items-center gap-2">
                    <span class="flex shrink-0 items-center justify-center rounded-full {{ $indicador['tono'] }}" style="width: 32px; height: 32px">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconos[$indicador['icono']] }}" /></svg>
                    </span>
                    <p class="min-w-0 truncate text-sm text-slate-600">{{ $indicador['titulo'] }}</p>
                </div>
                @if ($resumen['estado'] === 'error')
                    <p class="mt-2 text-base font-semibold text-peligro-700">No disponible</p>
                @else
                    <p class="mt-2 text-xl font-bold text-slate-900">{{ (int) ($r[$indicador['clave']] ?? 0) }}</p>
                @endif
            </{{ $etiqueta }}>
        @endforeach
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <section class="{{ $tarjeta }}" aria-labelledby="rep-estados">
            <h2 id="rep-estados" class="{{ $titulo }} mb-3">Reparaciones activas por estado</h2>
            @if ($resumen['estado'] === 'error')
                <p class="{{ $vacio }} text-peligro-700" role="status">No se pudo consultar el resumen.</p>
            @elseif ($activas === 0)
                <p class="{{ $vacio }}">No hay reparaciones activas.</p>
            @else
                <div class="space-y-2">
                    @foreach ($barras as $barra)
                        @php $fila = $listado ? 'a' : 'div'; @endphp
                        <{{ $fila }} @if ($listado) href="{{ $listado . $barra['filtro'] }}" wire:navigate @endif @class(['flex items-center gap-3 rounded-md text-sm', 'hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-marca-600' => $listado]) title="{{ $barra['etiqueta'] }}: {{ $barra['valor'] }}">
                            <span class="w-32 shrink-0 truncate text-slate-600">{{ $barra['etiqueta'] }}</span>
                            <span class="block min-w-0 flex-1 rounded-full bg-slate-100" style="height: 10px">
                                <span class="block rounded-full" style="height: 10px; width: {{ $barra['valor'] > 0 ? max(2, round($barra['valor'] * 100 / $maximo, 1)) : 0 }}%; background: {{ $barra['color'] }}"></span>
                            </span>
                            <span class="shrink-0 text-right font-semibold text-slate-900" style="width: 32px">{{ $barra['valor'] }}</span>
                        </{{ $fila }}>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="{{ $tarjeta }} min-w-0" aria-labelledby="rep-recientes">
            <h2 id="rep-recientes" class="{{ $titulo }} mb-3">Últimos ingresos</h2>
            @if ($recientes['estado'] === 'error')
                <p class="{{ $vacio }} text-peligro-700" role="status">No se pudieron consultar los ingresos.</p>
            @elseif (($recientes['datos'] ?? []) === [])
                <p class="{{ $vacio }}">No hay reparaciones activas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-xs text-slate-500">
                                <th scope="col" class="py-1.5 pr-2 font-medium">Ingreso</th>
                                <th scope="col" class="py-1.5 pr-2 font-medium">Código</th>
                                <th scope="col" class="py-1.5 pr-2 font-medium">Cliente</th>
                                <th scope="col" class="py-1.5 pr-2 font-medium">Equipo</th>
                                <th scope="col" class="py-1.5 font-medium">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recientes['datos'] as $reparacion)
                                <tr>
                                    <td class="whitespace-nowrap py-1.5 pr-2 text-slate-500">{{ $reparacion['fecha_ingreso'] }}</td>
                                    <td class="whitespace-nowrap py-1.5 pr-2 font-medium text-slate-900">{{ $reparacion['codigo'] }}</td>
                                    <td class="truncate py-1.5 pr-2" style="max-width: 10rem" title="{{ $reparacion['cliente'] }}">{{ $reparacion['cliente'] }}</td>
                                    <td class="truncate py-1.5 pr-2" style="max-width: 10rem" title="{{ $reparacion['equipo'] }}">{{ $reparacion['equipo'] }}</td>
                                    <td class="py-1.5"><span class="whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ str_replace('_', ' ', (string) $reparacion['estado']) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
