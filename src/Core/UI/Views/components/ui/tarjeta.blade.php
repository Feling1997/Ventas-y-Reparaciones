{{-- Tarjeta (UI-001). Slot opcional "acciones" a la derecha del título. --}}
@props(['titulo' => null])
<section {{ $attributes->class('rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200') }}>
    @if ($titulo || isset($acciones))
        <header @class(['mb-4 flex flex-wrap items-center gap-3', 'justify-between' => $titulo, 'justify-end' => ! $titulo])>
            @if ($titulo)
                <h2 class="text-base font-semibold text-slate-900">{{ $titulo }}</h2>
            @endif
            @isset($acciones)
                <div class="flex flex-wrap gap-2">{{ $acciones }}</div>
            @endisset
        </header>
    @endif
    {{ $slot }}
</section>
