@extends('core::layouts.app')

@section('titulo', 'Usuarios')

@php
    $permisosPorModulo = collect($permisos)->groupBy('modulo');
    $rolesVisibles = collect($roles)
        ->reject(static function (array $rol): bool {
            $nombre = (string) ($rol['nombre'] ?? '');

            return preg_match('/(^|[\s_-])(test|codex)([\s_-]|$)/iu', $nombre) === 1;
        })
        ->map(static function (array $rol): array {
            $rol['nombre_visible'] = ($rol['nombre'] ?? '') === 'Dueno'
                ? 'Dueño'
                : (string) ($rol['nombre'] ?? '');

            return $rol;
        })
        ->values();
    $actor = collect($usuarios)->firstWhere('id', $actorId);
    $rolesActor = collect($actor['roles'] ?? [])->pluck('nombre');
    $actorEsTecnico = $rolesActor->contains('Tecnico del sistema');
    $actorEsAdministrador = $actorEsTecnico
        || $rolesActor->contains('Administrador')
        || $rolesActor->contains('Dueno')
        || ($actor['roles'] ?? []) === [];
@endphp

@section('contenido')
<style>
    .usuarios-screen .usuarios-toolbar {
        align-items: end;
        display: flex;
        gap: .75rem;
        justify-content: space-between;
    }

    .usuarios-screen .selector-usuario {
        flex: 1 1 24rem;
        max-width: 34rem;
    }

    .usuarios-screen .usuarios-toolbar-actions {
        align-items: center;
        display: flex;
        gap: .5rem;
    }

    .usuarios-screen .rol-buscador {
        position: relative;
    }

    .usuarios-screen .rol-buscador > label,
    .usuarios-screen .rol-buscador input {
        width: 100%;
    }

    .usuarios-screen .aviso-rol {
        color: var(--bs-secondary-color);
        display: block;
        font-size: .78rem;
        margin-top: .25rem;
    }

    #form-usuario-ui {
        display: grid;
        gap: .65rem;
    }

    .usuarios-screen .usuario-form-panel {
        padding: .75rem .9rem;
    }

    #form-usuario-ui .usuario-form-grid,
    #form-usuario-ui .permisos-grid {
        display: grid;
        gap: .6rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #form-usuario-ui .usuario-form-full {
        grid-column: 1 / -1;
    }

    #form-usuario-ui .rol-buscador,
    #form-usuario-ui .usuario-form-switches,
    #form-usuario-ui .permisos-seccion {
        margin: 0;
    }

    #form-usuario-ui .usuario-form-switches {
        border: 1px solid var(--erp-border);
        border-radius: 10px;
        padding: 0 .65rem;
    }

    #form-usuario-ui .permisos-seccion {
        display: grid;
        gap: .45rem;
    }

    #form-usuario-ui .permisos-seccion h6 {
        margin: 0;
    }

    #form-usuario-ui .permiso-bloque {
        display: grid;
        padding: .65rem;
    }

    #form-usuario-ui .permiso-bloque > strong {
        margin-bottom: .25rem;
    }

    #form-usuario-ui .acciones {
        margin-top: 0;
    }

    @media (max-width: 768px) {
        .usuarios-screen .usuarios-toolbar {
            align-items: stretch;
            flex-direction: column;
        }

        .usuarios-screen .selector-usuario {
            max-width: none;
            width: 100%;
        }

        .usuarios-screen .usuarios-toolbar-actions {
            justify-content: flex-end;
        }

        #form-usuario-ui .usuario-form-grid,
        #form-usuario-ui .permisos-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="compact-screen usuarios-screen">
    <div class="usuarios-toolbar">
        <label class="selector-usuario mb-0">
            Usuario
            <select id="selector-usuario">
                <option value="">Seleccionar usuario</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario['id'] }}">
                        {{ $usuario['nombre'] ?: $usuario['usuario'] }} · {{ $usuario['usuario'] }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="usuarios-toolbar-actions">
            <button type="button" class="btn-light-action" data-bs-toggle="modal" data-bs-target="#modalClavePropia">
                Mi contraseña
            </button>
            @if ($actorEsAdministrador)
                <button type="button" id="nuevo-usuario">Nuevo usuario</button>
            @endif
        </div>
    </div>

    <section class="erp-card usuario-form-panel">
        <form id="form-usuario-ui">
            @csrf
            <input id="usuario-id-ui" type="hidden">
            <input id="usuario-rol-id-ui" name="rol_id" type="hidden">

            <div class="usuario-form-grid">
                <label>Nombre <input id="usuario-nombre-ui" name="nombre" type="text"></label>
                <label>Usuario <input id="usuario-usuario-ui" name="usuario" type="text" required></label>
                <label>Email <input id="usuario-email-ui" name="email" type="email"></label>
                <div class="rol-buscador">
                    <label>
                        Rol
                        <input id="usuario-rol-nombre-ui" name="rol_nombre" type="text" list="roles-disponibles" autocomplete="off" required>
                    </label>
                    <datalist id="roles-disponibles">
                        @foreach ($rolesVisibles as $rol)
                            <option value="{{ $rol['nombre_visible'] }}">{{ $rol['descripcion'] }}</option>
                        @endforeach
                    </datalist>
                    <span id="aviso-rol" class="aviso-rol">Seleccione un rol existente o escriba uno nuevo.</span>
                </div>
                <label>Contraseña <input id="usuario-clave-ui" name="clave" type="password"></label>
                <label>Confirmar contraseña <input id="usuario-clave-confirmation-ui" name="clave_confirmation" type="password"></label>
            </div>

            <div class="usuario-form-switches">
                <label class="switch-row">
                    <span>Activo</span>
                    <input name="activo" value="0" type="hidden">
                    <input id="usuario-activo-ui" class="erp-switch-control" name="activo" value="1" type="checkbox" role="switch" checked>
                </label>

                <label class="switch-row" id="fila-actualizar-rol" hidden>
                    <span>Guardar estos permisos también en la biblioteca del rol</span>
                    <input id="actualizar-permisos-rol" class="erp-switch-control" name="actualizar_permisos_rol" value="1" type="checkbox" role="switch">
                </label>
            </div>

            <div class="permisos-seccion">
                <h6 id="titulo-permisos-usuario">Permisos de: seleccione un usuario</h6>
                <p class="small text-muted mb-0">Sólo se ofrecen permisos de funcionalidades habilitadas y delegables por el usuario actual.</p>
                <div class="permisos-grid">
                    @foreach ($permisosPorModulo as $modulo => $permisosModulo)
                        <div class="erp-card permiso-bloque">
                            <strong>{{ strtoupper((string) $modulo) }}</strong>
                            @foreach ($permisosModulo as $permiso)
                                <label class="switch-row">
                                    <span>{{ $permiso['descripcion'] ?: $permiso['codigo'] }}</span>
                                    <input
                                        class="erp-switch-control"
                                        type="checkbox"
                                        role="switch"
                                        name="permisos[]"
                                        value="{{ $permiso['codigo'] }}"
                                        data-permiso-usuario="{{ $permiso['codigo'] }}"
                                    >
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="acciones">
                <button type="submit">Guardar</button>
                <button type="button" class="btn-light-action" id="cancelar-usuario">Cancelar</button>
                <span id="estado-usuario-ui" class="text-muted"></span>
            </div>
        </form>
    </section>
</div>

<div class="modal fade" id="modalClavePropia" tabindex="-1" aria-labelledby="modalClavePropiaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form-clave-propia" data-url="{{ route('usuarios.clave', ['id' => $actorId]) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalClavePropiaLabel">Cambiar mi contraseña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <label>Contraseña actual <input name="clave_actual" type="password" autocomplete="current-password" required></label>
                    <label>Nueva contraseña <input name="clave" type="password" autocomplete="new-password" minlength="8" required></label>
                    <label>Confirmar nueva contraseña <input name="clave_confirmation" type="password" autocomplete="new-password" minlength="8" required></label>
                    <div id="estado-clave-propia" class="mt-2" role="status"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tokenUsuarios = document.querySelector('meta[name="csrf-token"]')?.content || '';
const urlUsuarios = @json(url('/usuarios'));
const rolesUsuarios = @json($rolesVisibles);
const rolesPorNombre = new Map(rolesUsuarios.map(rol => [rol.nombre_visible.trim().toLocaleLowerCase('es'), rol]));
const permisosUsuarioInputs = Array.from(document.querySelectorAll('[data-permiso-usuario]'));
const selectorUsuario = document.getElementById('selector-usuario');
const estadoUsuarioUi = document.getElementById('estado-usuario-ui');
const formularioUsuario = document.getElementById('form-usuario-ui');
const rolNombreInput = document.getElementById('usuario-rol-nombre-ui');
const rolIdInput = document.getElementById('usuario-rol-id-ui');
const filaActualizarRol = document.getElementById('fila-actualizar-rol');
const actualizarPermisosRol = document.getElementById('actualizar-permisos-rol');
const puedeGestionarUsuarios = @json($actorEsAdministrador);

function requestUsuarios(url, metodo, datos = null) {
    const opciones = {
        method: metodo,
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': tokenUsuarios,
        },
    };

    if (datos instanceof FormData) {
        opciones.body = datos;
    } else if (datos !== null) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(datos);
    }

    return window.operacionesERP.solicitar(url, opciones).then(async respuesta => {
        const payload = await respuesta.json().catch(() => ({ ok: respuesta.ok }));

        if (!respuesta.ok) {
            throw new Error(payload.message || 'No se pudo completar la operación.');
        }

        return payload;
    });
}

