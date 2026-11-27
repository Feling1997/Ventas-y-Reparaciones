{{-- Botón común (UI-001). accion: nombre del método Livewire; mientras corre muestra carga y queda deshabilitado (sin doble envío). --}}
@props(['variante' => 'primario', 'tipo' => 'button', 'accion' => null])
@php
    $variantes = [
        'primario' => 'bg-marca-600 text-white hover:bg-marca-700',
        'secundario' => 'bg-white text-slate-800 ring-1 ring-inset ring-slate-300 hover:bg-slate-50',
        'peligro' => 'bg-peligro-600 text-white hover:bg-peligro-700',
        'enlace' => 'bg-transparent text-marca-700 hover:bg-marca-50',
    ];
@endphp
<button type="{{ $tipo }}"
    {{ $attributes->class([
        'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold shadow-sm transition',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-marca-600',
        'disabled:cursor-not-allowed disabled:opacity-60',
        $variantes[$variante] ?? $variantes['primario'],
    ]) }}
    @if ($accion) wire:loading.attr="disabled" wire:target="{{ $accion }}" @endif>
    @if ($accion)
        <span wire:loading wire:target="{{ $accion }}" class="size-4 animate-spin rounded-full border-2 border-current border-r-transparent" aria-hidden="true"></span>
        <span wire:loading wire:target="{{ $accion }}" class="sr-only">Procesando</span>
    @endif
    {{ $slot }}
</button>
