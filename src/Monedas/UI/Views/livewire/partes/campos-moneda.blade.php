{{-- Campos compartidos por el alta y la edición de monedas (UI-008). --}}
<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.campo etiqueta="Nombre" nombre="{{ $prefijo }}.nombre" wire:model="{{ $prefijo }}.nombre" maxlength="60" required />
    <x-ui.campo etiqueta="Código" nombre="{{ $prefijo }}.codigo" wire:model="{{ $prefijo }}.codigo" maxlength="3" class="uppercase" required />
    <x-ui.campo etiqueta="Símbolo" nombre="{{ $prefijo }}.simbolo" wire:model="{{ $prefijo }}.simbolo" maxlength="10" required />
    <x-ui.campo etiqueta="Decimales" nombre="{{ $prefijo }}.decimales" tipo="number" wire:model="{{ $prefijo }}.decimales" min="0" max="8" required />
    <x-ui.campo etiqueta="Separador decimal" nombre="{{ $prefijo }}.separador_decimal" wire:model="{{ $prefijo }}.separador_decimal" maxlength="1" required />
    <x-ui.campo etiqueta="Separador de miles" nombre="{{ $prefijo }}.separador_miles" wire:model="{{ $prefijo }}.separador_miles" maxlength="1" required />
    <x-ui.campo etiqueta="Posición del símbolo" nombre="{{ $prefijo }}.posicion_simbolo" tipo="select" wire:model="{{ $prefijo }}.posicion_simbolo" required>
        <option value="antes">Antes del importe</option>
        <option value="despues">Después del importe</option>
    </x-ui.campo>
    <x-ui.campo etiqueta="Valor de conversión" nombre="{{ $prefijo }}.valor_conversion" wire:model="{{ $prefijo }}.valor_conversion"
        inputmode="decimal" maxlength="39" :readonly="$esBase"
        ayuda="{{ $esBase ? 'La moneda principal siempre vale 1.' : 'Cuántas unidades de la moneda principal equivale una unidad de esta moneda.' }}" required />
</div>
<div class="flex flex-wrap gap-6 pt-1">
    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
        <input type="checkbox" wire:model="{{ $prefijo }}.activa" @disabled($esBase) class="size-4 rounded border-slate-300 text-marca-600 focus:ring-marca-600 disabled:opacity-60">
        Activa
    </label>
    @if ($mostrarPrincipal)
        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
            <input type="checkbox" wire:model="{{ $prefijo }}.es_base" @disabled($esBase) class="size-4 rounded border-slate-300 text-marca-600 focus:ring-marca-600 disabled:opacity-60">
            Moneda principal
        </label>
    @endif
</div>
