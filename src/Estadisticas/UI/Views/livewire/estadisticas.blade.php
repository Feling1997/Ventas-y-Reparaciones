{{--
    Estadísticas › Centro de estadísticas (UI-016, rediseño UI-020). Tablero compacto con gráficos SVG y Tailwind, sin JavaScript ni CSS propios.
    Los tamaños de los gráficos, las posiciones y los colores que dependen de los datos van en style (Tailwind no genera valores calculados en el servidor).
--}}
@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;

    $textoComparacion = static function (array $comparacion): string {
        $resultado = '0 %';
        $porcentaje = $comparacion['porcentaje'] ?? null;

        if ($comparacion['direccion'] === 'sube' && $porcentaje === null) {
            $resultado = 'Nuevo';
        } elseif ($porcentaje !== null && $comparacion['direccion'] !== 'igual') {
            $resultado = ($comparacion['direccion'] === 'sube' ? '+' : '−') . PresentacionVisual::decimal((string) abs($porcentaje), 1) . ' %';
        }

        return $resultado;
    };
    $chip = ['sube' => 'bg-exito-50 text-exito-800', 'baja' => 'bg-peligro-50 text-peligro-800', 'igual' => 'bg-slate-100 text-slate-600'];
    $periodos = ['hoy' => 'Hoy', 'ayer' => 'Ayer', 'ultimos_7_dias' => 'Últimos 7 días', 'ultimos_30_dias' => 'Últimos 30 días',
        'este_mes' => 'Este mes', 'mes_anterior' => 'Mes anterior', 'este_anio' => 'Este año', 'personalizado' => 'Personalizado'];
    $control = 'rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-800 shadow-sm';
    $tarjeta = 'rounded-xl bg-white p-3 shadow-sm ring-1 ring-slate-200';
    $titulo = 'text-sm font-semibold text-slate-900';
    $subtitulo = 'text-xs text-slate-500';
    $vacio = 'py-5 text-center text-sm text-slate-400';
    $fecha = static fn (string $valor): string => date('d/m/Y', strtotime($valor));
    $azul = '#0d6efd';
    $celeste = '#0284c7';
    $verde = '#059669';
    $naranja = '#d97706';
    $rojo = '#dc2626';
    $iconos = [
        'facturacion' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'ventas' => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z',
        'ganancia' => 'M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941',
        'ticket' => 'M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0c1.1.128 1.907 1.077 1.907 2.185Z',
    ];
