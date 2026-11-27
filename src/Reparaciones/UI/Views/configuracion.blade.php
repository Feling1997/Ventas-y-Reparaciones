@extends('core::layouts.app')

@section('titulo', 'Configuración de reparaciones')

@section('contenido')
@php
    $tieneImagen = ($configuracion['imagen_encabezado'] ?? '') !== '';
    $adaptarMonocromatica = ($configuracion['adaptar_imagen_monocromatica'] ?? '0') === '1';
    $formatoImpresion = $configuracion['formato_impresion'] ?? '80';
    $opcionesDiasHorario = [
        'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo',
        'Lunes a Viernes', 'Lunes a Sábado', 'Martes a Viernes', 'Sábado y Domingo', 'Todos los días',
    ];
    $horariosAtencion = json_decode((string) ($configuracion['horario_comercial'] ?? '[]'), true);
    $horariosAtencion = is_array($horariosAtencion) ? $horariosAtencion : [];
    $campos = [
        ['nombre_comercio', 'Nombre del comercio', 'text', 'imprimir_nombre_comercio', 'Nombre visible', 'col-xl-4'],
        ['razon_social', 'Razón social', 'text', 'imprimir_razon_social', 'Razón social', 'col-xl-4'],
        ['cuit', 'CUIT', 'text', 'imprimir_cuit', 'XX-XXXXXXXX-X', 'col-xl-4'],
        ['ingresos_brutos', 'Ingresos Brutos', 'text', 'imprimir_ingresos_brutos', 'Número de inscripción', 'col-xl-4'],
        ['direccion_comercio', 'Dirección', 'text', 'imprimir_direccion_comercio', 'Calle y número', 'col-xl-4'],
        ['ciudad', 'Ciudad', 'text', 'imprimir_ciudad', 'Ciudad', 'col-xl-4'],
        ['provincia', 'Provincia', 'text', 'imprimir_provincia', 'Provincia', 'col-xl-4'],
        ['codigo_postal', 'Código postal', 'text', 'imprimir_codigo_postal', 'Código postal', 'col-xl-4'],
        ['telefono_comercio', 'Teléfono', 'tel', 'imprimir_telefono_comercio', 'Teléfono', 'col-xl-4'],
        ['whatsapp', 'WhatsApp', 'tel', 'imprimir_whatsapp', 'WhatsApp', 'col-xl-4'],
        ['email', 'Email', 'email', 'imprimir_email', 'correo@ejemplo.com', 'col-xl-4'],
        ['instagram', 'Instagram', 'text', 'imprimir_instagram', '@usuario', 'col-xl-4'],
        ['facebook', 'Facebook', 'text', 'imprimir_facebook', 'Página o usuario', 'col-xl-4'],
        ['sitio_web', 'Sitio web', 'url', 'imprimir_sitio_web', 'https://ejemplo.com', 'col-xl-6'],

    ];
@endphp

