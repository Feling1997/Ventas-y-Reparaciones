{{-- Modal controlado por Livewire (UI-001): se muestra mientras "abierto" es verdadero; "cerrar" es el método que lo cierra (también con Esc);
     "ancho" es la clase de ancho máximo. Al abrirse, el layout base pone el foco en su primer campo (UI-025). Sin JavaScript propio. --}}
@props(['abierto' => false, 'titulo', 'cerrar' => null, 'ancho' => 'max-w-md'])
@if ($abierto)
    @php $idTitulo = 'modal-' . md5($titulo); @endphp
    <div class="fixed inset-0 z-40 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="{{ $idTitulo }}" @if ($cerrar) wire:keydown.escape="{{ $cerrar }}" @endif>
        <div {{ $attributes->class(['max-h-[90dvh] w-full overflow-y-auto rounded-xl bg-white p-6 shadow-xl ring-1 ring-slate-200', $ancho]) }}>
            <div class="mb-4 flex items-start justify-between gap-4">
                <h2 id="{{ $idTitulo }}" class="text-lg font-semibold text-slate-900">{{ $titulo }}</h2>
                @if ($cerrar)
                    <button type="button" wire:click="{{ $cerrar }}" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="Cerrar">
                        <x-ui.icono nombre="cerrar" class="size-5" />
                    </button>
                @endif
            </div>
            <div class="text-sm text-slate-700">{{ $slot }}</div>
            <x-ui.error-general class="mt-3" />
            @isset($pie)
                <div class="mt-6 flex flex-wrap justify-end gap-2">{{ $pie }}</div>
            @endisset
        </div>
    </div>
@endif
