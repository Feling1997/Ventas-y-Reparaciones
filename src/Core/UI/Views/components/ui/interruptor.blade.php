{{-- Interruptor (UI-001): casilla accesible con aspecto de interruptor. Los atributos (wire:model, disabled...) van a la casilla. --}}
@props(['etiqueta', 'descripcion' => null])
<label class="flex cursor-pointer items-center justify-between gap-3 has-[:disabled]:cursor-not-allowed">
    <span class="min-w-0">
        <span class="block text-sm font-medium text-slate-800">{{ $etiqueta }}</span>
        @if ($descripcion)
            <span class="block text-xs text-slate-500">{{ $descripcion }}</span>
        @endif
    </span>
    <span class="relative inline-flex shrink-0">
        <input type="checkbox" role="switch" {{ $attributes->class('peer sr-only') }}>
        <span class="h-5 w-9 rounded-full bg-slate-300 transition peer-checked:bg-marca-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-marca-600 peer-disabled:opacity-60"></span>
        <span class="pointer-events-none absolute left-0.5 top-0.5 size-4 rounded-full bg-white shadow transition peer-checked:translate-x-4"></span>
    </span>
</label>
