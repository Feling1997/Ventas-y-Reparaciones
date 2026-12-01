{{-- Administrador › Backups (UI-015; UI-031). Estado en cuadros, configuración en una línea y la lista de copias.
     Sin textos técnicos de más. Sin JavaScript propio. --}}
@php
    $configBackup = $estado['configuracion'];
    $ultimo = $estado['archivos'][0] ?? null;
    $tamano = static fn ($bytes) => $bytes === null ? '—' : number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    $fecha = static fn ($valor) => $valor ? \Carbon\CarbonImmutable::parse($valor)->setTimezone($configBackup['zona'])->format('d/m/Y H:i') : '—';
    $colores = [
        'OK' => 'bg-exito-50 text-exito-800 ring-exito-200',
        'WARNING' => 'bg-advertencia-50 text-advertencia-800 ring-advertencia-200',
        'ERROR' => 'bg-peligro-50 text-peligro-800 ring-peligro-200',
    ];
    $estadoTexto = ['OK' => '✓ Correcto', 'WARNING' => '! Revisar', 'ERROR' => '✕ Falla'];
    $cuadros = [
        ['Estado', $estadoTexto[$estado['estado']] ?? $estado['estado'], $colores[$estado['estado']] ?? $colores['WARNING']],
        ['Último backup', $ultimo ? $fecha($ultimo['fecha']) : 'Ninguno', 'bg-white text-slate-900 ring-slate-200'],
        ['Próximo automático', $configBackup['automatico'] ? $fecha($estado['proximo']) : 'Desactivado', 'bg-white text-slate-900 ring-slate-200'],
        ['Espacio libre', $tamano($estado['espacio']), 'bg-white text-slate-900 ring-slate-200'],
        ['Copia externa', $estado['backblaze'] ? 'Backblaze' : 'No configurada', 'bg-white text-slate-900 ring-slate-200'],
    ];
@endphp
<div class="space-y-3">
    <x-ui.tarjeta>
        <div class="flex flex-wrap gap-2">
            @foreach ($cuadros as [$titulo, $valor, $color])
                <div wire:key="cuadro-{{ $loop->index }}" class="min-w-40 flex-1 rounded-lg px-3 py-2 ring-1 {{ $color }}">
                    <span class="block text-xs opacity-75">{{ $titulo }}</span>
                    <strong class="block truncate text-base" title="{{ $valor }}">{{ $valor }}</strong>
                </div>
            @endforeach
            @if ($puedeCrear)
            <div class="ms-auto flex flex-wrap items-end gap-2">
                @if ($estado['backblaze'])
                <x-ui.boton variante="contorno" wire:click="subirBackblaze" accion="subirBackblaze" :disabled="! $ultimo">Subir a Backblaze</x-ui.boton>
                @endif
                <x-ui.boton wire:click="crear" accion="crear">Crear backup</x-ui.boton>
            </div>
            @endif
        </div>
        @foreach ($estado['problemas'] as $problema)
            <p wire:key="problema-{{ $loop->index }}" @class(['mt-2 text-sm', 'text-peligro-700' => $problema['estado'] === 'ERROR', 'text-advertencia-800' => $problema['estado'] !== 'ERROR'])>
                {{ $problema['estado'] === 'ERROR' ? '✕' : '!' }} {{ $problema['mensaje'] }}
            </p>
        @endforeach

        <form wire:submit="guardarConfiguracion" class="mt-3 flex flex-wrap items-end gap-2 border-t border-slate-100 pt-3">

            <x-ui.error-general style="flex-basis: 100%; grid-column: 1 / -1" />
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Carpeta" obligatorio nombre="ruta" wire:model="ruta" maxlength="240" placeholder="D:\Backups\Sistema" /></div>
            <div class="w-36"><x-ui.campo etiqueta="Automático" nombre="automatico" tipo="select" wire:model="automatico">
                <option value="0">Desactivado</option>
                <option value="1">Diario</option>
            </x-ui.campo></div>
            <div class="w-32"><x-ui.campo etiqueta="Hora" nombre="hora" tipo="time" wire:model="hora" /></div>
            <div class="w-48"><x-ui.campo etiqueta="Zona horaria" nombre="zona" wire:model="zona" placeholder="America/Asuncion" /></div>
            <div class="w-32"><x-ui.campo etiqueta="Conservar (días)" nombre="retencion" tipo="number" min="1" max="3650" wire:model="retencion" /></div>
            @if ($puedeCrear)
                <x-ui.boton tipo="submit" accion="guardarConfiguracion">Guardar</x-ui.boton>
            @endif
        </form>
    </x-ui.tarjeta>

    <x-ui.tabla titulo="Backups disponibles">
        <x-slot:encabezado>
            <th scope="col">Fecha</th>
            <th scope="col">Tipo</th>
            <th scope="col">Tamaño</th>
            <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
        </x-slot:encabezado>
        @forelse ($archivos as $archivo)
            <tr wire:key="backup-{{ $archivo['nombre'] }}">
                <td class="whitespace-nowrap" title="{{ $archivo['nombre'] }}">{{ $fecha($archivo['fecha']) }}</td>
                <td>{{ $archivo['origen'] === 'automatico' ? 'Automático' : 'Manual' }}</td>
                <td class="whitespace-nowrap">{{ $tamano($archivo['tamano']) }}</td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('backups.descargar', ['id' => $archivo['nombre']]) }}" class="inline-flex items-center rounded-md border border-[#ced4da] bg-white px-2.5 py-1 text-[13px] leading-5 text-[#212529] hover:bg-[#f8f9fa]">Descargar</a>
                    @if ($puedeCrear)
                        <x-ui.boton variante="peligro" wire:click="confirmarEliminar('{{ $archivo['nombre'] }}')">Eliminar</x-ui.boton>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-slate-500">No hay backups.</td></tr>
        @endforelse
    </x-ui.tabla>
    <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />

    <x-ui.modal :abierto="$eliminando !== null" titulo="Eliminar backup" cerrar="cancelarEliminar">
        ¿Eliminar este backup? No se puede deshacer.
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarEliminar">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" wire:click="eliminar" accion="eliminar" autofocus>Eliminar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>
</div>
