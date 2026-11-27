@php
    use Ventas\Core\Domain\Servicios\PresentacionVisual;

    $textoComparacion = static function (array $comparacion): string {
        $resultado = 'Sin cambios';
        $porcentaje = $comparacion['porcentaje'] ?? null;

        if ($comparacion['direccion'] === 'sube' && $porcentaje === null) {
            $resultado = '↑ Sin base anterior';
        } elseif ($porcentaje !== null && $comparacion['direccion'] !== 'igual') {
            $resultado = ($comparacion['direccion'] === 'sube' ? '↑ ' : '↓ ')
                .PresentacionVisual::decimal((string) abs($porcentaje), 1).' %';
        }

        return $resultado;
    };
@endphp
<div class="estadisticas-panel" data-panel-estadisticas>
    <div class="estadisticas-grid">
        <article class="estadistica-card">
            <div class="etiqueta">Ventas realizadas</div>
            <div class="valor">{{ $resumen['ventas'] }}</div>
            <div class="estadistica-comparacion {{ $resumen['comparacion_ventas']['direccion'] }}">{{ $textoComparacion($resumen['comparacion_ventas']) }}</div>
        </article>
        <article class="estadistica-card">
            <div class="etiqueta">Facturación</div>
            <div class="valor valor-multiple">
                @forelse ($resumen['monedas'] as $moneda)
                    <span>{{ $moneda['codigo'] }} · {{ $moneda['facturacion'] }}</span>
                    <small class="estadistica-comparacion {{ $moneda['comparacion_facturacion']['direccion'] }}">{{ $textoComparacion($moneda['comparacion_facturacion']) }}</small>
                @empty
                    <span>Sin ventas</span>
                @endforelse
            </div>
        </article>
        <article class="estadistica-card">
            <div class="etiqueta">Ganancia estimada</div>
            <div class="valor valor-multiple">
                @forelse ($resumen['monedas'] as $moneda)
                    <span>{{ $moneda['codigo'] }} · {{ $moneda['ganancia'] }}</span>
                @empty
                    <span>Sin ventas</span>
                @endforelse
            </div>
        </article>
        <article class="estadistica-card">
            <div class="etiqueta">Ticket promedio</div>
            <div class="valor valor-multiple">
                @forelse ($resumen['monedas'] as $moneda)
                    <span>{{ $moneda['codigo'] }} · {{ $moneda['ticket_promedio'] }}</span>
                    <small class="estadistica-comparacion {{ $moneda['comparacion_ticket']['direccion'] }}">{{ $textoComparacion($moneda['comparacion_ticket']) }}</small>
                @empty
                    <span>Sin ventas</span>
                @endforelse
            </div>
        </article>
        <article class="estadistica-card"><div class="etiqueta">Productos vendidos</div><div class="valor">{{ PresentacionVisual::decimal($resumen['unidades']) }}</div></article>
        <article class="estadistica-card"><div class="etiqueta">Clientes</div><div class="valor">{{ $resumen['clientes'] }}</div></article>
    </div>

    <div class="estadistica-seccion-doble">
        <article class="estadistica-bloque">
            <div class="estadistica-bloque-header"><h2>Evolución de ventas</h2><div class="estadistica-leyenda"><span><i class="leyenda-marca ventas"></i>Ventas</span><span><i class="leyenda-marca facturacion"></i>Facturación por moneda</span></div></div>
            @if (count($evolucion) > 0)
                <div class="grafico-barras" role="img" aria-label="Evolución de cantidad de ventas y facturación">
                    @foreach ($evolucion as $punto)
                        <div class="grafico-punto">
                            <div class="grafico-columnas">
                                <span class="grafico-barra" style="height: {{ $punto['altura_ventas'] }}%" title="{{ $punto['ventas'] }} ventas"></span>
                                <span class="grafico-barra facturacion" style="height: {{ $punto['altura_facturacion'] }}%" title="{{ $punto['moneda_codigo'] }} · {{ $punto['facturacion_formateada'] }}"></span>
                            </div>
                            <span class="grafico-etiqueta" title="{{ $punto['etiqueta'] }} · {{ $punto['moneda_codigo'] }}">{{ $punto['etiqueta'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="estadistica-vacio">No hay datos para el período seleccionado.</div>
            @endif
        </article>
        <article class="estadistica-bloque">
            <div class="estadistica-bloque-header"><h2>Ventas por forma de pago</h2></div>
            <div class="distribucion-lista">
                @forelse ($formas_pago as $forma)
                    <div class="distribucion-fila" title="{{ $forma['ventas'] }} ventas · {{ $forma['importe_formateado'] }}">
                        <div class="distribucion-meta"><span>{{ $forma['forma_pago'] }} · {{ $forma['moneda_codigo'] }}</span><strong>{{ PresentacionVisual::decimal((string) $forma['porcentaje'], 1) }} %</strong></div>
                        <div class="distribucion-pista"><div class="distribucion-barra" style="width: {{ min(100, $forma['porcentaje']) }}%"></div></div>
                    </div>
                @empty
                    <div class="estadistica-vacio">No hay datos para el período seleccionado.</div>
                @endforelse
            </div>
        </article>
    </div>

    <div class="estadistica-seccion-mitad">
        <article class="estadistica-bloque">
            <div class="estadistica-bloque-header"><h2>Ventas — período actual vs anterior</h2><div class="estadistica-leyenda"><span><i class="leyenda-marca actual"></i>Actual</span><span><i class="leyenda-marca anterior"></i>Anterior</span></div></div>
            @if (count($comparacion) > 0)
                <div class="grafico-barras" role="img" aria-label="Comparación de ventas con el período anterior">
                    @foreach ($comparacion as $punto)
                        <div class="grafico-punto">
                            <div class="grafico-columnas"><span class="grafico-barra" style="height: {{ $punto['altura_actual'] }}%" title="Actual: {{ $punto['actual'] }}"></span><span class="grafico-barra anterior" style="height: {{ $punto['altura_anterior'] }}%" title="Anterior: {{ $punto['anterior'] }}"></span></div>
                            <span class="grafico-etiqueta">{{ $punto['etiqueta'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="estadistica-vacio">No hay datos para el período seleccionado.</div>
            @endif
        </article>
        <article class="estadistica-bloque">
            <div class="estadistica-bloque-header"><h2>Comportamiento por día y horario</h2></div>
            <div class="row g-2">
                <div class="col-sm-6"><div class="small fw-semibold mb-1">Días más activos</div><div class="actividad-lista">@forelse ($actividad_temporal['dias'] as $dia)<div class="actividad-item"><span>{{ $dia['etiqueta'] }}</span><strong>{{ $dia['ventas'] }}</strong></div>@empty<div class="actividad-vacio">No hay datos.</div>@endforelse</div></div>
                <div class="col-sm-6"><div class="small fw-semibold mb-1">Franjas horarias</div><div class="actividad-lista">@forelse (array_slice($actividad_temporal['horas'], 0, 7) as $hora)<div class="actividad-item"><span>{{ $hora['etiqueta'] }}</span><strong>{{ $hora['ventas'] }}</strong></div>@empty<div class="actividad-vacio">No hay datos.</div>@endforelse</div></div>
            </div>
        </article>
    </div>

    <div class="estadistica-seccion-mitad">
        <article class="estadistica-bloque">
            <div class="estadistica-bloque-header"><h2>Top productos</h2></div>
            <div class="table-responsive estadistica-tabla-contenedor"><table class="table table-sm estadistica-tabla"><thead><tr><th>#</th><th>Producto</th><th>Código</th><th class="text-end">Cantidad</th><th class="text-end">Facturación</th><th class="text-end">Participación</th></tr></thead><tbody>
            @forelse ($productos_top as $producto)
                <tr><td>{{ $loop->iteration }}</td><td><span class="texto-truncado" title="{{ $producto['producto'] }}">{{ $producto['producto'] }}</span></td><td><span class="texto-truncado" title="{{ $producto['codigo'] }}">{{ $producto['codigo'] }}</span></td><td class="text-end">{{ PresentacionVisual::decimal($producto['cantidad']) }}</td><td class="text-end">{{ $producto['moneda_codigo'] }} · {{ $producto['facturacion_formateada'] }}</td><td class="text-end">{{ PresentacionVisual::decimal($producto['participacion'], 1) }} %</td></tr>
            @empty
                <tr><td colspan="6" class="estadistica-vacio">No hay productos vendidos.</td></tr>
            @endforelse
            </tbody></table></div>
        </article>
        <article class="estadistica-bloque">
            <div class="estadistica-bloque-header"><h2>Productos con menor movimiento</h2></div>
            <div class="table-responsive estadistica-tabla-contenedor"><table class="table table-sm estadistica-tabla"><thead><tr><th>Producto</th><th>Código</th><th class="text-end">Ventas</th><th class="text-end">Cantidad</th><th>Situación</th></tr></thead><tbody>
            @forelse ($productos_menor_movimiento as $producto)
                <tr><td><span class="texto-truncado" title="{{ $producto['producto'] }}">{{ $producto['producto'] }}</span></td><td><span class="texto-truncado" title="{{ $producto['codigo'] }}">{{ $producto['codigo'] }}</span></td><td class="text-end">{{ $producto['ventas'] }}</td><td class="text-end">{{ PresentacionVisual::decimal($producto['cantidad']) }}</td><td><span class="badge text-bg-{{ (int) $producto['ventas'] === 0 ? 'warning' : 'secondary' }}">{{ (int) $producto['es_nuevo'] === 1 ? 'Nuevo sin ventas' : ((int) $producto['ventas'] === 0 ? 'Sin ventas' : 'Baja rotación') }}</span></td></tr>
            @empty
                <tr><td colspan="5" class="estadistica-vacio">No hay productos activos.</td></tr>
            @endforelse
            </tbody></table></div>
        </article>
    </div>

    <article class="estadistica-bloque">
        <div class="estadistica-bloque-header"><h2>Clientes con mayor actividad</h2></div>
        <div class="table-responsive estadistica-tabla-contenedor"><table class="table table-sm estadistica-tabla"><thead><tr><th>Cliente</th><th class="text-end">Compras</th><th class="text-end">Total comprado</th><th>Última compra</th></tr></thead><tbody>
        @forelse ($clientes as $cliente)
            <tr><td><span class="texto-truncado" title="{{ $cliente['cliente'] }}">{{ $cliente['cliente'] }}</span></td><td class="text-end">{{ $cliente['compras'] }}</td><td class="text-end">{{ $cliente['moneda_codigo'] }} · {{ $cliente['total_formateado'] }}</td><td>{{ date('d/m/Y H:i', strtotime($cliente['ultima_compra'])) }}</td></tr>
        @empty
            <tr><td colspan="4" class="estadistica-vacio">No hay actividad de clientes.</td></tr>
        @endforelse
        </tbody></table></div>
    </article>

    <article class="estadistica-bloque">
        <div class="estadistica-bloque-header"><h2>Situación actual de stock</h2></div>
        <div class="stock-resumen {{ $stockGeneralHabilitado ? '' : 'sin-tipos' }}">
            <div class="mini-dato critico"><span>Productos sin stock</span><strong>{{ $stock['productos_sin_stock'] ?? 0 }}</strong></div>
            <div class="mini-dato alerta"><span>Bajo mínimo</span><strong>{{ $stock['bajo_minimo'] ?? 0 }}</strong></div>
            <div class="mini-dato alerta"><span>Con alerta</span><strong>{{ $stock['con_alerta'] ?? 0 }}</strong></div>
            @if ($stockGeneralHabilitado)
                <div class="mini-dato"><span>Stocks asociados</span><strong>{{ $stock['asociados'] ?? 0 }}</strong></div>
                <div class="mini-dato"><span>Stocks únicos</span><strong>{{ $stock['unicos'] ?? 0 }}</strong></div>
            @endif
        </div>
        <div class="table-responsive"><table class="table table-sm estadistica-tabla"><thead><tr><th>Producto / stock</th>@if ($stockGeneralHabilitado)<th>Tipo</th>@endif<th class="text-end">Actual</th><th class="text-end">Mínimo</th><th class="text-end">Diferencia</th></tr></thead><tbody>
        @forelse ($stock_critico as $item)
            <tr><td><span class="texto-truncado" title="{{ $item['nombre'] }}">{{ $item['nombre'] }}</span></td>@if ($stockGeneralHabilitado)<td><x-badge-tipo-stock :asociado="$item['tipo_stock'] === 'general'" /></td>@endif<td class="text-end">{{ PresentacionVisual::decimal($item['cantidad']) }} {{ PresentacionVisual::unidad($item['unidad']) }}</td><td class="text-end">{{ PresentacionVisual::decimal($item['stock_minimo']) }}</td><td class="text-end text-danger">{{ PresentacionVisual::decimal($item['diferencia']) }}</td></tr>
        @empty
            <tr><td colspan="{{ $stockGeneralHabilitado ? 5 : 4 }}" class="estadistica-vacio">No hay stock crítico.</td></tr>
        @endforelse
        </tbody></table></div>
    </article>

    <article class="estadistica-bloque">
        <div class="estadistica-bloque-header"><h2>Cuentas corrientes</h2></div>
        <div class="cuentas-resumen">
            <div class="mini-dato alerta"><span>Cuentas con deuda</span><strong>{{ $cuentas_corrientes['resumen']['cuentas_con_deuda'] ?? 0 }}</strong></div>
            <div class="mini-dato critico"><span>Cuotas vencidas</span><strong>{{ $cuentas_corrientes['resumen']['cuotas_vencidas'] ?? 0 }}</strong></div>
            <div class="mini-dato alerta"><span>Cuotas próximas (7 días)</span><strong>{{ $cuentas_corrientes['resumen']['cuotas_proximas'] ?? 0 }}</strong></div>
            @foreach ($cuentas_corrientes['totales'] as $total)
                <div class="mini-dato"><span>Pendiente {{ $total['moneda_codigo'] }}</span><strong>{{ $total['saldo_formateado'] }}</strong></div>
            @endforeach
        </div>
    </article>
</div>