function aplicarPermisos(codigos) {
    permisosUsuarioInputs.forEach(input => {
        input.checked = codigos.includes(input.value);
    });
}

function resolverRol(nombre) {
    const clave = nombre.trim().toLocaleLowerCase('es');
    const rol = rolesPorNombre.get(clave) || null;
    rolIdInput.value = rol?.id || '';
    filaActualizarRol.hidden = rol === null;
    actualizarPermisosRol.checked = false;
    document.getElementById('aviso-rol').textContent = rol
        ? 'Rol existente. Sus permisos pueden reutilizarse o actualizarse de forma explícita.'
        : 'Rol nuevo. Se guardará en la biblioteca con los permisos seleccionados.';

    return rol;
}

function limpiarUsuarioUi() {
    formularioUsuario.reset();
    document.getElementById('usuario-id-ui').value = '';
    rolIdInput.value = '';
    filaActualizarRol.hidden = true;
    aplicarPermisos([]);
    estadoUsuarioUi.textContent = '';
    selectorUsuario.value = '';
    document.getElementById('titulo-permisos-usuario').textContent = 'Permisos de: nuevo usuario';
    formularioUsuario.querySelectorAll('input, button[type="submit"]').forEach(control => {
        control.disabled = !puedeGestionarUsuarios;
    });
}

