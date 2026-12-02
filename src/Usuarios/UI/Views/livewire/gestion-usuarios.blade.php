{{-- Usuarios (UI-011). Listado paginado (5 a 25 filas, 10 de entrada); alta y edición en un modal con rol y permisos. --}}
<div>
    <x-ui.titulo-pantalla>{{ $panelAbierto && $editandoId === null ? 'Nuevo usuario' : 'Usuarios' }}</x-ui.titulo-pantalla>
    @unless ($panelAbierto && $editandoId === null)
    <x-ui.tarjeta>
        <div class="mb-3 flex flex-wrap items-end gap-2">
            <div class="min-w-48 flex-1"><x-ui.campo etiqueta="Buscar" nombre="q" tipo="search" wire:model.live.debounce.300ms="q" autocomplete="off" placeholder="Usuario, nombre o email" /></div>
            <div class="w-36"><x-ui.campo etiqueta="Estado" nombre="estado" tipo="select" wire:model.live="estado">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </x-ui.campo></div>
            <x-ui.boton variante="secundario" wire:click="limpiar">Limpiar</x-ui.boton>
            <p class="ms-auto flex gap-3 pb-1 text-sm text-slate-600">
                <span>Total <strong class="text-slate-900">{{ $resumen['total'] }}</strong></span>
                <span>Activos <strong class="text-slate-900">{{ $resumen['activos'] }}</strong></span>
                <span>Inactivos <strong class="text-slate-900">{{ $resumen['inactivos'] }}</strong></span>
            </p>
            <div class="flex flex-wrap items-end gap-2">
                <x-ui.boton variante="secundario" wire:click="abrirClave">Mi contraseña</x-ui.boton>
                @if ($puede['crear'])
                <x-ui.boton wire:click="nuevo" accion="nuevo">Nuevo usuario</x-ui.boton>
                @endif
            </div>
        </div>

        <x-ui.tabla titulo="Usuarios" por-letra>
            <x-slot:encabezado>
                @foreach (['usuario' => 'Usuario', 'nombre' => 'Nombre', 'rol' => 'Rol', 'ultimo_acceso' => 'Último acceso', 'estado' => 'Estado'] as $campo => $etiqueta)
                    <x-ui.encabezado-orden :campo="$campo" :etiqueta="$etiqueta" :sort="$sort" :direction="$direction" />
                @endforeach
                <th scope="col" class="text-right"><span class="sr-only">Acciones</span></th>
            </x-slot:encabezado>
            @forelse ($usuarios as $usuario)
                @php
                    $protegido = ($usuario['usuario'] ?? '') === 'sistema' || ($usuario['es_tecnico'] ?? false);
                    $rol = (string) ($usuario['roles'][0]['nombre'] ?? '');
                @endphp
                <tr wire:key="usuario-{{ $usuario['id'] }}">
                    <td class="font-medium">{{ $usuario['usuario'] }}</td>
                    <td>{{ $usuario['nombre'] }}<span class="block text-xs text-slate-500">{{ $usuario['email'] }}</span></td>
                    <td>{{ $rol === 'Dueno' ? 'Dueño' : ($rol !== '' ? $rol : 'Sin rol') }}</td>
                    <td class="whitespace-nowrap">{{ $usuario['ultimo_acceso'] ?: 'Nunca' }}</td>
                    <td>
                        <button type="button" role="switch" aria-checked="{{ $usuario['activo'] ? 'true' : 'false' }}"
                            aria-label="Cambiar estado de {{ $usuario['usuario'] }}"
                            wire:click="alternarActivo({{ $usuario['id'] }})" wire:loading.attr="disabled" wire:target="alternarActivo({{ $usuario['id'] }})"
                            @disabled($protegido || (int) $usuario['id'] === $actorId || ! $puede['editar'])
                            @class(['relative inline-flex h-5 w-9 items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-60', 'bg-marca-600' => $usuario['activo'], 'bg-slate-300' => ! $usuario['activo']])>
                            <span @class(['inline-block size-4 rounded-full bg-white shadow transition', 'translate-x-4.5' => $usuario['activo'], 'translate-x-0.5' => ! $usuario['activo']])></span>
                        </button>
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($puede['editar'] && ! $protegido)
                            <x-ui.boton data-abrir wire:click="editar({{ $usuario['id'] }})" accion="editar({{ $usuario['id'] }})">Editar</x-ui.boton>
                        @endif
                        @if ($puede['eliminar'] && ! $protegido && (int) $usuario['id'] !== $actorId)
                            <x-ui.boton variante="peligro" wire:click="pedirEliminar({{ $usuario['id'] }})">Eliminar</x-ui.boton>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-slate-500">No se encontraron usuarios.</td></tr>
            @endforelse
        </x-ui.tabla>

        <x-ui.paginacion :pagina="$pagina" :paginas="$paginas" />
    </x-ui.tarjeta>
    @endunless

    <x-ui.formulario :abierto="$panelAbierto" :en-pagina="$editandoId === null" :titulo="$editandoId === null ? 'Nuevo usuario' : 'Editar usuario'" cerrar="cerrar" ancho="max-w-7xl">
        <form wire:submit="guardar" id="form-usuario" class="space-y-3">
            <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
                <x-ui.campo etiqueta="Nombre" nombre="formulario.nombre" wire:model="formulario.nombre" autofocus />
                <x-ui.campo etiqueta="Usuario" obligatorio nombre="formulario.usuario" wire:model="formulario.usuario" autocomplete="off" />
                <x-ui.campo etiqueta="Email" nombre="formulario.email" tipo="email" wire:model="formulario.email" />
                <div>
                    <x-ui.campo etiqueta="Rol" obligatorio nombre="formulario.rol_nombre" wire:model.live.debounce.300ms="formulario.rol_nombre" list="roles-disponibles" autocomplete="off" />
                    <datalist id="roles-disponibles">
                        @foreach ($roles as $rol)
                            <option value="{{ $rol['nombre_visible'] }}">{{ $rol['descripcion'] ?? '' }}</option>
                        @endforeach
                    </datalist>
                    @if (trim((string) $formulario['rol_nombre']) !== '')
                        <p class="mt-1 text-xs text-slate-500">{{ $rolExistente ? 'Rol existente.' : 'Rol nuevo: se guardará con los permisos elegidos.' }}</p>
                    @endif
                </div>
                <x-ui.campo etiqueta="{{ $editandoId === null ? 'Contraseña' : 'Nueva contraseña' }}" :obligatorio="$editandoId === null" nombre="formulario.clave" tipo="password" wire:model="formulario.clave" autocomplete="new-password" />
                <x-ui.campo etiqueta="Confirmar contraseña" nombre="formulario.clave_confirmation" tipo="password" wire:model="formulario.clave_confirmation" autocomplete="new-password" />
            </div>
            <div class="flex flex-wrap gap-x-6 gap-y-2 rounded-lg border border-slate-200 px-3 py-2">
                <x-ui.interruptor etiqueta="Activo" wire:model="formulario.activo" :disabled="$editandoSistema" />
                @if ($rolExistente)
                    <x-ui.interruptor etiqueta="Guardar estos permisos también en el rol" wire:model="formulario.actualizar_permisos_rol" />
                @endif
            </div>
            <fieldset>
                <legend class="mb-2 text-sm font-medium text-slate-800">Permisos</legend>
                <div class="grid gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-8">
                    @forelse ($permisosPorModulo as $modulo => $permisosModulo)
                        <div wire:key="modulo-{{ $modulo }}" class="rounded-lg border border-slate-200 px-3 py-2">
                            <p class="mb-1 text-xs font-semibold uppercase text-slate-600">{{ $modulo }}</p>
                            @foreach ($permisosModulo as $permiso)
                                <label class="flex items-center gap-2 py-0.5 text-sm text-slate-700">
                                    <input type="checkbox" value="{{ $permiso['codigo'] }}" wire:model="permisos" class="size-4 rounded border-slate-300 text-marca-600 focus:ring-marca-600">
                                    {{ $permiso['descripcion'] ?: $permiso['codigo'] }}
                                </label>
                            @endforeach
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No hay permisos que pueda delegar.</p>
                    @endforelse
                </div>
            </fieldset>
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrar">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-usuario" accion="guardar">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>

    <x-ui.modal :abierto="$confirmandoEliminarId !== null" titulo="Eliminar usuario" cerrar="cancelarEliminar">
        ¿Eliminar este usuario? Esta acción no se puede deshacer.
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cancelarEliminar">Cancelar</x-ui.boton>
            <x-ui.boton variante="peligro" wire:click="eliminar" accion="eliminar">Eliminar</x-ui.boton>
        </x-slot:pie>
    </x-ui.modal>

    <x-ui.formulario :abierto="$claveAbierta" titulo="Cambiar mi contraseña" cerrar="cerrarClave" ancho="max-w-3xl">
        <form wire:submit="cambiarClave" id="form-clave-propia" class="grid gap-3 sm:grid-cols-3">
            <x-ui.campo etiqueta="Contraseña actual" obligatorio autofocus nombre="claveForm.clave_actual" tipo="password" wire:model="claveForm.clave_actual" autocomplete="current-password" />
            <x-ui.campo etiqueta="Nueva contraseña" obligatorio nombre="claveForm.clave" tipo="password" wire:model="claveForm.clave" autocomplete="new-password" />
            <x-ui.campo etiqueta="Confirmar nueva contraseña" obligatorio nombre="claveForm.clave_confirmation" tipo="password" wire:model="claveForm.clave_confirmation" autocomplete="new-password" />
        </form>
        <x-slot:pie>
            <x-ui.boton variante="secundario" wire:click="cerrarClave">Cancelar</x-ui.boton>
            <x-ui.boton tipo="submit" form="form-clave-propia" accion="cambiarClave">Guardar</x-ui.boton>
        </x-slot:pie>
    </x-ui.formulario>
</div>
