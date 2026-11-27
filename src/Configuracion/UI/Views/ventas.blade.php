@extends('core::layouts.app')

@section('titulo', 'Configuración de Ventas')

@section('contenido')
@php
    $tieneImagen = ($configuracion['logo_ticket'] ?? '') !== '';
    $adaptarMonocromatica = ($configuracion['adaptar_imagen_monocromatica'] ?? '0') === '1';
    $formatoImpresion = $configuracion['formato_impresion_ticket'] ?? '80';
    $medidasLogoActual = $formatosLogo[$formatoImpresion] ?? $formatosLogo['80'];
    $opcionesDiasHorario = [
        'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo',
        'Lunes a Viernes', 'Lunes a Sábado', 'Martes a Viernes', 'Sábado y Domingo', 'Todos los días',
    ];
    $horariosAtencion = json_decode((string) ($configuracion['horario_comercial'] ?? '[]'), true);
    $horariosAtencion = is_array($horariosAtencion) ? $horariosAtencion : [];
    $campos = [
        ['nombre_comercio', 'Nombre comercial', 'text', 'Nombre visible', 'col-xl-4'],
        ['razon_social', 'Razón social', 'text', 'Razón social', 'col-xl-4'],
        ['cuit', 'CUIT', 'text', 'XX-XXXXXXXX-X', 'col-xl-4'],
        ['ingresos_brutos', 'Ingresos Brutos', 'text', 'Número de inscripción', 'col-xl-4'],
        ['direccion_comercio', 'Dirección', 'text', 'Calle y número', 'col-xl-4', 'direccion'],
        ['ciudad', 'Ciudad', 'text', 'Ciudad', 'col-xl-4'],
        ['provincia', 'Provincia', 'text', 'Provincia', 'col-xl-4'],
        ['codigo_postal', 'Código Postal', 'text', 'Código postal', 'col-xl-4'],
        ['telefono_comercio', 'Teléfono', 'tel', 'Teléfono', 'col-xl-4', 'telefono'],
        ['whatsapp', 'WhatsApp', 'tel', 'WhatsApp', 'col-xl-4'],
        ['email', 'Email', 'email', 'correo@ejemplo.com', 'col-xl-4'],
        ['instagram', 'Instagram', 'text', '@usuario', 'col-xl-4'],
        ['facebook', 'Facebook', 'text', 'Página o usuario', 'col-xl-4'],
        ['sitio_web', 'Sitio web', 'url', 'https://ejemplo.com', 'col-xl-6'],
    ];
@endphp

