{{-- Aviso dentro de la página (UI-001): exito, error, advertencia o info. --}}
@props(['tipo' => 'info'])
@php
    $estilos = [
        'exito' => 'bg-exito-50 text-exito-800 ring-exito-200',
        'error' => 'bg-peligro-50 text-peligro-800 ring-peligro-200',
        'advertencia' => 'bg-advertencia-50 text-advertencia-800 ring-advertencia-200',
        'info' => 'bg-info-50 text-info-800 ring-info-200',
    ];
    $iconos = ['exito' => 'check', 'error' => 'alerta', 'advertencia' => 'alerta', 'info' => 'info'];
    $tipoValido = array_key_exists($tipo, $estilos) ? $tipo : 'info';
@endphp
<div role="{{ $tipoValido === 'error' ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-lg p-3 text-sm ring-1 ring-inset', $estilos[$tipoValido]]) }}>
    <x-ui.icono :nombre="$iconos[$tipoValido]" class="mt-0.5 size-5 shrink-0" />
    <div class="min-w-0 flex-1 font-medium">{{ $slot }}</div>
</div>
