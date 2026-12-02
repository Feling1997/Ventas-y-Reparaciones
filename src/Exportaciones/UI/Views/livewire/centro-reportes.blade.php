{{-- Exportaciones › Centro de reportes (UI-017). Sin JavaScript propio. --}}
@php
    $control = 'rounded-md border border-[#ced4da] bg-white px-2 py-1 text-[13px]';
    $enlace = 'inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]';
    // Tres columnas parejas (UI-042): cada grupo va a la columna más corta, así todo entra a 1920x950 sin desplazarse.
    $columnas = [[], [], []];
    $alturas = [0, 0, 0];
    foreach ($catalogo as $indice => $categoria) {
        $corta = array_keys($alturas, min($alturas))[0];
        $columnas[$corta][$indice] = $categoria;
        $alturas[$corta] += count($categoria['reportes']) + 2;
    }
@endphp
<div class="space-y-3">
    <form wire:submit.prevent class="flex flex-wrap items-end gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
        <label class="text-xs text-slate-600">Desde <input type="date" wire:model.live="desde" class="{{ $control }} block"></label>
        <label class="text-xs text-slate-600">Hasta <input type="date" wire:model.live="hasta" class="{{ $control }} block"></label>
        <label class="text-xs text-slate-600">Cliente <input type="search" wire:model.live.debounce.400ms="cliente" placeholder="Todos" autocomplete="off" class="{{ $control }} block w-48"></label>
        <label class="text-xs text-slate-600">Producto <input type="search" wire:model.live.debounce.400ms="producto" placeholder="Todos" autocomplete="off" class="{{ $control }} block w-48"></label>
        <label class="text-xs text-slate-600">Lista de precios
            <select wire:model.live="listaPrecio" class="{{ $control }} block">
                <option value="todas">Todas</option>
                <option value="publica">Pública</option>
                <option value="mayorista">Mayorista</option>
            </select>
        </label>
        <x-ui.boton variante="secundario" wire:click="limpiar" accion="limpiar">Limpiar</x-ui.boton>
    </form>

    <div class="grid items-start gap-3 md:grid-cols-2 xl:grid-cols-3">
        @foreach (array_filter($columnas) as $numero => $columna)
        <div wire:key="columna-{{ $numero }}" class="min-w-0 space-y-3">
        @foreach ($columna as $indice => $categoria)
            <section wire:key="categoria-{{ $indice }}" class="rounded-xl bg-white p-3 ring-1 ring-slate-200">
                <h2 class="mb-1 border-b border-slate-200 pb-1 text-sm font-semibold">{{ $categoria['titulo'] }}</h2>
                <ul class="divide-y divide-slate-100">
                    @foreach ($categoria['reportes'] as $reporte)
                        <li wire:key="reporte-{{ $reporte['id'] }}" class="flex flex-wrap items-center justify-between gap-2 py-1.5 text-sm">
                            <span>{{ $reporte['titulo'] }}</span>
                            @if ($puedeExportar)
                                <span class="flex gap-1">
                                    @if (($reporte['salida'] ?? '') === 'systel')
                                        <x-ui.boton variante="secundario" wire:click="balanzaSystel" accion="balanzaSystel">Exportar CSV</x-ui.boton>
                                    @else
                                        <a href="{{ route('exportaciones.reportes.mostrar', ['reporte' => $reporte['id']] + $filtros) }}" target="_blank" rel="noopener" class="{{ $enlace }}">Imprimir</a>
                                        <a href="{{ route('exportaciones.reportes.mostrar', ['reporte' => $reporte['id'], 'salida' => 'excel'] + $filtros) }}" class="{{ $enlace }}">Excel</a>
                                    @endif
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
        </div>
        @endforeach
    </div>
</div>
