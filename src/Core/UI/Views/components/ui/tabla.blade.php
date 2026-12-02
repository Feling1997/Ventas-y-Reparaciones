{{-- Tabla (UI-001). Slot "encabezado" con las celdas <th> y slot principal con las filas <tr>.
     UI-041: lista como el explorador de Windows (clic marca la fila, flechas la mueven, una letra va a la fila que empieza así,
     Enter aprieta el botón de la fila marcado con data-abrir);
     los métodos están en el x-data del layout (DEC-2026-11-30-01). Con «por-letra» la letra busca en todas las páginas
     (el componente usa ConBusquedaPorLetra). --}}
@props(['titulo', 'porLetra' => false])
<div {{ $attributes->class('overflow-x-auto rounded-xl ring-1 ring-slate-200') }}>
    <table data-lista="{{ $titulo }}" @if ($porLetra) data-por-letra @endif x-on:click="clicLista($event)" x-on:keydown="teclaLista($event)" class="min-w-full divide-y divide-slate-200 bg-white text-left text-sm">
        <caption class="sr-only">{{ $titulo }}</caption>
        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 [&_th]:px-4 [&_th]:py-3">
            <tr>{{ $encabezado }}</tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-slate-800 [&_td]:px-4 [&_td]:py-3 [&_tr:hover]:bg-slate-50">
            {{ $slot }}
        </tbody>
    </table>
</div>
