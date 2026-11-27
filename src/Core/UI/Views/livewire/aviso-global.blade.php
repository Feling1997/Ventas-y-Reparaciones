{{-- Aviso global (UI-001). Los avisos de éxito se cierran solos a los 6 segundos; los de error quedan hasta cerrarlos. --}}
@php
    $estilos = [
        'exito' => 'bg-exito-50 text-exito-800 ring-exito-200',
        'error' => 'bg-peligro-50 text-peligro-800 ring-peligro-200',
        'advertencia' => 'bg-advertencia-50 text-advertencia-800 ring-advertencia-200',
        'info' => 'bg-info-50 text-info-800 ring-info-200',
    ];
    $iconos = ['exito' => 'check', 'error' => 'alerta', 'advertencia' => 'alerta', 'info' => 'info'];
@endphp
<div class="pointer-events-none fixed inset-x-0 top-16 z-50 flex justify-center px-3" aria-live="polite">
    @if ($mensaje !== '')
        <div role="{{ $tipo === 'error' ? 'alert' : 'status' }}" data-aviso-tipo="{{ $tipo }}"
            class="pointer-events-auto flex w-full max-w-xl items-start gap-3 rounded-lg p-3 text-sm shadow-lg ring-1 ring-inset {{ $estilos[$tipo] ?? $estilos['info'] }}"
            @if ($tipo === 'exito') wire:poll.6s="cerrar" @endif>
            <x-ui.icono :nombre="$iconos[$tipo] ?? 'info'" class="mt-0.5 size-5 shrink-0" />
            <p class="min-w-0 flex-1 font-semibold break-words">{{ $mensaje }}</p>
            <button type="button" wire:click="cerrar" class="rounded-md p-1 opacity-75 hover:bg-black/5 hover:opacity-100" aria-label="Cerrar aviso">
                <x-ui.icono nombre="cerrar" class="size-4" />
            </button>
        </div>
    @endif
</div>
