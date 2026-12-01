<div>
    <form wire:submit="pedirConfirmacion" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        <x-ui.campo etiqueta="Moneda" obligatorio nombre="monedaId" tipo="select" wire:model.live="monedaId">
            <option value="">Elegí una moneda…</option>
            @foreach ($monedas as $moneda)
                <option value="{{ $moneda['id'] }}">{{ $moneda['etiqueta'] }}</option>
            @endforeach
        </x-ui.campo>
        <x-ui.campo etiqueta="Nuevo nombre" obligatorio nombre="nombre" wire:model="nombre" maxlength="60" autocomplete="off" />
        <x-ui.boton tipo="submit" accion="pedirConfirmacion">Guardar nombre</x-ui.boton>
    </form>

    <x-ui.modal :abierto="$confirmando" titulo="¿Cambiar el nombre de la moneda?" cerrar="cancelar">
        El nombre pasará a ser <strong>{{ $nombre }}</strong>. Se puede volver a cambiar cuando quieras.
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelar">Cancelar</x-ui.boton>
            <x-ui.boton wire:click="confirmar" accion="confirmar">Sí, cambiar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
</div>
