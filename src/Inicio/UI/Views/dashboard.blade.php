<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <base target="_parent">
    <title>Inicio · Resumen del negocio</title>
    <link rel="stylesheet" href="{{ asset('vendor/adminlte4/plugins/source-sans-3/index.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte4/plugins/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte4/dist/css/adminlte.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inicio.css') }}">
</head>
<body class="inicio-dashboard">
    {{-- Estructura del Dashboard v4.10.0: small-box, columnas 7/5, card y direct-chat. --}}
    <div class="app-content-header">
        <div class="container-fluid"><div class="row">
            <div class="col-sm-6"><h1 class="mb-0 fs-3">Inicio</h1><p class="text-body-secondary mb-0">Resumen general del negocio</p></div>
            <div class="col-sm-6 text-sm-end">{{ $inicio['fecha'] }}<small class="d-block text-body-secondary">{{ $inicio['zona'] }}</small></div>
        </div></div>
    </div>
    <div class="app-content"><div class="container-fluid">
        @if ($inicio['error_acceso'])<p class="text-danger" role="status">No se pudieron verificar los accesos. Volvé a cargar Inicio.</p>@endif
        <div class="row" aria-label="Indicadores del día">
        @foreach ($inicio['tarjetas'] as $tarjeta)
            <div class="col-lg-3 col-6">
                <div class="small-box {{ ['azul' => 'text-bg-primary', 'verde' => 'text-bg-success', 'ambar' => 'text-bg-warning', 'neutro' => 'text-bg-secondary'][$tarjeta['color']] }}">
                    <div class="inner">
                        @if ($tarjeta['estado'] === 'error')<h3 class="fs-5">No disponible</h3><p>No se pudo consultar este indicador.</p>
                        @else
                            @forelse ($tarjeta['valores'] as $valor)<h3 class="inicio-valor">{{ $valor }}</h3>@empty <p>Sin ventas registradas hoy.</p>@endforelse
                        @endif
                        <p>{{ $tarjeta['titulo'] }}</p>
                    </div>
                    @include('inicio::componentes.icono-'.($loop->index % 4))
                    <div class="small-box-footer">{{ $inicio['fecha'] }}</div>
                </div>
            </div>
        @endforeach
        </div>
        <div class="row">
            <div class="col-lg-7 connectedSortable">
                @if ($inicio['grafico'] !== null)
                <section class="card mb-4" aria-labelledby="inicio-tendencia">
                    <div class="card-header"><h2 class="card-title" id="inicio-tendencia">Ventas de los últimos 7 días</h2></div>
                    <div class="card-body">
                        <p class="small text-body-secondary">Cantidad de operaciones · incluye hoy</p>
                        @if ($inicio['grafico']['estado'] === 'error')<p class="text-danger" role="status">No se pudo consultar la evolución de ventas.</p>
                        @else
                            @if ($inicio['grafico']['datos']['total'] === 0)<p class="text-body-secondary">Sin ventas registradas en los últimos 7 días.</p>@endif
                            <div class="position-relative inicio-altura-grafico"><canvas id="revenue-chart" role="img" aria-label="Cantidad diaria de ventas"></canvas></div>
                            <details class="mt-2"><summary>Ver cantidades por día</summary><ul>
                            @foreach ($inicio['grafico']['datos']['dias'] as $dia)<li>{{ $dia['etiqueta'] }}: {{ $dia['ventas'] }} ventas</li>@endforeach
                            </ul></details>
                            <script type="application/json" id="inicio-datos-grafico">{!! json_encode($inicio['grafico']['datos']['dias'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
                        @endif
                    </div>
                    @if ($inicio['estadisticas_url'])<div class="card-footer"><a href="{{ $inicio['estadisticas_url'] }}">Ver Estadísticas <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div>@endif
                </section>
                @endif
                @if ($inicio['actividad'] !== null)
                <section class="card direct-chat direct-chat-primary mb-4">
                    <div class="card-header"><h2 class="card-title">Actividad reciente</h2>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Contraer actividad reciente"><i data-lte-icon="expand" class="bi bi-plus-lg"></i><i data-lte-icon="collapse" class="bi bi-dash-lg"></i></button></div>
                    </div>
                    @include('inicio::componentes.actividad')
                </section>
                @endif
            </div>
            <div class="col-lg-5 connectedSortable">
                @if ($inicio['accesos'])
                <section class="card text-white bg-primary bg-gradient border-primary mb-4">
                    <div class="card-header border-0"><h2 class="card-title">Accesos rápidos</h2>
                        <div class="card-tools"><button type="button" class="btn btn-primary btn-sm" data-lte-toggle="card-collapse" aria-label="Contraer accesos rápidos"><i data-lte-icon="expand" class="bi bi-plus-lg"></i><i data-lte-icon="collapse" class="bi bi-dash-lg"></i></button></div>
                    </div>
                    <div class="card-body"><div class="row g-3">
                        @foreach ($inicio['accesos'] as $acceso)<div class="col-6"><a class="btn btn-outline-light w-100 h-100" href="{{ $acceso['url'] }}"><i class="bi {{ $acceso['icono'] }} d-block fs-3 mb-2" aria-hidden="true"></i>{{ $acceso['titulo'] }}</a></div>@endforeach
                    </div></div>
                </section>
                @endif
                @if ($inicio['stock'] !== null)
                <section class="card mb-4"><div class="card-header"><h2 class="card-title">Atención al stock</h2></div><div class="card-body">
                    @if ($inicio['stock']['estado'] === 'error')<p class="text-danger mb-0">No se pudo comprobar el stock crítico.</p>
                    @elseif ($inicio['stock']['cantidad'] > 0)<p><i class="bi bi-exclamation-triangle text-warning me-2" aria-hidden="true"></i>{{ $inicio['stock']['cantidad'] }} producto(s) en el mínimo de stock o por debajo.</p>
                    @if ($inicio['stock']['url'])<a href="{{ $inicio['stock']['url'] }}">Revisar stock <i class="bi bi-arrow-right" aria-hidden="true"></i></a>@endif
                    @else<p class="text-body-secondary mb-0">No se encontraron productos con stock crítico.</p>@endif
                </div></section>
                @endif
            </div>
        </div>
        @if (!$inicio['tarjetas'] && !$inicio['error_acceso'])
        <section class="card"><div class="card-body"><h2 class="h5">Bienvenido al sistema</h2><p class="mb-0">{{ $inicio['accesos'] ? 'Usá los accesos disponibles para comenzar.' : 'No hay secciones disponibles con tus permisos y la configuración actual.' }}</p></div></section>
        @endif
    </div></div>
    <script src="{{ asset('vendor/adminlte4/plugins/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/adminlte4/dist/js/adminlte.js') }}"></script>
    <script src="{{ asset('vendor/adminlte4/plugins/chartjs/dist/chart.umd.min.js') }}"></script>
    <script src="{{ asset('vendor/adminlte4/chart-theme.original.js') }}"></script>
    <script src="{{ asset('js/inicio-dashboard.js') }}"></script>
</body>
</html>
