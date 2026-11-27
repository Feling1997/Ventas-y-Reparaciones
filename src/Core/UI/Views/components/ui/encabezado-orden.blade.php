{{-- Encabezado de columna ordenable con Livewire (UI-010): llama a ordenar('<campo>'). --}}
@props(['campo', 'etiqueta', 'sort', 'direction'])
<th scope="col" aria-sort="{{ $sort === $campo ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <button type="button" wire:click="ordenar('{{ $campo }}')" class="inline-flex items-center gap-1 font-semibold uppercase hover:text-slate-900">
        {{ $etiqueta }}
        @if ($sort === $campo)
            <span aria-hidden="true">{{ $direction === 'asc' ? '▲' : '▼' }}</span>
        @endif
    </button>
</th>
