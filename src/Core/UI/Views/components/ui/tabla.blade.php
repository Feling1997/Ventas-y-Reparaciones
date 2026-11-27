{{-- Tabla (UI-001). Slot "encabezado" con las celdas <th> y slot principal con las filas <tr>. --}}
@props(['titulo'])
<div {{ $attributes->class('overflow-x-auto rounded-xl ring-1 ring-slate-200') }}>
    <table class="min-w-full divide-y divide-slate-200 bg-white text-left text-sm">
        <caption class="sr-only">{{ $titulo }}</caption>
        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 [&_th]:px-4 [&_th]:py-3">
            <tr>{{ $encabezado }}</tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-slate-800 [&_td]:px-4 [&_td]:py-3 [&_tr:hover]:bg-slate-50">
            {{ $slot }}
        </tbody>
    </table>
</div>