function cargarFormularioUsuario(usuario) {
    const rol = usuario.roles?.[0] || null;
    document.getElementById('usuario-id-ui').value = usuario.id || '';
    document.getElementById('usuario-nombre-ui').value = usuario.nombre || '';
    document.getElementById('usuario-usuario-ui').value = usuario.usuario || '';
    document.getElementById('usuario-email-ui').value = usuario.email || '';
    document.getElementById('usuario-clave-ui').value = '';
    document.getElementById('usuario-clave-confirmation-ui').value = '';
    document.getElementById('usuario-activo-ui').checked = Boolean(usuario.activo);
    rolNombreInput.value = rol?.nombre === 'Dueno' ? 'Dueño' : (rol?.nombre || '');
    rolIdInput.value = rol?.id || '';
    filaActualizarRol.hidden = rol === null;
    actualizarPermisosRol.checked = false;
    aplicarPermisos(usuario.permisos || []);
    estadoUsuarioUi.textContent = '';
    document.getElementById('titulo-permisos-usuario').textContent = `Permisos de: ${usuario.nombre || usuario.usuario}`;
    formularioUsuario.querySelectorAll('input, button[type="submit"]').forEach(control => {
        control.disabled = !puedeGestionarUsuarios;
    });
    document.getElementById('usuario-activo-ui').disabled = !puedeGestionarUsuarios || usuario.usuario === 'sistema';
}

function cargarUsuario(id) {
    return requestUsuarios(`${urlUsuarios}?usuario_id=${encodeURIComponent(id)}`, 'GET')
        .then(payload => {
            cargarFormularioUsuario(payload.usuario);
            selectorUsuario.value = String(payload.usuario.id);
        })
        .catch(error => {
            window.mostrarAlertaGlobal(error.message, 'error');
        });
}

document.getElementById('nuevo-usuario')?.addEventListener('click', () => {
    limpiarUsuarioUi();
    document.getElementById('usuario-nombre-ui').focus();
});

document.getElementById('cancelar-usuario').addEventListener('click', limpiarUsuarioUi);

selectorUsuario.addEventListener('change', () => {
    if (selectorUsuario.value !== '') {
        cargarUsuario(selectorUsuario.value);
    } else {
        limpiarUsuarioUi();
    }
});

rolNombreInput.addEventListener('input', () => {
    const rol = resolverRol(rolNombreInput.value);

    if (rol !== null && rol.nombre_visible.toLocaleLowerCase('es') === rolNombreInput.value.trim().toLocaleLowerCase('es')) {
        aplicarPermisos(rol.permisos || []);
    }
});

permisosUsuarioInputs.forEach(input => {
    input.addEventListener('change', () => {
        if (rolIdInput.value !== '') {
            filaActualizarRol.hidden = false;
        }
    });
});

formularioUsuario.addEventListener('submit', event => {
    event.preventDefault();
    const id = document.getElementById('usuario-id-ui').value;
    resolverRol(rolNombreInput.value);
    const datos = new FormData(event.currentTarget);

    if (id !== '') {
        datos.append('_method', 'PUT');
    }

    requestUsuarios(id === '' ? urlUsuarios : `${urlUsuarios}/${id}`, 'POST', datos)
        .then(() => { window.operacionesERP.conservarAviso(); window.location.reload(); })
        .catch(error => {
            window.mostrarAlertaGlobal(error.message, 'error');
        });
});

document.getElementById('modalClavePropia').addEventListener('show.bs.modal', () => {
    document.getElementById('form-clave-propia').reset();
    const estado = document.getElementById('estado-clave-propia');
    estado.textContent = '';
    estado.className = 'mt-2';
});

document.getElementById('form-clave-propia').addEventListener('submit', event => {
    event.preventDefault();
    const formulario = event.currentTarget;
    const estado = document.getElementById('estado-clave-propia');
    const datos = new FormData(formulario);
    datos.append('_method', 'PUT');

    requestUsuarios(formulario.dataset.url, 'POST', datos)
        .then(payload => {

            estado.className = 'mt-2 text-success';
            formulario.reset();
        })
        .catch(error => {
            window.mostrarAlertaGlobal(error.message, 'error');
            estado.className = 'mt-2 text-danger';
        });
});

limpiarUsuarioUi();
</script>
@endpush
