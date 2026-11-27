@extends('core::layouts.app')
@section('titulo', 'Diagnóstico del sistema')
@section('contenido')
@php
    $etiquetas = ['OK' => '✓ Correcto', 'WARNING' => '! Atención', 'PENDIENTE' => '! Pendiente', 'ERROR' => '✕ Error'];
    $colores = ['OK' => 'success', 'WARNING' => 'warning', 'PENDIENTE' => 'warning', 'ERROR' => 'danger'];
@endphp
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
        <div><h1 class="h3">Diagnóstico del sistema</h1><p class="text-muted mb-0">Versión {{ $diagnostico['version'] }} · Modo {{ $diagnostico['modo'] }}</p></div>
        <a class="btn btn-outline-secondary" href="{{ route('sistema.diagnostico') }}">Actualizar diagnóstico</a>
    </div>
    <div class="erp-card p-3 mb-3 border-start border-4 border-{{ $colores[$diagnostico['estado_general']] }}">
        <small class="text-muted">Estado actual</small>
        <h2 class="h5 mb-0 mt-1">{{ ['OK' => '✓ Sistema funcionando correctamente', 'WARNING' => '! Requiere atención', 'ERROR' => '✕ Se detectaron problemas actuales'][$diagnostico['estado_general']] }}</h2>
    </div>
    <div class="row g-3 mb-4">
        @foreach ($diagnostico['tarjetas'] as $tarjeta)
        <div class="col-sm-6 col-xl-3"><section class="erp-card p-3 h-100">
            <h2 class="h6">{{ $tarjeta['nombre'] }}</h2>
            <span class="badge text-bg-{{ $colores[$tarjeta['estado']] }}">{{ $etiquetas[$tarjeta['estado']] }}</span>
            <p class="small text-muted mt-2 mb-0">{{ $tarjeta['cantidad'] }} comprobación(es) actual(es).</p>
        </section></div>
        @endforeach
    </div>
    @if ($diagnostico['problemas_actuales'])
    <section class="erp-card p-3 mb-3"><h2 class="h5">Problemas actuales</h2>
        @foreach ($diagnostico['problemas_actuales'] as $problema)
        <div class="border-bottom py-2"><strong>{{ $problema['nombre'] }}</strong> <span class="badge text-bg-{{ $colores[$problema['estado']] }}">{{ $etiquetas[$problema['estado']] }}</span>
            @foreach ($problema['detalle'] as $detalle)<p class="mb-1 small">{{ $detalle['nombre'] }}: {{ $detalle['mensaje'] ?: $etiquetas[$detalle['estado']] }}</p>@endforeach
            <p class="small text-muted mb-1">{{ $problema['recomendacion'] }}</p>
        </div>
        @endforeach
    </section>
    @endif
    <section class="erp-card p-3 mb-3"><h2 class="h5">Incidentes históricos</h2>
        <p class="small text-muted">Estos registros de Reparaciones conservan lo ocurrido. No equivalen a comprobaciones actuales fallidas ni confirman por sí solos si la causa sigue presente.</p>
        <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Fecha</th><th>Módulo / acción</th><th>Descripción</th><th>Severidad</th><th>Estado</th></tr></thead><tbody>
        @forelse ($diagnostico['historial'] as $evento)
        <tr><td>{{ $evento['fecha'] }}</td><td>{{ $evento['modulo'] }} / {{ $evento['accion'] }}</td><td>{{ $evento['descripcion'] }}</td><td>{{ $evento['severidad'] }}</td><td>{{ $evento['estado'] }}</td></tr>
        @empty <tr><td colspan="5">Sin incidentes críticos registrados.</td></tr> @endforelse
        </tbody></table></div>
    </section>
    <details class="erp-card p-3"><summary>Ver detalle técnico de las comprobaciones</summary>
        <pre class="small mt-3 mb-0" style="white-space:pre-wrap">{{ json_encode($diagnostico['detalle_tecnico'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
    </details>
</div>
@endsection
