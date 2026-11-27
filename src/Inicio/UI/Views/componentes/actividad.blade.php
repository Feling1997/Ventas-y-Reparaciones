    @if ($inicio['actividad'] !== null)
    <section class="card-body" aria-labelledby="inicio-actividad"><h2 class="h6 mb-1" id="inicio-actividad">Actividad reciente</h2><p class="small text-muted">Últimas 5 ventas de los últimos 7 días</p>
        @if ($inicio['actividad']['estado'] === 'error')<p class="inicio-error mb-0">No se pudo consultar la actividad reciente.</p>
        @elseif (!$inicio['actividad']['datos'])<p class="text-muted mb-0">No hay actividad reciente.</p>
        @else<div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th scope="col">Fecha/hora</th><th scope="col">Venta</th><th scope="col">Cliente</th><th scope="col" class="text-end">Total</th><th scope="col">Estado</th></tr></thead><tbody>
            @foreach ($inicio['actividad']['datos'] as $venta)<tr><td class="text-nowrap">{{ $venta['fecha'] }}</td><td>@if ($venta['url'])<a href="{{ $venta['url'] }}">Nº {{ $venta['id'] }}</a>@else Nº {{ $venta['id'] }}@endif</td><td>{{ $venta['cliente'] }}</td><td class="text-end text-nowrap">{{ $venta['total'] }}</td><td><span class="badge text-bg-light">{{ $venta['estado'] }}</span></td></tr>@endforeach
        </tbody></table></div>@endif
    </section>
    @endif
