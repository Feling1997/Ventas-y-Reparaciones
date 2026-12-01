{{-- Impresión en la misma ventana (pedido del 2026-11-30; UI-032): carga el documento en un marco invisible y el
     documento abre el diálogo de impresión de Chrome (imprimir, guardar en PDF o cancelar). Se vuelve a cargar cuando
     cambia la dirección o cuando se pide de nuevo (vez). --}}
@props(['url' => null, 'vez' => 0])
@if ($url)
    <iframe wire:key="imprimir-{{ md5($url) }}-{{ $vez }}" src="{{ $url }}" title="Impresión" tabindex="-1" aria-hidden="true"
        style="position: fixed; right: 0; bottom: 0; width: 0; height: 0; border: 0"></iframe>
@endif