<style>
.configuracion-compacta{max-width:1100px;margin:0 auto}.seccion-compacta{border:1px solid #e2e8f0;border-radius:.75rem;background:#fff;padding:1rem}.seccion-titulo{font-size:1rem;font-weight:700;margin:0}.campo-config{height:100%;border:1px solid #e2e8f0;border-radius:.65rem;background:#f8fafc;padding:.7rem}.campo-config__cabecera{display:flex;align-items:center;justify-content:space-between;gap:.5rem;min-height:1.5rem}.campo-config__cabecera label{color:#334155;font-size:.8rem;font-weight:700;margin:0}.campo-config__cuerpo{margin-top:.55rem}.campo-config .form-control{height:2.25rem;font-size:.875rem}.vista-imagen{display:flex;align-items:center;justify-content:center;min-height:125px;max-height:185px;border:1px dashed #cbd5e1;border-radius:.65rem;background:#f8fafc;overflow:hidden;padding:.6rem}.vista-imagen img{display:block;width:100%;height:auto;max-height:165px;object-fit:contain}.vista-imagen img.monocromatica{filter:grayscale(1) contrast(1.45) brightness(1.06)}.vista-imagen__vacia{color:#64748b;font-size:.85rem;text-align:center}.pie-corto{min-height:4.5rem!important;resize:vertical}.acciones-config{position:sticky;bottom:0;z-index:5;background:rgba(255,255,255,.96);border-top:1px solid #e2e8f0;padding:.8rem 0}.acciones-config .btn{min-height:2.4rem;border-radius:.55rem;padding:.45rem 1rem}.horarios-lista{display:grid;gap:.55rem}.horario-item{align-items:end;background:#f8fafc;border:1px solid #e2e8f0;border-radius:.65rem;display:grid;gap:.55rem;grid-template-columns:minmax(180px,1.5fr) minmax(115px,.7fr) minmax(115px,.7fr) auto;padding:.65rem}.horario-item .form-label{color:#334155;font-size:.75rem;font-weight:700;margin-bottom:.25rem}.horario-vacio{border:1px dashed #cbd5e1;border-radius:.65rem;color:#64748b;font-size:.82rem;padding:.7rem;text-align:center}.oculto{display:none!important}@media(max-width:767.98px){.horario-item{grid-template-columns:1fr 1fr}.horario-dias{grid-column:1/-1}.horario-eliminar{grid-column:1/-1;justify-self:end}}@media(max-width:575.98px){.seccion-compacta{padding:.8rem}}
</style>

<div class="configuracion-compacta pb-3">
    <form id="configuracion-form" enctype="multipart/form-data" novalidate>
        <section class="seccion-compacta mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="vista-imagen">
                        <img id="preview-image" src="{{ $tieneImagen ? url('/reparaciones/configuracion/imagen') : '' }}" alt="Vista previa del encabezado" @class(['d-none' => ! $tieneImagen, 'monocromatica' => $adaptarMonocromatica])>
                        <div id="image-placeholder" @class(['vista-imagen__vacia', 'd-none' => $tieneImagen])>
                            <i class="bi bi-card-image d-block fs-3 mb-1"></i>Sin imagen seleccionada
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                        <div>
                            <h2 class="seccion-titulo mb-1">Imagen del comercio</h2>
                            <p class="small text-muted mb-0">La imagen se ajustará proporcionalmente al ancho del papel.</p>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold mb-1" for="formato_impresion">Formato de impresión</label>
                            <select class="form-select form-select-sm" id="formato_impresion" name="formato_impresion">
                                <option value="58" @selected($formatoImpresion === '58')>58 mm</option>
                                <option value="80" @selected($formatoImpresion === '80')>80 mm</option>
                                <option value="a4" @selected($formatoImpresion === 'a4')>A4</option>
                                <option value="carta" @selected($formatoImpresion === 'carta')>Carta</option>
                                <option value="oficio" @selected($formatoImpresion === 'oficio')>Oficio</option>
                                <option value="a5" @selected($formatoImpresion === 'a5')>A5</option>
                                <option value="a6" @selected($formatoImpresion === 'a6')>A6</option>
                                <option value="57" @selected($formatoImpresion === '57')>Ticket 57 mm</option>
                                <option value="76" @selected($formatoImpresion === '76')>Ticket 76 mm</option>
                                <option value="112" @selected($formatoImpresion === '112')>Ticket 112 mm (etiquetas/POS)</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <label class="btn btn-sm btn-outline-primary mb-0" for="imagen_encabezado">
                            <i class="bi bi-upload me-1"></i><span id="image-action-label">{{ $tieneImagen ? 'Cambiar imagen' : 'Seleccionar imagen' }}</span>
                        </label>
                        <input class="visually-hidden" type="file" id="imagen_encabezado" name="imagen_encabezado" accept="image/jpeg,image/png,image/webp">
                        <button class="btn btn-sm btn-outline-danger" type="button" id="delete-image" @disabled(! $tieneImagen)><i class="bi bi-trash me-1"></i>Eliminar imagen</button>
                        <span id="image-filename" class="small text-muted"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input class="erp-switch-control" type="checkbox" role="switch" id="adaptar_imagen_monocromatica" name="adaptar_imagen_monocromatica" value="1" @checked($adaptarMonocromatica)>
                        <label class="small mb-0" for="adaptar_imagen_monocromatica">Adaptar imagen para impresora monocromática</label>
                    </div>
                    <input type="hidden" name="eliminar_imagen" id="eliminar_imagen" value="0">
                    <div id="imagen-error" class="invalid-feedback d-block"></div>
                    <div id="formato-error" class="invalid-feedback d-block"></div>
                </div>
            </div>
        </section>

        <div class="mb-2">
            <h2 class="seccion-titulo">Datos del negocio</h2>
            <p class="small text-muted mb-0">Activá los datos que deben imprimirse debajo de la imagen.</p>
        </div>

        <div class="row g-2 mb-3">
            @foreach ($campos as [$nombre, $etiqueta, $tipo, $indicador, $placeholder, $ancho])
                @php $imprimir = ($configuracion[$indicador] ?? '1') === '1'; @endphp
                <div class="col-12 col-md-6 {{ $ancho }}">
                    <div class="campo-config" data-campo>
                        <div class="campo-config__cabecera">
                            <label for="{{ $nombre }}">{{ $etiqueta }}</label>
                            <input class="erp-switch-control js-imprimir" type="checkbox" role="switch" id="{{ $indicador }}" name="{{ $indicador }}" value="1" aria-label="Imprimir {{ $etiqueta }}" @checked($imprimir)>
                        </div>
                        <div class="campo-config__cuerpo @if(!$imprimir) oculto @endif" data-campo-cuerpo>
                            <input class="form-control form-control-sm" type="{{ $tipo }}" id="{{ $nombre }}" name="{{ $nombre }}" value="{{ $configuracion[$nombre] ?? '' }}" placeholder="{{ $placeholder }}" @disabled(!$imprimir)>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="card mb-3">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div>
                        <h2 class="seccion-titulo mb-1">Horario de atención</h2>
                        <p class="small text-muted mb-0">Definí uno o varios días y rangos horarios.</p>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" type="button" id="agregar-horario">
                        <i class="bi bi-plus-lg me-1"></i>Agregar horario
                    </button>
                </div>

                <input type="hidden" id="horario_comercial" name="horario_comercial" value="[]">
                <input type="hidden" name="imprimir_horario_comercial" value="1">
                <div class="horarios-lista" id="horarios-lista"></div>
                <div class="horario-vacio" id="horarios-vacio">Todavía no hay horarios configurados.</div>
                <div class="invalid-feedback d-block" id="horarios-error"></div>

                <template id="horario-template">
                    <div class="horario-item" data-horario>
                        <div class="horario-dias">
                            <label class="form-label">Días</label>
                            <select class="form-select form-select-sm" data-horario-dias aria-label="Días del horario">
                                @foreach ($opcionesDiasHorario as $opcionDia)
                                    <option value="{{ $opcionDia }}">{{ $opcionDia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Desde</label>
                            <input class="form-control form-control-sm" type="time" step="60" data-horario-desde required>
                        </div>
                        <div>
                            <label class="form-label">Hasta</label>
                            <input class="form-control form-control-sm" type="time" step="60" data-horario-hasta required>
                        </div>
                        <button class="btn btn-sm btn-outline-danger horario-eliminar" type="button" data-eliminar-horario>
                            <i class="bi bi-trash me-1"></i>Eliminar
                        </button>
                    </div>
                </template>
            </div>
        </section>

        <section class="seccion-compacta mb-3">
            <label class="seccion-titulo d-block mb-2" for="texto_ticket">Pie del ticket</label>
            <textarea class="form-control form-control-sm pie-corto" id="texto_ticket" name="texto_ticket" placeholder="Gracias por elegirnos.">{{ $configuracion['texto_ticket'] ?? '' }}</textarea>
        </section>

        <div class="acciones-config">
            <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                <a class="btn btn-secondary" href="{{ url('/reparaciones') }}">Cancelar</a>
                <button class="btn btn-primary" type="submit" id="guardar-configuracion"><i class="bi bi-check2 me-1"></i>Guardar configuración</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('configuracion-form');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    let guardando = false;
    const mostrarEstado = (tipo, mensaje) => window.mostrarAlertaGlobal(mensaje, tipo);
    const inputImagen = document.getElementById('imagen_encabezado');
    const imagen = document.getElementById('preview-image');
    const marcadorImagen = document.getElementById('image-placeholder');
    const botonEliminar = document.getElementById('delete-image');
    const eliminarImagen = document.getElementById('eliminar_imagen');
    const adaptarMonocromatica = document.getElementById('adaptar_imagen_monocromatica');
    const nombreArchivo = document.getElementById('image-filename');
    const etiquetaImagen = document.getElementById('image-action-label');
    const botonGuardar = document.getElementById('guardar-configuracion');
    const listaHorarios = document.getElementById('horarios-lista');
    const horarioVacio = document.getElementById('horarios-vacio');
    const horarioInput = document.getElementById('horario_comercial');
    const horarioTemplate = document.getElementById('horario-template');
    const agregarHorarioBoton = document.getElementById('agregar-horario');
    const horariosError = document.getElementById('horarios-error');
    const opcionesDiasHorario = @json($opcionesDiasHorario);
    const horariosIniciales = @json($horariosAtencion);
    let urlTemporal = null;

    const sincronizarHorarios = () => {
        const horarios = [...listaHorarios.querySelectorAll('[data-horario]')].map((bloque) => ({
            dias: bloque.querySelector('[data-horario-dias]').value,
            desde: bloque.querySelector('[data-horario-desde]').value,
            hasta: bloque.querySelector('[data-horario-hasta]').value,
        }));

        horarioInput.value = JSON.stringify(horarios);
        horarioVacio.classList.toggle('d-none', horarios.length > 0);

        return horarios;
    };

    const agregarHorario = (horario = {}) => {
        const dias = opcionesDiasHorario.includes(horario.dias) ? horario.dias : 'Lunes a Viernes';
        const desde = typeof horario.desde === 'string' && /^\d{2}:\d{2}$/.test(horario.desde) ? horario.desde : '08:00';
        const hasta = typeof horario.hasta === 'string' && /^\d{2}:\d{2}$/.test(horario.hasta) ? horario.hasta : '12:00';
        const fragmento = horarioTemplate.content.cloneNode(true);
        const bloque = fragmento.querySelector('[data-horario]');

        bloque.querySelector('[data-horario-dias]').value = dias;
        bloque.querySelector('[data-horario-desde]').value = desde;
        bloque.querySelector('[data-horario-hasta]').value = hasta;
        bloque.querySelector('[data-eliminar-horario]').addEventListener('click', () => {
            bloque.remove();
            horariosError.textContent = '';
            sincronizarHorarios();
        });
        bloque.querySelectorAll('select, input').forEach((control) => {
            control.addEventListener('change', () => {
                horariosError.textContent = '';
                sincronizarHorarios();
            });
        });

        listaHorarios.appendChild(fragmento);
        sincronizarHorarios();
    };

    const actualizarCampo = (interruptor) => {
        const cuerpo = interruptor.closest('[data-campo]').querySelector('[data-campo-cuerpo]');
        const input = cuerpo.querySelector('input');
        cuerpo.classList.toggle('oculto', !interruptor.checked);
        input.disabled = !interruptor.checked;
    };

    const mostrarImagen = (origen) => {
        imagen.src = origen;
        imagen.classList.remove('d-none');
        marcadorImagen.classList.add('d-none');
        botonEliminar.disabled = false;
        etiquetaImagen.textContent = 'Cambiar imagen';
    };

    const ocultarImagen = () => {
        imagen.removeAttribute('src');
        imagen.classList.add('d-none');
        marcadorImagen.classList.remove('d-none');
        botonEliminar.disabled = true;
        etiquetaImagen.textContent = 'Seleccionar imagen';
        nombreArchivo.textContent = '';
    };

    const actualizarMonocromatica = () => {
        imagen.classList.toggle('monocromatica', adaptarMonocromatica.checked);
    };

    form.querySelectorAll('.js-imprimir').forEach((interruptor) => {
        interruptor.addEventListener('change', () => actualizarCampo(interruptor));
        actualizarCampo(interruptor);
    });

    agregarHorarioBoton.addEventListener('click', () => agregarHorario());
    horariosIniciales.forEach((horario) => {
        if (horario && typeof horario === 'object') {
            agregarHorario(horario);
        }
    });
    sincronizarHorarios();

    adaptarMonocromatica.addEventListener('change', actualizarMonocromatica);
    inputImagen.addEventListener('change', () => {
        const archivo = inputImagen.files[0];

        if (archivo) {
            if (urlTemporal) {
                URL.revokeObjectURL(urlTemporal);
            }

            urlTemporal = URL.createObjectURL(archivo);
            mostrarImagen(urlTemporal);
            nombreArchivo.textContent = archivo.name;
            eliminarImagen.value = '0';
            document.getElementById('imagen-error').textContent = '';
            actualizarMonocromatica();
        }
    });

    botonEliminar.addEventListener('click', () => {
        inputImagen.value = '';
        eliminarImagen.value = '1';

        if (urlTemporal) {
            URL.revokeObjectURL(urlTemporal);
            urlTemporal = null;
        }

        ocultarImagen();
    });

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (guardando) return;
        guardando = true;
        mostrarEstado('guardando', 'Guardando configuración...');
        botonGuardar.disabled = true;
        botonGuardar.setAttribute('aria-busy', 'true');
        const textoBoton = botonGuardar.innerHTML;
        botonGuardar.textContent = 'Guardando...';
        let mensajeError = 'No se pudo guardar la configuración.';
        document.getElementById('imagen-error').textContent = '';
        document.getElementById('formato-error').textContent = '';
        horariosError.textContent = '';
        sincronizarHorarios();

        try {
            if (!form.checkValidity()) {
                form.reportValidity();
                horariosError.textContent = 'Completá las horas de todos los bloques.';
                mensajeError = 'No se pudo guardar la configuración. Revisá los horarios de atención.';
                throw new Error(mensajeError);
            }

            const respuesta = await window.operacionesERP.solicitar('{{ url('/reparaciones/configuracion') }}', {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'},
                body: new FormData(form),
            });
            const datos = await respuesta.json();

            if (!respuesta.ok || datos.ok !== true) {
                document.getElementById('imagen-error').textContent = datos.errors?.imagen_encabezado ?? '';
                document.getElementById('formato-error').textContent = datos.errors?.formato_impresion ?? '';
                mensajeError = window.operacionesERP.seguro(datos.mensaje, mensajeError);
                throw new Error(mensajeError);
            }

            eliminarImagen.value = '0';
            inputImagen.value = '';
            nombreArchivo.textContent = '';

            if ((datos.configuracion?.imagen_encabezado ?? '') !== '') {
                const consulta = adaptarMonocromatica.checked ? '?monocromatica=1&v=' : '?v=';
                mostrarImagen('{{ url('/reparaciones/configuracion/imagen') }}' + consulta + Date.now());
                imagen.classList.remove('monocromatica');
            } else {
                ocultarImagen();
            }

            mostrarEstado('exito', 'Configuración guardada correctamente');
        } catch (error) {
            mostrarEstado('error', mensajeError);
        } finally {
            guardando = false;
            botonGuardar.disabled = false;
            botonGuardar.removeAttribute('aria-busy');
            botonGuardar.innerHTML = textoBoton;
        }
    });

    actualizarMonocromatica();
})();
</script>
@endpush
