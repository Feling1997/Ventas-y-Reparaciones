@extends('core::layouts.app')

@section('titulo', 'Acceso al sistema')

@section('contenido')
<div class="compact-screen">
    @if ($esSistema)
        <form id="form-acceso-instalacion" class="content-panel erp-card">
            @method('PUT')
            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h1 class="h4 mb-1">Acceso de la instalación</h1>
                    <p class="text-muted mb-0">Define cómo ingresa normalmente el comercio en esta PC.</p>
                </div>
                <button class="btn btn-primary flex-shrink-0" type="submit">Guardar</button>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="auth-modo">Modo de acceso</label>
                    <select class="form-select" id="auth-modo" name="auth_modo">
                        <option value="login" @selected(($acceso['auth_modo'] ?? 'login') === 'login')>Login normal</option>
                        <option value="local_directo" @selected(($acceso['auth_modo'] ?? 'login') === 'local_directo')>Acceso local sin contraseña</option>
                    </select>
                </div>
                <div class="col-md-7" id="contenedor-usuario-local">
                    <label class="form-label" for="usuario-local">Usuario local</label>
                    <select class="form-select" id="usuario-local" name="acceso_local_usuario_id">
                        <option value="0">Seleccionar usuario</option>
                        @foreach ($usuarios as $usuario)
                            <option value="{{ $usuario['id'] }}" @selected((int) ($acceso['acceso_local_usuario_id'] ?? 0) === (int) $usuario['id'])>
                                {{ $usuario['nombre'] ?: $usuario['usuario'] }} ({{ $usuario['usuario'] }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Este usuario iniciará automáticamente al utilizar esta instalación.</div>
                </div>
            </div>
            <div id="estado-acceso" class="small mt-2" aria-live="polite"></div>
        </form>
    @else
        <section class="content-panel erp-card">
            <h1 class="h4 mb-1">Acceso administrativo</h1>
            <p class="text-muted mb-3">Ingrese como Sistema para administrar esta instalación. El modo de acceso del comercio no cambiará.</p>
            <a class="btn btn-primary" href="{{ route('acceso.administrativo.create') }}">Acceso al sistema</a>
        </section>
    @endif
</div>
@endsection

@if ($esSistema)
@push('scripts')
<script>
(() => {
    const formulario = document.getElementById('form-acceso-instalacion');
    const modo = document.getElementById('auth-modo');
    const contenedorUsuario = document.getElementById('contenedor-usuario-local');
    const estado = document.getElementById('estado-acceso');
    const actualizarVisibilidad = () => {
        contenedorUsuario.hidden = modo.value !== 'local_directo';
    };

    modo.addEventListener('change', actualizarVisibilidad);
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        estado.className = 'small mt-2 text-muted';


        try {
            const respuesta = await window.operacionesERP.solicitar(@json(route('configuracion.acceso.update')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new FormData(formulario),
            });
            const resultado = await respuesta.json();
            estado.className = `small mt-2 ${respuesta.ok ? 'text-success' : 'text-danger'}`;

        } catch (error) {
            estado.className = 'small mt-2 text-danger';
            window.mostrarAlertaGlobal('No se pudo comunicar con el servidor.', 'error');
        }
    });
    actualizarVisibilidad();
})();
</script>
@endpush
@endif
