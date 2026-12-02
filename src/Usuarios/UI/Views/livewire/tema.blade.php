{{-- Modo claro/oscuro (UI-040). x-effect pone o saca la clase "dark" de <html> según $wire.oscuro (DEC-2026-12-01-03). --}}
<div x-data x-effect="document.documentElement.classList.toggle('dark', $wire.oscuro)">
    <button type="button" wire:click="cambiar" class="rounded-md p-1.5 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
        aria-label="{{ $oscuro ? 'Usar modo claro' : 'Usar modo oscuro' }}" title="{{ $oscuro ? 'Modo claro' : 'Modo oscuro' }}" aria-pressed="{{ $oscuro ? 'true' : 'false' }}">
        <x-ui.icono :nombre="$oscuro ? 'sol' : 'luna'" class="size-5" />
    </button>
</div>