@endphp
<div class="space-y-4">
    {{-- Encabezado --}}
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            @if ($error === '')
                <p class="{{ $subtitulo }}">
                    {{ $fecha($datos['periodo']->desde()) }} al {{ $fecha($datos['periodo']->hasta()) }}
                    · comparado con {{ $fecha($datos['periodo_anterior']->desde()) }} al {{ $fecha($datos['periodo_anterior']->hasta()) }}
                    <span wire:loading class="text-marca-600">· Actualizando…</span>
                </p>
            @endif
        </div>
        <form wire:submit.prevent class="flex flex-wrap items-center gap-2">
            <select wire:model.live="periodo" aria-label="Período" class="{{ $control }}">
                @foreach ($periodos as $clave => $etiqueta)
                    <option value="{{ $clave }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
            @if ($periodo === 'personalizado')
                <input type="date" wire:model.live="desde" aria-label="Desde" class="{{ $control }}">
                <input type="date" wire:model.live="hasta" aria-label="Hasta" class="{{ $control }}">
            @endif
            <select wire:model.live="top" aria-label="Ranking" class="{{ $control }}">
                @foreach ([5, 10, 20] as $opcionTop)
                    <option value="{{ $opcionTop }}">Top {{ $opcionTop }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="limpiar" class="{{ $control }} hover:bg-slate-50">Limpiar</button>
            <a href="{{ route('exportaciones.index') }}" wire:navigate class="rounded-lg bg-marca-600 px-4 py-1.5 text-sm font-medium text-white shadow-sm hover:bg-marca-700">Exportar</a>
        </form>
    </header>

    @if ($error !== '')
        <x-ui.aviso tipo="error">{{ $error }}</x-ui.aviso>
    @else
        @php
            $resumen = $datos['resumen'];
            $g = $datos['graficos'];
            $act = $g['actividad'];
            $evo = $g['evolucion'];
            $stock = $datos['stock'];
            $cc = $datos['cuentas_corrientes'];
            $stockGeneralHabilitado = $datos['stockGeneralHabilitado'];
            $principal = $resumen['monedas'][0] ?? null;
            $otras = array_slice($resumen['monedas'], 1);
            $indicadores = [
                ['icono' => 'facturacion', 'etiqueta' => 'Facturación', 'valor' => $principal['facturacion'] ?? 'Sin ventas', 'comparacion' => $principal['comparacion_facturacion'] ?? null, 'extra' => array_map(static fn (array $m): string => $m['facturacion'], $otras)],
                ['icono' => 'ventas', 'etiqueta' => 'Ventas', 'valor' => (string) $resumen['ventas'], 'comparacion' => $resumen['comparacion_ventas'], 'extra' => [PresentacionVisual::decimal($resumen['unidades']) . ' productos · ' . $resumen['clientes'] . ' clientes']],
                ['icono' => 'ganancia', 'etiqueta' => 'Ganancia estimada', 'valor' => $principal['ganancia'] ?? 'Sin ventas', 'comparacion' => null, 'extra' => array_map(static fn (array $m): string => $m['ganancia'], $otras)],
                ['icono' => 'ticket', 'etiqueta' => 'Ticket promedio', 'valor' => $principal['ticket_promedio'] ?? 'Sin ventas', 'comparacion' => $principal['comparacion_ticket'] ?? null, 'extra' => array_map(static fn (array $m): string => $m['ticket_promedio'], $otras)],
            ];
            $hayActividad = array_sum(array_column($act['puntos'], 'actual')) + array_sum(array_column($act['puntos'], 'anterior')) > 0;
        @endphp
        <div class="space-y-3" data-panel-estadisticas wire:loading.class="opacity-60">
            {{-- Todo en una pantalla a 1920x950 (pedido 2026-12-01 18:27): dos filas de cuatro columnas debajo de los indicadores. --}}

            {{-- Indicadores --}}
            {{-- Indicadores --}}
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($indicadores as $indicador)
                    <div class="{{ $tarjeta }}">
                        <div class="flex items-center gap-2">
                            <span class="flex shrink-0 items-center justify-center rounded-full bg-marca-50 text-marca-600" style="width: 32px; height: 32px">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconos[$indicador['icono']] }}" /></svg>
                            </span>
                            <p class="text-sm text-slate-600">{{ $indicador['etiqueta'] }}</p>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <p class="text-xl font-bold text-slate-900">{{ $indicador['valor'] }}</p>
                            @if ($indicador['comparacion'] !== null)
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $chip[$indicador['comparacion']['direccion']] }}">{{ $textoComparacion($indicador['comparacion']) }}</span>
                            @endif
                        </div>
                        @foreach ($indicador['extra'] as $extra)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $extra }}</p>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Actividad, facturación, formas de pago y productos más vendidos --}}
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <section class="{{ $tarjeta }}">
                    <header class="mb-2 flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="{{ $titulo }}">Actividad del período</h2>
                            <p class="{{ $subtitulo }}">Ventas registradas, actual contra el período anterior</p>
                        </div>
                        <p class="flex gap-3 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="width: 16px; height: 3px; background: {{ $azul }}"></span>Actual</span>
                            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="width: 16px; height: 3px; background: {{ $celeste }}"></span>Anterior</span>
                        </p>
                    </header>
                    @if ($act['puntos'] !== [] && $hayActividad)
                        <div class="flex gap-2">
                            <div class="relative shrink-0 text-right text-xs text-slate-400" style="width: 28px; height: 110px">
                                @foreach ($act['guias'] as $guia)
                                    <span class="absolute right-0" style="top: {{ $guia['porcentaje'] }}%; transform: translateY(-50%)">{{ $guia['valor'] }}</span>
                                @endforeach
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="relative" style="height: 110px">
                                    @foreach ($act['guias'] as $guia)
                                        <div class="absolute inset-x-0 border-t border-slate-200" style="top: {{ $guia['porcentaje'] }}%; opacity: .6"></div>
                                    @endforeach
                                    <svg width="100%" height="100%" viewBox="0 0 {{ $g['ancho'] }} {{ $g['alto'] }}" preserveAspectRatio="none" class="absolute inset-0" style="overflow: visible" role="img" aria-label="Ventas del período actual y del anterior">
                                        <path d="{{ $act['anterior']['area'] }}" fill="{{ $celeste }}" fill-opacity="0.08" />
                                        <path d="{{ $act['actual']['area'] }}" fill="{{ $azul }}" fill-opacity="0.12" />
                                        <path d="{{ $act['anterior']['curva'] }}" fill="none" stroke="{{ $celeste }}" stroke-width="2" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                                        <path d="{{ $act['actual']['curva'] }}" fill="none" stroke="{{ $azul }}" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                                    </svg>
                                    @foreach ($act['puntos'] as $punto)
                                        <span class="absolute rounded-full bg-white" title="{{ $punto['etiqueta'] }} · actual {{ $punto['actual'] }} · anterior {{ $punto['anterior'] }}"
                                            style="left: {{ round(100 * $punto['x'] / $g['ancho'], 2) }}%; top: {{ round(100 * $punto['yActual'] / $g['alto'], 2) }}%; width: 9px; height: 9px; transform: translate(-50%, -50%); border: 2px solid {{ $azul }}"></span>
                                    @endforeach
                                </div>
                                @php $salto = max(1, (int) ceil(count($act['puntos']) / 7)); @endphp
                                <div class="relative mt-1 text-xs text-slate-500" style="height: 16px">
                                    @foreach ($act['puntos'] as $punto)
                                        @if ($loop->index % $salto === 0 || $loop->last)
                                            <span class="absolute whitespace-nowrap" style="left: {{ round(100 * $punto['x'] / $g['ancho'], 2) }}%; transform: translateX({{ $loop->first ? '0' : ($loop->last ? '-100%' : '-50%') }})">{{ $punto['etiqueta'] }}</span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="{{ $vacio }}">No hay ventas en el período seleccionado.</p>
                    @endif
                </section>
                <section class="{{ $tarjeta }}">
                    <header class="mb-2 flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="{{ $titulo }}">Facturación</h2>
                            <p class="{{ $subtitulo }}">Por moneda, con la cantidad de ventas</p>
                        </div>
                        <p class="flex flex-wrap gap-3 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="width: 16px; height: 3px; background: {{ $azul }}"></span>Ventas</span>
                            @foreach (array_keys($evo['monedas']) as $indice => $codigo)
                                <span class="inline-flex items-center gap-1"><span class="inline-block rounded-sm" style="width: 10px; height: 10px; background: {{ $g['colores'][($indice + 1) % count($g['colores'])]['hex'] }}; opacity: .5"></span>{{ $codigo }}</span>
                            @endforeach
                        </p>
                    </header>
                    @if ($evo['etiquetas'] !== [])
                        <div class="flex gap-2">
                            <div class="flex shrink-0 flex-col justify-between text-right text-xs text-slate-400" style="width: 28px; height: 110px">
                                @foreach (array_reverse($evo['guias']) as $guia)
                                    <span>{{ $guia['valor'] }}</span>
                                @endforeach
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="relative border-b border-slate-200" style="height: 110px">
                                    <svg width="100%" height="100%" viewBox="0 0 {{ $g['ancho'] }} {{ $g['alto'] }}" preserveAspectRatio="none" class="absolute inset-0" role="img" aria-label="Facturación por moneda y cantidad de ventas">
                                        @foreach (array_keys($evo['monedas']) as $indice => $codigo)
                                            @foreach ($evo['monedas'][$codigo] as $barra)
                                                <rect x="{{ $barra['x'] }}" y="{{ $g['alto'] - $barra['alto'] }}" width="{{ $evo['anchoBarra'] }}" height="{{ $barra['alto'] }}" rx="3"
                                                    fill="{{ $g['colores'][($indice + 1) % count($g['colores'])]['hex'] }}" fill-opacity="0.5"><title>{{ $barra['etiqueta'] }} · {{ $barra['texto'] }}</title></rect>
                                            @endforeach
                                        @endforeach
                                        <polyline points="{{ $evo['linea'] }}" fill="none" stroke="{{ $azul }}" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                                    </svg>
                                </div>
                                @php $saltoEtiquetas = max(1, (int) ceil(count($evo['etiquetas']) / 10)); @endphp
                                <div class="mt-1 flex text-xs text-slate-500">
                                    @foreach ($evo['etiquetas'] as $etiqueta)
                                        <span class="min-w-0 flex-1 truncate text-center" title="{{ $etiqueta }}">{{ $loop->index % $saltoEtiquetas === 0 ? $etiqueta : '' }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="{{ $vacio }}">No hay datos para el período seleccionado.</p>
                    @endif
                </section>
                <section class="{{ $tarjeta }}">
                    <h2 class="{{ $titulo }} mb-2">Formas de pago</h2>
                    <div class="flex flex-wrap items-center justify-center gap-6">
                        @if ($g['formasEtiquetas'] !== [])
                            @php $diametro = \Ventas\Estadisticas\UI\GraficosEstadisticas::DONA_DIAMETRO; @endphp
                            <div class="relative mx-auto shrink-0 overflow-hidden" style="width: {{ \Ventas\Estadisticas\UI\GraficosEstadisticas::DONA_ANCHO }}px; max-width: 100%; height: {{ \Ventas\Estadisticas\UI\GraficosEstadisticas::DONA_ALTO }}px">
                                <div class="absolute" style="left: 50%; top: 50%; width: {{ $diametro }}px; height: {{ $diametro }}px; transform: translate(-50%, -50%)">
                                    <svg width="{{ $diametro }}" height="{{ $diametro }}" viewBox="0 0 42 42" role="img" aria-label="Participación de cada forma de pago">
                                        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="7" />
                                        @foreach ($g['formasEtiquetas'] as $segmento)
                                            <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $segmento['color']['hex'] }}" stroke-width="7"
                                                stroke-dasharray="{{ $segmento['guion'] }}" stroke-dashoffset="{{ $segmento['desfase'] }}"><title>{{ $segmento['etiqueta'] }} · {{ $segmento['detalle'] }}</title></circle>
                                        @endforeach
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <span class="text-lg font-bold text-slate-900">{{ $resumen['ventas'] }}</span>
                                        <span class="text-xs text-slate-500">ventas</span>
                                    </div>
                                </div>
                                @foreach ($g['formasEtiquetas'] as $segmento)
                                    @if ($segmento['porcentaje'] >= 4)
                                        <p class="absolute truncate whitespace-nowrap text-xs" title="{{ $segmento['etiqueta'] }} · {{ $segmento['detalle'] }}"
                                            style="{{ $segmento['alineacion'] === 'izquierda' ? 'left' : 'right' }}: {{ $segmento['x'] }}px; top: {{ $segmento['y'] }}px; max-width: {{ $segmento['maximo'] }}px; transform: translateY(-50%); text-align: {{ $segmento['alineacion'] === 'izquierda' ? 'left' : 'right' }}">
                                            <span class="text-slate-700">{{ explode(' · ', $segmento['etiqueta'])[0] }}</span>
                                            <span class="text-slate-500">{{ PresentacionVisual::decimal((string) $segmento['porcentaje'], 1) }} %</span>
                                        </p>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="{{ $vacio }}">Sin ventas en el período.</p>
                        @endif

                    </div>
                </section>
                <section class="{{ $tarjeta }}">
                    <header class="mb-2 flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="{{ $titulo }}">Productos más vendidos</h2>
                            <p class="{{ $subtitulo }}">Por unidades vendidas en el período</p>
                        </div>
                    </header>
                    <ol class="space-y-2">
                        @forelse ($datos['productos_top'] as $producto)
                            @php $ancho = $g['ejeProductos']['maximo'] > 0 ? round(100 * (float) $producto['cantidad'] / $g['ejeProductos']['maximo'], 2) : 0; @endphp
                            <li class="flex items-center gap-2 text-sm" title="{{ PresentacionVisual::decimal($producto['participacion'], 1) }} % de las unidades vendidas">
                                <span class="min-w-0 flex-1 truncate text-slate-700" title="{{ $producto['producto'] }}"><span class="text-slate-400">{{ $loop->iteration }}.</span> {{ $producto['producto'] }}</span>
                                <span class="shrink-0 rounded-full bg-slate-100" style="width: 56px; height: 6px"><span class="block h-full rounded-full" style="width: {{ max($ancho, 2) }}%; background: {{ $loop->first ? $azul : $celeste }}"></span></span>
                                <span class="whitespace-nowrap text-xs text-slate-500">{{ PresentacionVisual::decimal($producto['cantidad']) }} u</span>
                                <span class="whitespace-nowrap font-medium">{{ $producto['facturacion_formateada'] }}</span>
                            </li>
                        @empty
                            <li class="{{ $vacio }}">No hay productos vendidos.</li>
                        @endforelse
                    </ol>
                </section>
            </div>

            {{-- Ventas recientes y stock; cuentas corrientes y clientes; días y horarios y menor movimiento --}}
            <div class="grid items-start gap-3 xl:grid-cols-4">
                <div class="min-w-0 space-y-3 xl:col-span-2">
                    <section class="{{ $tarjeta }}">
                        <header class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="{{ $titulo }}">Ventas recientes</h2>
                            <a href="{{ route('ventas.consultar') }}" class="text-xs text-marca-600 hover:underline">Ver todas</a>
                        </header>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-slate-50 text-slate-700">
                                    <tr>
                                        <th class="px-3 py-1 font-semibold">Venta</th>
                                        <th class="px-3 py-1 font-semibold">Fecha</th>
                                        <th class="px-3 py-1 font-semibold">Cliente</th>
                                        <th class="px-3 py-1 font-semibold">Forma de pago</th>
                                        <th class="px-3 py-1 text-right font-semibold">Total</th>
                                        <th class="px-3 py-1 font-semibold">Plan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse (array_slice($datos['recientes'], 0, 8) as $venta)
                                        @php $contado = str_contains(mb_strtolower((string) ($venta['plan_pago'] ?? '')), 'contado'); @endphp
                                        <tr wire:key="venta-{{ $venta['id'] }}" class="hover:bg-slate-50">
                                            <td class="px-3 py-1"><a href="{{ route('ventas.show', ['id' => (int) $venta['id']]) }}" class="font-medium text-marca-600 hover:underline">{{ PresentacionVisual::identificador($venta['id']) }}</a></td>
                                            <td class="whitespace-nowrap px-3 py-1 text-slate-600">{{ date('d/m/Y H:i', strtotime((string) $venta['fecha'])) }}</td>
                                            <td class="px-3 py-1">{{ $venta['cliente_nombre'] ?? '' }}</td>
                                            <td class="px-3 py-1 text-slate-600">{{ $venta['forma_pago_nombre'] ?? '' }}</td>
                                            <td class="whitespace-nowrap px-3 py-1 text-right font-medium">{{ $venta['total_formateado'] ?? '' }}</td>
                                            <td class="px-3 py-1"><span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-exito-50 text-exito-800' => $contado, 'bg-advertencia-50 text-advertencia-800' => ! $contado])>{{ $venta['plan_pago'] ?? '' }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="px-3 py-4 text-center text-slate-400">No hay ventas en el período.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <section class="{{ $tarjeta }}">
                        <header class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="{{ $titulo }}">Stock</h2>
                            <p class="flex flex-wrap gap-2 text-xs font-medium">
                                <span class="rounded-full bg-peligro-50 px-2 py-0.5 text-peligro-800">Sin stock {{ $stock['productos_sin_stock'] ?? 0 }}</span>
                                <span class="rounded-full bg-advertencia-50 px-2 py-0.5 text-advertencia-800">Bajo mínimo {{ $stock['bajo_minimo'] ?? 0 }}</span>
                                <span class="rounded-full bg-advertencia-50 px-2 py-0.5 text-advertencia-800">Con alerta {{ $stock['con_alerta'] ?? 0 }}</span>
                                @if ($stockGeneralHabilitado)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">Stocks asociados {{ $stock['asociados'] ?? 0 }}</span>
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">Stocks únicos {{ $stock['unicos'] ?? 0 }}</span>
                                @endif
                            </p>
                        </header>
                        <ul class="grid gap-x-6 gap-y-1 text-sm md:grid-cols-2 xl:grid-cols-3">
                            @forelse (array_slice($datos['stock_critico'], 0, 6) as $item)
                                @php
                                    $minimo = (float) $item['stock_minimo'];
                                    $nivel = $minimo > 0 ? max(0, min(100, (int) round(100 * (float) $item['cantidad'] / $minimo))) : 0;
                                @endphp
                                <li>
                                    <div class="flex justify-between gap-2">
                                        <span class="truncate text-slate-700">{{ $item['nombre'] }}@if ($stockGeneralHabilitado) <span class="text-slate-400">· {{ $item['tipo_stock'] === 'general' ? 'Asociado' : 'Único' }}</span>@endif</span>
                                        <span class="whitespace-nowrap text-xs text-slate-600"><strong class="text-peligro-700">{{ PresentacionVisual::decimal($item['cantidad']) }}</strong> de {{ PresentacionVisual::decimal($item['stock_minimo']) }} {{ PresentacionVisual::unidad($item['unidad']) }}</span>
                                    </div>
                                    <div class="mt-1 rounded-full bg-slate-100" style="height: 6px"><div class="h-full rounded-full" style="width: {{ max($nivel, 2) }}%; background: {{ $rojo }}"></div></div>
                                </li>
                            @empty
                                <li class="text-slate-400">No hay stock crítico.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
                <div class="min-w-0 space-y-3">
                    <section class="{{ $tarjeta }}">
                        <h2 class="{{ $titulo }} mb-2">Cuentas corrientes</h2>
                        @php
                            $vencidas = (int) ($cc['resumen']['cuotas_vencidas'] ?? 0);
                            $proximas = (int) ($cc['resumen']['cuotas_proximas'] ?? 0);
                            $totalCuotas = max(1, $vencidas + $proximas);
                        @endphp
                        <p class="text-xl font-bold text-slate-900">{{ $cc['resumen']['cuentas_con_deuda'] ?? 0 }} <span class="text-sm font-normal text-slate-500">cuentas con deuda</span></p>
                        <div class="mt-2 flex overflow-hidden rounded-full bg-slate-100" style="height: 8px" role="img" aria-label="Cuotas vencidas y próximas a vencer">
                            <span style="width: {{ round(100 * $vencidas / $totalCuotas, 1) }}%; background: {{ $rojo }}"></span>
                            <span style="width: {{ round(100 * $proximas / $totalCuotas, 1) }}%; background: {{ $naranja }}"></span>
                        </div>
                        <p class="mt-2 flex flex-wrap gap-3 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="width: 8px; height: 8px; background: {{ $rojo }}"></span>Vencidas <strong>{{ $vencidas }}</strong></span>
                            <span class="inline-flex items-center gap-1"><span class="inline-block rounded-full" style="width: 8px; height: 8px; background: {{ $naranja }}"></span>Próximas 7 días <strong>{{ $proximas }}</strong></span>
                        </p>
                        <ul class="mt-2 space-y-1 border-t border-slate-200 pt-2 text-sm">
                            @forelse ($cc['totales'] as $total)
                                <li class="flex justify-between"><span class="text-slate-600">Pendiente {{ $total['moneda_codigo'] }}</span><strong>{{ $total['saldo_formateado'] }}</strong></li>
                            @empty
                                <li class="text-slate-400">Sin saldos pendientes.</li>
                            @endforelse
                        </ul>
                        <a href="{{ route('cuentas-corrientes.index') }}" wire:navigate class="mt-2 inline-block text-xs text-marca-600 hover:underline">Ver cuentas corrientes</a>
                    </section>
                    <section class="{{ $tarjeta }}">
                        <h2 class="{{ $titulo }} mb-2">Clientes con más compras</h2>
                        <ol class="space-y-2">
                            @forelse ($datos['clientes'] as $cliente)
                                <li class="flex items-center gap-2 text-sm">
                                    <span class="min-w-0 flex-1 truncate text-slate-700" title="{{ $cliente['cliente'] }}">{{ $cliente['cliente'] }}</span>
                                    <span class="shrink-0 rounded-full bg-slate-100" style="width: 56px; height: 6px"><span class="block h-full rounded-full" style="width: {{ $g['clientes'][$loop->index] }}%; background: {{ $verde }}"></span></span>
                                    <span class="whitespace-nowrap text-xs text-slate-500">{{ $cliente['compras'] }} compras</span>
                                    <span class="whitespace-nowrap font-medium">{{ $cliente['total_formateado'] }}</span>
                                </li>
                            @empty
                                <li class="{{ $vacio }}">No hay actividad de clientes.</li>
                            @endforelse
                        </ol>
                    </section>
                </div>
                <div class="min-w-0 space-y-3">
                    <section class="{{ $tarjeta }}">
                        <h2 class="{{ $titulo }}">Días y horarios</h2>
                        <p class="{{ $subtitulo }} mb-2">Cuándo se vende más</p>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <div class="flex items-end gap-1" style="height: 80px" role="img" aria-label="Ventas por día de la semana">
                                    @foreach ($g['semana'] as $dia)
                                        <div class="flex h-full flex-1 flex-col items-center justify-end" title="{{ $dia['etiqueta'] }}: {{ $dia['ventas'] }} ventas">
                                            <span class="text-xs text-slate-600">{{ $dia['ventas'] ?: '' }}</span>
                                            <span class="block w-full rounded-t" style="height: {{ max($dia['porcentaje'], 3) }}%; background: {{ $dia['porcentaje'] === 100 && $dia['ventas'] > 0 ? $azul : $celeste }}; opacity: {{ $dia['porcentaje'] === 100 ? 1 : .7 }}"></span>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mt-1 flex gap-1 text-center text-xs text-slate-500">
                                    @foreach ($g['semana'] as $dia)
                                        <span class="flex-1">{{ $dia['etiqueta'] }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <div class="flex items-end" style="height: 80px; gap: 1px" role="img" aria-label="Ventas por hora del día">
                                    @foreach ($g['horas'] as $hora)
                                        <span class="block flex-1 rounded-t" title="{{ str_pad((string) $hora['hora'], 2, '0', STR_PAD_LEFT) }}:00 · {{ $hora['ventas'] }} ventas"
                                            style="height: {{ max($hora['porcentaje'], 3) }}%; background: {{ $hora['ventas'] > 0 ? $naranja : '#e2e8f0' }}"></span>
                                    @endforeach
                                </div>
                                <div class="mt-1 flex justify-between text-xs text-slate-500"><span>0 h</span><span>6 h</span><span>12 h</span><span>18 h</span><span>23 h</span></div>
                            </div>
                        </div>
                    </section>
                    <section class="{{ $tarjeta }}">
                        <h2 class="{{ $titulo }} mb-2">Productos con menor movimiento</h2>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse ($datos['productos_menor_movimiento'] as $producto)
                                @php
                                    $situacion = (int) $producto['es_nuevo'] === 1 ? 'Nuevo sin ventas' : ((int) $producto['ventas'] === 0 ? 'Sin ventas' : 'Baja rotación');
                                    $colorSituacion = (int) $producto['ventas'] === 0 ? 'bg-advertencia-50 text-advertencia-800' : 'bg-slate-100 text-slate-600';
                                @endphp
                                <li class="flex items-center justify-between gap-2 py-1.5" title="{{ $producto['codigo'] }} · {{ $producto['ventas'] }} ventas · {{ PresentacionVisual::decimal($producto['cantidad']) }} u">
                                    <span class="min-w-0 truncate text-slate-700">{{ $producto['producto'] }}</span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $colorSituacion }}">{{ $situacion }}</span>
                                </li>
                            @empty
                                <li class="{{ $vacio }}">No hay productos activos.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    @endif
</div>
