{{-- Pie de tabla (UI-033): cuántas filas ver y páginas. Va dentro de un componente con ConPorPagina y WithPagination. --}}
@props(['pagina' => 1, 'paginas' => 1])
<nav {{ $attributes->class('mt-3 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600') }} aria-label="Paginación">
    <label class="inline-flex items-center gap-1.5">Ver
        <select wire:model.live="porPagina" class="rounded-md border border-[#ced4da] bg-white px-2 py-1 text-[13px] leading-5 text-[#212529]">
            @foreach (\Ventas\Core\UI\Livewire\PorPagina::OPCIONES as $opcion)
                <option value="{{ $opcion }}">{{ $opcion }}</option>
            @endforeach
        </select>
    </label>
    @if ($paginas > 1)
        <div class="flex items-center gap-2">
            <x-ui.boton variante="secundario" wire:click="previousPage" :disabled="$pagina <= 1">Anterior</x-ui.boton>
            <span>Página {{ $pagina }} de {{ $paginas }}</span>
            <x-ui.boton variante="secundario" wire:click="nextPage" :disabled="$pagina >= $paginas">Siguiente</x-ui.boton>
        </div>
    @endif
</nav>
