{{-- Administrador › Diagnóstico del sistema (UI-013; UI-031). Un cuadro por área con su estado y, si algo falla, qué hacer.
     Sin detalle técnico ni textos de más. Sin JavaScript propio. --}}
@php
    $estados = [
        'OK' => ['Correcto', 'bg-exito-50 text-exito-800 ring-exito-200', '✓'],
        'WARNING' => ['Revisar', 'bg-advertencia-50 text-advertencia-800 ring-advertencia-200', '!'],
        'PENDIENTE' => ['Revisar', 'bg-advertencia-50 text-advertencia-800 ring-advertencia-200', '!'],
        'ERROR' => ['Falla', 'bg-peligro-50 text-peligro-800 ring-peligro-200', '✕'],
    ];
    $nombres = [
        'PHP' => 'Servidor', 'Extensiones de PHP' => 'Componentes', 'Conexión al servidor MySQL' => 'Base de datos',
        'Bases de datos' => 'Tablas', 'Migraciones comprobadas' => 'Actualizaciones', 'Almacenamiento' => 'Archivos',
        'Backups' => 'Backups', 'Comprobaciones de Reparaciones' => 'Reparaciones',
    ];
    $general = ['OK' => 'Todo funciona correctamente', 'WARNING' => 'Hay puntos para revisar', 'ERROR' => 'Hay fallas'];
    $recomendaciones = [];
    foreach ($diagnostico['problemas_actuales'] as $problema) {
        $recomendaciones[$problema['nombre']] = $problema['recomendacion'];
    }
    $total = count($diagnostico['tarjetas']);
    $correctos = count(array_filter($diagnostico['tarjetas'], static fn (array $t): bool => $t['estado'] === 'OK'));
    $incidentes = array_slice($diagnostico['historial'], 0, 10);
@endphp
<div class="space-y-3">
    <x-ui.tarjeta>
        <div class="mb-3 flex flex-wrap items-center gap-3">
            <span class="rounded-full px-3 py-1 text-sm font-semibold ring-1 {{ $estados[$diagnostico['estado_general']][1] }}">{{ $estados[$diagnostico['estado_general']][2] }} {{ $general[$diagnostico['estado_general']] }}</span>
            <span class="text-sm text-slate-600">{{ $correctos }} de {{ $total }} áreas correctas</span>
            <span class="ms-auto text-xs text-slate-500">Versión {{ $diagnostico['version'] }}</span>
            <div class="flex flex-wrap items-end gap-2">
                <x-ui.boton variante="secundario" wire:click="$refresh" accion="$refresh">Actualizar</x-ui.boton>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($diagnostico['tarjetas'] as $tarjeta)
                @php [$texto, $color, $icono] = $estados[$tarjeta['estado']]; @endphp
                <div wire:key="area-{{ $loop->index }}" class="min-w-48 flex-1 rounded-lg px-3 py-2 ring-1 {{ $color }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate font-semibold">{{ $nombres[$tarjeta['nombre']] ?? $tarjeta['nombre'] }}</span>
                        <span class="shrink-0 text-sm">{{ $icono }} {{ $texto }}</span>
                    </div>
                    @if ($tarjeta['estado'] !== 'OK' && isset($recomendaciones[$tarjeta['nombre']]))
                        <p class="mt-1 text-xs">{{ $recomendaciones[$tarjeta['nombre']] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </x-ui.tarjeta>

    <x-ui.tabla titulo="Últimos incidentes">
        <x-slot:encabezado>
            <th scope="col">Fecha</th>
            <th scope="col">Acción</th>
            <th scope="col">Qué pasó</th>
        </x-slot:encabezado>
        @forelse ($incidentes as $evento)
            <tr wire:key="evento-{{ $loop->index }}">
                <td class="whitespace-nowrap">{{ $evento['fecha'] }}</td>
                <td class="whitespace-nowrap">{{ $evento['accion'] }}</td>
                <td class="max-w-96"><span class="block truncate" title="{{ $evento['descripcion'] }}">{{ $evento['descripcion'] }}</span></td>
            </tr>
        @empty
            <tr><td colspan="3" class="text-center text-slate-500">Sin incidentes.</td></tr>
        @endforelse
    </x-ui.tabla>
</div>
