{{-- Configuración › Financiación de ventas (UI-009). --}}
<div>
    <x-ui.tarjeta titulo="Financiación de ventas">
        <p class="mb-4 text-sm text-slate-600">Valores predeterminados para nuevas cuentas corrientes.</p>
        <form wire:submit="guardar" class="space-y-4">
            <x-ui.error-general style="flex-basis: 100%; grid-column: 1 / -1" />
            <div class="rounded-lg border border-slate-200 px-3 py-2">
                <x-ui.interruptor etiqueta="Stock general" wire:model="stockGeneral"
                    descripcion="Permite compartir un mismo stock entre varios productos mediante factores de conversión." />
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.campo etiqueta="Interés predeterminado (%)" nombre="interes" tipo="number" wire:model="interes" min="0" step="0.01" />
                <x-ui.campo etiqueta="Tipo de interés" nombre="tipoInteres" tipo="select" wire:model="tipoInteres">
                    <option value="TOTAL">Total</option>
                    <option value="MENSUAL">Mensual</option>
                </x-ui.campo>
                <x-ui.campo etiqueta="Cantidad máxima de cuotas" nombre="cuotas" tipo="number" wire:model="cuotas" min="1" step="1" />
                <x-ui.campo etiqueta="Avisar antes del vencimiento" nombre="avisoDias" tipo="select" wire:model="avisoDias">
                    @foreach ($avisosDias as $dias)
                        <option value="{{ $dias }}">{{ $dias === 0 ? 'El mismo día' : $dias . ' días antes' }}</option>
                    @endforeach
                </x-ui.campo>
            </div>
            <div class="flex justify-end">
                <x-ui.boton tipo="submit" accion="guardar">Guardar</x-ui.boton>
            </div>
        </form>
    </x-ui.tarjeta>
</div>
