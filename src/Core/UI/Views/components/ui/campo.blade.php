{{-- Campo de formulario con etiqueta, ayuda y error (UI-001). Los atributos extra (wire:model, autofocus...) van al control.
     obligatorio: asterisco rojo y aria-required (sin el atributo HTML required, que muestra un globo flotante del navegador). --}}
@props(['etiqueta', 'nombre', 'tipo' => 'text', 'ayuda' => null, 'error' => null, 'obligatorio' => false])
@php
    $id = $attributes->get('id', 'campo-' . str_replace(['.', '[', ']'], '-', $nombre));
    $mensajeError = $error ?? (isset($errors) ? $errors->first($nombre) : null);
    $describe = trim(($ayuda ? $id . '-ayuda ' : '') . ($mensajeError ? $id . '-error' : ''));
@endphp
<div class="space-y-1">
    <label for="{{ $id }}" class="block text-sm font-medium text-slate-800">{{ $etiqueta }}@if ($obligatorio)<span class="text-peligro-600" aria-hidden="true"> *</span>@endif</label>
    @if ($tipo === 'select')
        <select id="{{ $id }}" name="{{ $nombre }}"
            @if ($describe !== '') aria-describedby="{{ $describe }}" @endif
            @if ($mensajeError) aria-invalid="true" @endif
            @if ($obligatorio) aria-required="true" @endif
            {{ $attributes->except('id')->class([
                'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 ring-1 ring-inset focus:ring-2 focus:ring-marca-600',
                'ring-2 ring-peligro-600 bg-peligro-50' => $mensajeError,
                'ring-slate-300' => ! $mensajeError,
            ]) }}>{{ $slot }}</select>
    @else
        <input id="{{ $id }}" name="{{ $nombre }}" type="{{ $tipo }}"
            @if ($describe !== '') aria-describedby="{{ $describe }}" @endif
            @if ($mensajeError) aria-invalid="true" @endif
            @if ($obligatorio) aria-required="true" @endif
            {{ $attributes->except('id')->class([
                'block w-full rounded-lg border-0 bg-white px-3 py-2 text-sm text-slate-900 ring-1 ring-inset placeholder:text-slate-400 focus:ring-2 focus:ring-marca-600',
                'ring-2 ring-peligro-600 bg-peligro-50' => $mensajeError,
                'ring-slate-300' => ! $mensajeError,
            ]) }}>
    @endif
    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-xs text-slate-600">{{ $ayuda }}</p>
    @endif
    @if ($mensajeError)
        <p id="{{ $id }}-error" class="text-xs font-medium text-peligro-700">{{ $mensajeError }}</p>
    @endif
</div>