<style>
.configuracion-ventas{max-width:1100px;margin:0 auto}.configuracion-ventas .seccion-compacta{border:1px solid #e2e8f0;border-radius:.75rem;background:#fff;padding:1rem}.configuracion-ventas .seccion-titulo{font-size:1rem;font-weight:700;margin:0}.configuracion-ventas .campo-config{height:100%;border:1px solid #e2e8f0;border-radius:.65rem;background:#f8fafc;padding:.7rem}.configuracion-ventas .campo-config__cabecera{display:flex;align-items:center;justify-content:space-between;gap:.5rem;min-height:1.5rem}.configuracion-ventas .campo-config__cabecera label{color:#334155;font-size:.8rem;font-weight:700;margin:0}.configuracion-ventas .campo-config__cuerpo{margin-top:.55rem}.configuracion-ventas .campo-config .form-control{height:2.25rem;font-size:.875rem}.configuracion-ventas .vista-imagen{display:flex;align-items:center;justify-content:center;min-height:125px;max-height:185px;border:1px dashed #cbd5e1;border-radius:.65rem;background:#f8fafc;overflow:hidden;padding:.6rem}.configuracion-ventas .vista-imagen img{display:block;width:100%;height:auto;max-height:165px;object-fit:contain}.configuracion-ventas .vista-imagen img.monocromatica{filter:grayscale(1) contrast(1.45) brightness(1.06)}.configuracion-ventas .vista-imagen__vacia{color:#64748b;font-size:.85rem;text-align:center}.configuracion-ventas .pie-corto{min-height:4.5rem!important;resize:vertical}.configuracion-ventas .acciones-config{position:sticky;bottom:0;z-index:5;background:rgba(255,255,255,.96);border-top:1px solid #e2e8f0;padding:.8rem 0}.configuracion-ventas .acciones-config .btn{min-height:2.4rem;border-radius:.55rem;padding:.45rem 1rem}.configuracion-ventas .horarios-lista{display:grid;gap:.55rem}.configuracion-ventas .horario-item{align-items:end;background:#f8fafc;border:1px solid #e2e8f0;border-radius:.65rem;display:grid;gap:.55rem;grid-template-columns:minmax(180px,1.5fr) minmax(115px,.7fr) minmax(115px,.7fr) auto;padding:.65rem}.configuracion-ventas .horario-item .form-label{color:#334155;font-size:.75rem;font-weight:700;margin-bottom:.25rem}.configuracion-ventas .horario-vacio{border:1px dashed #cbd5e1;border-radius:.65rem;color:#64748b;font-size:.82rem;padding:.7rem;text-align:center}.configuracion-ventas .oculto{display:none!important}@media(max-width:767.98px){.configuracion-ventas .horario-item{grid-template-columns:1fr 1fr}.configuracion-ventas .horario-dias{grid-column:1/-1}.configuracion-ventas .horario-eliminar{grid-column:1/-1;justify-self:end}}@media(max-width:575.98px){.configuracion-ventas .seccion-compacta{padding:.8rem}}
.configuracion-ventas .vista-imagen{align-items:center;max-height:none;min-height:0;padding:0}
.configuracion-ventas .vista-imagen img{display:block;height:auto;max-height:none;max-width:100%;object-fit:contain;width:100%}
.configuracion-ventas .pais-moneda-sugerida{color:#475569;font-size:.8rem;margin-top:.4rem;min-height:1.2rem}
</style>

<div class="configuracion-ventas pb-3">
    <form id="configuracion-ventas-form" enctype="multipart/form-data" novalidate>
        <section class="seccion-compacta mb-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div
                        class="vista-imagen"
                        id="ventas-vista-imagen"
                        style="--ventas-logo-alto-maximo: {{ $medidasLogoActual['logo_max_height'] }};"
                    >
                        <img id="ventas-preview-image" src="{{ $tieneImagen ? route('configuracion.ventas.imagen') : '' }}" alt="Vista previa del encabezado" @class(['d-none' => ! $tieneImagen, 'monocromatica' => $adaptarMonocromatica])>
                        <div id="ventas-image-placeholder" @class(['vista-imagen__vacia', 'd-none' => $tieneImagen])>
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
                            <label class="form-label small fw-semibold mb-1" for="ventas-formato-impresion">Formato de impresión</label>
                            <select class="form-select form-select-sm" id="ventas-formato-impresion" name="formato_impresion">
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
                        <label class="btn btn-sm btn-outline-primary mb-0" for="ventas-imagen-encabezado">
                            <i class="bi bi-upload me-1"></i><span id="ventas-image-action-label">{{ $tieneImagen ? 'Cambiar imagen' : 'Seleccionar imagen' }}</span>
                        </label>
                        <input class="visually-hidden" type="file" id="ventas-imagen-encabezado" name="imagen_encabezado" accept="image/jpeg,image/png,image/webp">
                        <button class="btn btn-sm btn-outline-danger" type="button" id="ventas-delete-image" @disabled(! $tieneImagen)><i class="bi bi-trash me-1"></i>Eliminar imagen</button>
                        <span id="ventas-image-filename" class="small text-muted"></span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input class="erp-switch-control" type="checkbox" role="switch" id="ventas-adaptar-imagen" name="adaptar_imagen_monocromatica" value="1" @checked($adaptarMonocromatica)>
                        <label class="small mb-0" for="ventas-adaptar-imagen">Adaptar imagen para impresora monocromática</label>
                    </div>
                    <p class="small text-muted mt-2 mb-0">
                        Se recomienda utilizar una imagen horizontal, con una relación aproximada 3:1 o 4:1
                        (por ejemplo, 1200 × 300 px o superior). La imagen se adaptará automáticamente a
                        todos los formatos de impresión.
                    </p>
                    <input type="hidden" name="eliminar_imagen" id="ventas-eliminar-imagen" value="0">
                    <div id="ventas-imagen-error" class="invalid-feedback d-block"></div>
                    <div id="ventas-formato-error" class="invalid-feedback d-block"></div>
                </div>
            </div>
        </section>

        <div class="mb-2">
            <h2 class="seccion-titulo">Datos del negocio</h2>
            <p class="small text-muted mb-0">Activá los datos que deben imprimirse debajo de la imagen.</p>
        </div>

        <section class="seccion-compacta mb-3">
            <label class="form-label small fw-semibold" for="ventas-pais-comercio">País del comercio</label>
            <select class="form-select form-select-sm" id="ventas-pais-comercio" name="pais_comercio">
                <option value="">Seleccionar país</option>
                @foreach ($paises as $pais)
                    <option value="{{ $pais['codigo'] }}" @selected(($configuracion['pais_comercio'] ?? 'AR') === $pais['codigo'])>
                        {{ $pais['nombre'] }}
                    </option>
                @endforeach
            </select>
            <div class="pais-moneda-sugerida" id="ventas-moneda-sugerida" aria-live="polite"></div>
            <div class="invalid-feedback d-block" id="ventas-pais-error"></div>
        </section>

        <div class="row g-2 mb-3">
            @foreach ($campos as $campo)
                @php
                    [$nombre, $etiqueta, $tipo, $placeholder, $ancho] = $campo;
                    $clave = $campo[5] ?? $nombre;
                    $indicador = 'imprimir_'.$clave;
                    $imprimir = ($configuracion[$indicador] ?? '1') === '1';
                @endphp
                <div class="col-12 col-md-6 {{ $ancho }}">
                    <div class="campo-config" data-ventas-campo>
                        <div class="campo-config__cabecera">
                            <label for="ventas-{{ $nombre }}">{{ $etiqueta }}</label>
                            <input class="erp-switch-control js-ventas-imprimir" type="checkbox" role="switch" id="ventas-{{ $indicador }}" name="{{ $indicador }}" value="1" aria-label="Imprimir {{ $etiqueta }}" @checked($imprimir)>
                        </div>
                        <div class="campo-config__cuerpo @if(!$imprimir) oculto @endif" data-ventas-campo-cuerpo>
                            <input class="form-control form-control-sm" type="{{ $tipo }}" id="ventas-{{ $nombre }}" name="{{ $clave }}" value="{{ $configuracion[$nombre] ?? '' }}" placeholder="{{ $placeholder }}" @disabled(!$imprimir)>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="card mb-3">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div>
                        <h2 class="seccion-titulo mb-1">Horarios</h2>
                        <p class="small text-muted mb-0">Definí uno o varios días y rangos horarios.</p>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" type="button" id="ventas-agregar-horario">
                        <i class="bi bi-plus-lg me-1"></i>Agregar horario
                    </button>
                </div>
                <input type="hidden" id="ventas-horario-comercial" name="horario_comercial" value="[]">
                <div class="horarios-lista" id="ventas-horarios-lista"></div>
                <div class="horario-vacio" id="ventas-horarios-vacio">Todavía no hay horarios configurados.</div>
                <div class="invalid-feedback d-block" id="ventas-horarios-error"></div>
                <template id="ventas-horario-template">
                    <div class="horario-item" data-ventas-horario>
                        <div class="horario-dias">
                            <label class="form-label">Días</label>
                            <select class="form-select form-select-sm" data-ventas-horario-dias aria-label="Días del horario">
                                @foreach ($opcionesDiasHorario as $opcionDia)
                                    <option value="{{ $opcionDia }}">{{ $opcionDia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Desde</label>
                            <input class="form-control form-control-sm" type="time" step="60" data-ventas-horario-desde required>
                        </div>
                        <div>
                            <label class="form-label">Hasta</label>
                            <input class="form-control form-control-sm" type="time" step="60" data-ventas-horario-hasta required>
                        </div>
                        <button class="btn btn-sm btn-outline-danger horario-eliminar" type="button" data-ventas-eliminar-horario>
                            <i class="bi bi-trash me-1"></i>Eliminar
                        </button>
                    </div>
                </template>
            </div>
        </section>

        <section class="seccion-compacta mb-3">
            <label class="seccion-titulo d-block mb-2" for="ventas-texto-ticket">Pie del ticket</label>
            <textarea class="form-control form-control-sm pie-corto" id="ventas-texto-ticket" name="texto_ticket" placeholder="Gracias por elegirnos.">{{ $configuracion['texto_pie_ticket'] ?? '' }}</textarea>
        </section>

        <div class="acciones-config">
            <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                <span id="ventas-configuracion-estado" class="small me-auto" role="status" aria-live="polite"></span>
                <a class="btn btn-secondary" href="{{ route('ventas.nueva') }}">Cancelar</a>
                <button class="btn btn-primary" type="submit" id="ventas-guardar-configuracion"><i class="bi bi-check2 me-1"></i>Guardar configuración</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    'use strict';
    const form = document.getElementById('configuracion-ventas-form');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const estado = document.getElementById('ventas-configuracion-estado');
    const inputImagen = document.getElementById('ventas-imagen-encabezado');
    const imagen = document.getElementById('ventas-preview-image');
    const vistaImagen = document.getElementById('ventas-vista-imagen');
    const formatoImpresion = document.getElementById('ventas-formato-impresion');
    const marcadorImagen = document.getElementById('ventas-image-placeholder');
    const botonEliminar = document.getElementById('ventas-delete-image');
    const eliminarImagen = document.getElementById('ventas-eliminar-imagen');
    const adaptarMonocromatica = document.getElementById('ventas-adaptar-imagen');
    const nombreArchivo = document.getElementById('ventas-image-filename');
    const etiquetaImagen = document.getElementById('ventas-image-action-label');
    const botonGuardar = document.getElementById('ventas-guardar-configuracion');
    const listaHorarios = document.getElementById('ventas-horarios-lista');
    const horarioVacio = document.getElementById('ventas-horarios-vacio');
    const horarioInput = document.getElementById('ventas-horario-comercial');
    const horarioTemplate = document.getElementById('ventas-horario-template');
    const agregarHorarioBoton = document.getElementById('ventas-agregar-horario');
    const horariosError = document.getElementById('ventas-horarios-error');
    const opcionesDiasHorario = @json($opcionesDiasHorario);
    const horariosIniciales = @json($horariosAtencion);
    const formatosLogo = @json($formatosLogo);
    const paises = @json($paises);
    const paisComercio = document.getElementById('ventas-pais-comercio');
    const monedaSugerida = document.getElementById('ventas-moneda-sugerida');
    let urlTemporal = null;

    const mostrarMonedaSugerida = () => {
        const pais = paises.find((item) => item.codigo === paisComercio.value);
        const tieneMoneda = pais && pais.moneda_codigo;
        monedaSugerida.textContent = tieneMoneda
            ? `Moneda oficial sugerida: ${pais.moneda_nombre} (${pais.moneda_codigo}) · ${pais.simbolo} · ${pais.decimales} decimales. Podés personalizar estos datos en Monedas.`
            : 'El país seleccionado no posee una moneda oficial disponible en el catálogo.';
    };

    const sincronizarHorarios = () => {
        const horarios = [...listaHorarios.querySelectorAll('[data-ventas-horario]')].map((bloque) => ({
            dias: bloque.querySelector('[data-ventas-horario-dias]').value,
            desde: bloque.querySelector('[data-ventas-horario-desde]').value,
            hasta: bloque.querySelector('[data-ventas-horario-hasta]').value,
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
        const bloque = fragmento.querySelector('[data-ventas-horario]');
        bloque.querySelector('[data-ventas-horario-dias]').value = dias;
        bloque.querySelector('[data-ventas-horario-desde]').value = desde;
        bloque.querySelector('[data-ventas-horario-hasta]').value = hasta;
        bloque.querySelector('[data-ventas-eliminar-horario]').addEventListener('click', () => {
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
        const cuerpo = interruptor.closest('[data-ventas-campo]').querySelector('[data-ventas-campo-cuerpo]');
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

    const actualizarEscalaLogo = () => {
        const medidas = formatosLogo[formatoImpresion.value] || formatosLogo['80'];
        vistaImagen.style.setProperty('--ventas-logo-alto-maximo', medidas.logo_max_height);
    };

    form.querySelectorAll('.js-ventas-imprimir').forEach((interruptor) => {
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
    formatoImpresion.addEventListener('change', actualizarEscalaLogo);
    actualizarEscalaLogo();
    paisComercio.addEventListener('change', () => {
        document.getElementById('ventas-pais-error').textContent = '';
        mostrarMonedaSugerida();
    });
    mostrarMonedaSugerida();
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
            document.getElementById('ventas-imagen-error').textContent = '';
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
        estado.className = 'small text-muted me-auto';

        botonGuardar.disabled = true;
        document.getElementById('ventas-imagen-error').textContent = '';
        document.getElementById('ventas-formato-error').textContent = '';
        document.getElementById('ventas-pais-error').textContent = '';
        horariosError.textContent = '';
        sincronizarHorarios();

        try {
            if (! form.checkValidity()) {
                form.reportValidity();
                throw new Error('Revisá los horarios de atención.');
            }
            const respuesta = await window.operacionesERP.solicitar('{{ route('configuracion.ventas.guardar') }}', {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'},
                body: new FormData(form),
            });
            const datos = await respuesta.json();

            if (! respuesta.ok || ! datos.ok) {
                document.getElementById('ventas-imagen-error').textContent = datos.errors?.imagen_encabezado ?? '';
                document.getElementById('ventas-formato-error').textContent = datos.errors?.formato_impresion ?? '';
                document.getElementById('ventas-pais-error').textContent = datos.errors?.pais_comercio ?? '';
                horariosError.textContent = datos.errors?.horario_comercial ?? '';
                throw new Error(datos.mensaje || 'No se pudo guardar.');
            }
            estado.className = 'small text-success me-auto';

            eliminarImagen.value = '0';
            inputImagen.value = '';

            if (datos.imagen_url) {
                mostrarImagen(datos.imagen_url);
            }
        } catch (error) {
            estado.className = 'small text-danger me-auto';
            window.mostrarAlertaGlobal(error.message || 'No se pudo guardar.', 'error');
        } finally {
            botonGuardar.disabled = false;
        }
    });
})();
</script>
@endpush
