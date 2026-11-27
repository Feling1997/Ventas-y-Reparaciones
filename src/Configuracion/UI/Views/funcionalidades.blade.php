@extends('core::layouts.app')

@section('titulo', 'Funcionalidades')

@section('contenido')
<div class="compact-screen configuracion-funcionalidades-screen">
    <form id="form-funcionalidades" class="content-panel erp-card">
        @method('PUT')
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h1 class="h4 mb-1">Funcionalidades de la instalación</h1>
                <p class="text-muted mb-0">Define qué módulos están disponibles en esta PC para todos los usuarios.</p>
            </div>
            <button class="btn btn-primary flex-shrink-0" type="submit">Guardar cambios</button>
        </div>

        <div class="accordion" id="acordeon-configuracion-central">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#panel-funcionalidades">
                        Funcionalidades disponibles
                    </button>
                </h2>
                <div id="panel-funcionalidades" class="accordion-collapse collapse show" data-bs-parent="#acordeon-configuracion-central">
                    <div class="accordion-body">
                        <div class="row g-2">
                            @foreach ($funcionalidades as $codigo => $funcionalidad)
                                <div class="col-sm-6 col-xl-4">
                                    <label class="d-flex align-items-center justify-content-between gap-2 border rounded px-3 py-2 h-100">
                                        <span>
                                            <span class="d-block fw-semibold">{{ $funcionalidad['etiqueta'] }}</span>
                                            @if ($funcionalidad['padre'] !== null)
                                                <span class="small text-muted">Depende de {{ $funcionalidades[$funcionalidad['padre']]['etiqueta'] ?? $funcionalidad['padre'] }}</span>
                                            @endif
                                        </span>
                                        <input
                                            class="erp-switch-control flex-shrink-0"
                                            type="checkbox"
                                            role="switch"
                                            name="funcionalidades[{{ $codigo }}]"
                                            value="1"
                                            @checked($funcionalidad['habilitada'])
                                        >
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <div id="estado-funcionalidades" class="small mt-2" aria-live="polite"></div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const formulario = document.getElementById('form-funcionalidades');
    const estado = document.getElementById('estado-funcionalidades');

    if (formulario instanceof HTMLFormElement && estado instanceof HTMLElement) {
        const controles = Array.from(formulario.elements).filter((control) => (
            control instanceof HTMLInputElement || control instanceof HTMLSelectElement
        ));
        const capturarEstado = () => controles.map((control) => ({
            control,
            valor: control.value,
            marcado: control instanceof HTMLInputElement ? control.checked : false,
        }));
        const restaurarEstado = (estadoAnterior) => {
            estadoAnterior.forEach((item) => {
                item.control.value = item.valor;

                if (item.control instanceof HTMLInputElement) {
                    item.control.checked = item.marcado;
                }
            });
        };
        let estadoPersistido = capturarEstado();

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            estado.className = 'small mt-2 text-muted';


            try {
                const respuesta = await window.operacionesERP.solicitar(@json(route('configuracion.funcionalidades.update')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: new FormData(formulario),
                });
                const resultado = await respuesta.json();
                estado.className = `small mt-2 ${respuesta.ok ? 'text-success' : 'text-danger'}`;


                if (respuesta.ok) {
                    estadoPersistido = capturarEstado();
                } else {
                    restaurarEstado(estadoPersistido);
                }
            } catch (error) {
                restaurarEstado(estadoPersistido);
                estado.className = 'small mt-2 text-danger';
                window.mostrarAlertaGlobal('No se pudo comunicar con el servidor.', 'error');
            }
        });
    }
})();
</script>
@endpush
