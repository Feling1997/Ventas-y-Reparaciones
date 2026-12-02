{{-- Pie de tabla (UI-033): cuántas filas ver y páginas. Va dentro de un componente con ConPorPagina y WithPagination.
     Números de página (pedido 2026-12-01 17:08): la primera, la última y las dos más cercanas a cada lado de la actual,
     con «…» en los saltos; al moverse, los números se corren con la página.
     Slot opcional: datos cortos de la lista (totales) entre «Ver» y las páginas, para no ocupar la fila de filtros (UI-042). --}}
@props(['pagina' => 1, 'paginas' => 1])
@php
    $pagina = max(1, (int) $pagina);
    $paginas = max(1, (int) $paginas);
    $cercanas = 2;
    $desde = max(1, $pagina - $cercanas);
    $hasta = min($paginas, $pagina + $cercanas);
    $numeros = range($desde, $hasta);

    if ($desde > 1) {
        $numeros = array_merge($desde > 2 ? [1, null] : [1], $numeros);
    }

    if ($hasta < $paginas) {
        $numeros = array_merge($numeros, $hasta < $paginas - 1 ? [null, $paginas] : [$paginas]);
    }
@endphp
<nav {{ $attributes->class('mt-3 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600') }} aria-label="Paginación">
    <label class="inline-flex items-center gap-1.5">Ver
        <select wire:model.live="porPagina" class="rounded-md border border-[#ced4da] bg-white px-2 py-1 text-[13px] leading-5 text-[#212529]">
            @foreach (\Ventas\Core\UI\Livewire\PorPagina::OPCIONES as $opcion)
                <option value="{{ $opcion }}">{{ $opcion }}</option>
            @endforeach
        </select>
    </label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @endif
    @if ($paginas > 1)
        <div class="flex flex-wrap items-center gap-1">
            <span class="mr-2">Página {{ $pagina }} de {{ $paginas }}</span>
            <x-ui.boton variante="secundario" wire:click="previousPage" :disabled="$pagina <= 1">Anterior</x-ui.boton>
            @foreach ($numeros as $numero)
                @if ($numero === null)
                    <span class="px-1 text-slate-400" aria-hidden="true">…</span>
                @elseif ($numero === $pagina)
                    <x-ui.boton aria-current="page" class="min-w-9 justify-center">{{ $numero }}</x-ui.boton>
                @else
                    <x-ui.boton variante="secundario" class="min-w-9 justify-center" wire:click="gotoPage({{ $numero }})">{{ $numero }}</x-ui.boton>
                @endif
            @endforeach
            <x-ui.boton variante="secundario" wire:click="nextPage" :disabled="$pagina >= $paginas">Siguiente</x-ui.boton>
        </div>
    @endif
</nav>
