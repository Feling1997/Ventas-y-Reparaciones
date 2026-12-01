{{-- Formulario de carga (UI-036). Por defecto es una ventana flotante sobre el listado (ediciones, ajustes, cobros, entregas,
     altas que no están en el menú lateral). Con "en-pagina" va en la pantalla, a todo el ancho y en el lugar del listado:
     solo para lo que se abre desde el menú lateral y las altas de Usuarios y Monedas; su título lo pone la pantalla en la barra de arriba. "cerrar" es el método que lo
     cierra (también con Esc); "ancho" es el ancho máximo de la ventana. Al aparecer, el layout base pone el foco en su primer campo. --}}
@props(['abierto' => false, 'titulo', 'cerrar' => null, 'enPagina' => false, 'ancho' => 'max-w-6xl'])
@if ($abierto)
    @php $idTitulo = 'formulario-' . md5($titulo); @endphp
    @if ($enPagina)
        {{-- En la página no lleva título propio: lo pone la pantalla en la barra de arriba (UI-037). --}}
        <section data-formulario wire:key="{{ $idTitulo }}" aria-label="{{ $titulo }}" @if ($cerrar) wire:keydown.escape="{{ $cerrar }}" @endif
            {{ $attributes->class('rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200') }}>
            <div class="text-sm text-slate-700">{{ $slot }}</div>
            <x-ui.error-general class="mt-3" />
            @isset($pie)
                <div class="mt-3 flex flex-wrap justify-end gap-2">{{ $pie }}</div>
            @endisset
        </section>
    @else
        <div data-formulario wire:key="{{ $idTitulo }}" class="fixed inset-0 z-40 flex items-end justify-center bg-slate-900/50 p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="{{ $idTitulo }}" @if ($cerrar) wire:keydown.escape="{{ $cerrar }}" @endif>
            <div {{ $attributes->class(['max-h-[90dvh] w-full overflow-y-auto rounded-xl bg-white p-4 shadow-xl ring-1 ring-slate-200', $ancho]) }}>
                <header class="mb-3 flex items-center justify-between gap-3">
                    <h2 id="{{ $idTitulo }}" class="text-base font-semibold text-slate-900">{{ $titulo }}</h2>
                    @if ($cerrar)
                        <button type="button" wire:click="{{ $cerrar }}" class="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="Cerrar" tabindex="-1">
                            <x-ui.icono nombre="cerrar" class="size-5" />
                        </button>
                    @endif
                </header>
                <div class="text-sm text-slate-700">{{ $slot }}</div>
            <x-ui.error-general class="mt-3" />
                @isset($pie)
                    <div class="mt-3 flex flex-wrap justify-end gap-2">{{ $pie }}</div>
                @endisset
            </div>
        </div>
    @endif
@endif
