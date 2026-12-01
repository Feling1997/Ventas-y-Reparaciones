{{-- Instalación guiada (UI-014). Sin JavaScript propio. --}}
@php
    $colores = ['OK' => 'text-exito-800', 'WARNING' => 'text-advertencia-800', 'PENDIENTE' => 'text-advertencia-800', 'ERROR' => 'text-peligro-700'];
    $filas = $resultado !== [] ? $resultado : $estado;
@endphp
<div class="space-y-4">
    <h1 class="text-base font-semibold">Instalación guiada</h1>
    <div class="flex flex-wrap items-end gap-2">
        <x-ui.boton wire:click="preparar" accion="preparar">Verificar, crear bases y migrar</x-ui.boton>
        <select wire:model="modo" aria-label="Modo Reparaciones" class="rounded-md border border-[#ced4da] bg-white px-2 py-1 text-[13px]">
            <option value="laravel">laravel</option>
        </select>
        <x-ui.boton variante="secundario" wire:click="guardarModo" accion="guardarModo">Guardar modo</x-ui.boton>
    </div>
    <ul class="divide-y divide-slate-100 text-sm">
        @foreach ($filas as $fila)
            <li wire:key="fila-{{ $loop->index }}" class="flex flex-wrap gap-x-2 py-1">
                <span class="font-medium">{{ $fila['nombre'] }}</span>
                <span class="{{ $colores[$fila['estado']] ?? 'text-slate-600' }}">{{ $fila['estado'] }}</span>
                @if ($fila['mensaje'] !== '')
                    <span class="text-slate-500">{{ $fila['mensaje'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</div>
