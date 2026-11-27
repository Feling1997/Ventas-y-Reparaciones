{{--
    Botón común (UI-001), con el estilo compacto que tenía el sistema antes (azul #0d6efd, texto normal,
    esquinas de 6 px, borde de 1 px y sin sombra). accion: nombre del método Livewire; mientras corre
    muestra carga y queda deshabilitado (sin doble envío).
    Variantes: primario, secundario (blanco con borde gris), contorno (borde azul), peligro, exito, enlace.
--}}
@props(['variante' => 'primario', 'tipo' => 'button', 'accion' => null])
@php
    $variantes = [
        'primario' => 'border-marca-600 bg-marca-600 text-white hover:border-marca-800 hover:bg-marca-700',
        'secundario' => 'border-[#ced4da] bg-white text-[#212529] hover:bg-[#f8f9fa]',
        'contorno' => 'border-marca-600 bg-transparent text-marca-600 hover:bg-marca-600 hover:text-white',
        'peligro' => 'border-[#dc3545] bg-[#dc3545] text-white hover:border-[#b02a37] hover:bg-[#bb2d3b]',
        'exito' => 'border-[#198754] bg-[#198754] text-white hover:border-[#146c43] hover:bg-[#157347]',
        'enlace' => 'border-transparent bg-transparent text-marca-600 hover:underline',
    ];
@endphp
<button type="{{ $tipo }}"
    {{ $attributes->class([
        'inline-flex items-center justify-center gap-1.5 rounded-md border px-2.5 py-1 text-[13px] leading-5 font-normal transition-colors',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-marca-600',
        'disabled:pointer-events-none disabled:opacity-65',
        $variantes[$variante] ?? $variantes['primario'],
    ]) }}
    @if ($accion) wire:loading.attr="disabled" wire:target="{{ $accion }}" @endif>
    @if ($accion)
        <span wire:loading wire:target="{{ $accion }}" class="size-3.5 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
        <span wire:loading wire:target="{{ $accion }}" class="sr-only">Procesando</span>
    @endif
    {{ $slot }}
</button>
