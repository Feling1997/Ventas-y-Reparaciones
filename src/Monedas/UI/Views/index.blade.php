@extends('core::layouts.app')

@section('titulo', 'Monedas')

@section('contenido')
<style>
    .monedas-screen {
        display: grid;
        gap: .75rem;
    }

    .monedas-toolbar {
        display: flex;
        justify-content: flex-end;
    }

    .monedas-screen .monedas-tabla-panel,
    .monedas-screen .monedas-nueva-panel {
        margin: 0;
        width: 100%;
    }

    .monedas-nueva-grid,
    .monedas-editar-grid {
        display: grid;
        gap: .6rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .monedas-nueva-acciones {
        display: flex;
        grid-column: 1 / -1;
        justify-content: flex-end;
    }

    .monedas-switch-fila {
        align-items: center;
        display: flex;
        justify-content: space-between;
        min-height: 34px;
    }

    .monedas-autocompletar {
        grid-column: 1 / -1;
        position: relative;
    }

    .monedas-sugerencias {
        background: var(--bs-body-bg, #fff);
        border: 1px solid var(--bs-border-color, #dee2e6);
        border-radius: .5rem;
        box-shadow: 0 .5rem 1rem rgba(15, 23, 42, .12);
        display: none;
        left: 0;
        max-height: 16rem;
        overflow-y: auto;
        position: absolute;
        right: 0;
        top: calc(100% + .25rem);
        z-index: 20;
    }

    .monedas-sugerencias.is-visible {
        display: block;
    }

    .monedas-sugerencia {
        align-items: center;
        background: transparent;
        border: 0;
        border-bottom: 1px solid var(--bs-border-color, #dee2e6);
        color: inherit;
        display: flex;
        gap: .65rem;
        padding: .55rem .7rem;
        text-align: left;
        width: 100%;
    }

    .monedas-sugerencia:hover,
    .monedas-sugerencia:focus-visible {
        background: var(--bs-tertiary-bg, #f8f9fa);
    }

    .monedas-sugerencia:last-child {
        border-bottom: 0;
    }

    .monedas-sugerencia-codigo {
        font-weight: 700;
        min-width: 3.5rem;
    }

    #modalEditarMoneda .modal-dialog {
        max-width: 700px;
    }

    #modalEditarMoneda .modal-content {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .28);
    }

    #modalEditarMoneda .modal-header,
    #modalEditarMoneda .modal-body {
        padding: .75rem .9rem;
    }

    #form-editar-moneda {
        display: grid;
        gap: .65rem;
    }

    #form-editar-moneda .acciones {
        justify-content: flex-end;
        margin-bottom: 0;
    }

    @media (max-width: 680px) {
        .monedas-nueva-grid,
        .monedas-editar-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="compact-screen configuracion-screen monedas-screen">
    <div class="monedas-toolbar">
        <button class="btn btn-primary" id="nueva-moneda" type="button">
            <i class="bi bi-plus-lg me-1"></i>Nueva moneda
        </button>
    </div>

    <section class="content-panel erp-card fill-panel monedas-tabla-panel">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Código</th>
                        <th>Símbolo</th>
                        <th class="text-center">Decimales</th>
                        <th class="text-end">Valor</th>
                        <th>Principal</th>
                        <th>Activo</th>
                        <th class="text-end">Editar</th>
                    </tr>
                </thead>
                <tbody id="tabla-monedas"></tbody>
            </table>
        </div>
    </section>

    <section class="content-panel erp-card monedas-nueva-panel" id="nueva-moneda-formulario">
        <form id="form-nueva-moneda">
            <div class="monedas-nueva-grid">
                <label class="monedas-autocompletar">Buscar moneda
                    <input id="nueva-moneda-busqueda" type="search" autocomplete="off" placeholder="Nombre, código o símbolo">
                    <span class="form-text">Seleccione una sugerencia para completar los datos ISO. Luego puede modificarlos.</span>
                    <span class="monedas-sugerencias" id="nueva-moneda-sugerencias"></span>
                </label>
                <label>Nombre
                    <input id="nueva-moneda-nombre" name="nombre" type="text" maxlength="60" required>
                </label>
                <label>Código
                    <input class="text-uppercase" id="nueva-moneda-codigo" name="codigo" type="text" maxlength="3" required>
                </label>
                <label>Símbolo
                    <input id="nueva-moneda-simbolo" name="simbolo" type="text" maxlength="10" required>
                </label>
                <label>Decimales
                    <input id="nueva-moneda-decimales" name="decimales" type="number" min="0" max="8" value="2" required>
                </label>
                <label>Separador decimal
                    <input id="nueva-moneda-separador-decimal" name="separador_decimal" type="text" maxlength="1" value="," required>
                </label>
                <label>Separador de miles
                    <input id="nueva-moneda-separador-miles" name="separador_miles" type="text" maxlength="1" value="." required>
                </label>
                <label>Posición del símbolo
                    <select id="nueva-moneda-posicion-simbolo" name="posicion_simbolo" required>
                        <option value="antes">Antes del importe</option>
                        <option value="despues">Después del importe</option>
                    </select>
                </label>
                <label>Valor en moneda principal
                    <input id="nueva-moneda-conversion" name="valor_conversion" type="text" inputmode="decimal" maxlength="39" pattern="\d+(?:[\.,]\d{1,3})?" required>
                </label>
                <label class="switch-row monedas-switch-fila">
                    <span>Activo</span>
                    <input id="nueva-moneda-activa" class="erp-switch-control" name="activa" value="1" type="checkbox" role="switch" checked>
                </label>
                <div class="monedas-nueva-acciones">
                    <button class="btn btn-primary" id="guardar-nueva-moneda" type="submit">Guardar nueva moneda</button>
                </div>
            </div>
        </form>
    </section>
</div>

<div class="modal fade" tabindex="-1" id="modalEditarMoneda" aria-labelledby="modalEditarMonedaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEditarMonedaLabel">Editar moneda</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="form-editar-moneda">
                    <input id="editar-moneda-id" type="hidden">
                    <div class="monedas-editar-grid">
                        <label>Nombre
                            <input id="editar-moneda-nombre" name="nombre" type="text" maxlength="60" required>
                        </label>
                        <label>Código
                            <input class="text-uppercase" id="editar-moneda-codigo" name="codigo" type="text" maxlength="3" required>
                        </label>
                        <label>Símbolo
                            <input id="editar-moneda-simbolo" name="simbolo" type="text" maxlength="10" required>
                        </label>
                        <label>Decimales
                            <input id="editar-moneda-decimales" name="decimales" type="number" min="0" max="8" required>
                        </label>
                        <label>Separador decimal
                            <input id="editar-moneda-separador-decimal" name="separador_decimal" type="text" maxlength="1" required>
                        </label>
                        <label>Separador de miles
                            <input id="editar-moneda-separador-miles" name="separador_miles" type="text" maxlength="1" required>
                        </label>
                        <label>Posición del símbolo
                            <select id="editar-moneda-posicion-simbolo" name="posicion_simbolo" required>
                                <option value="antes">Antes del importe</option>
                                <option value="despues">Después del importe</option>
                            </select>
                        </label>
                        <label>Valor en moneda principal
                            <input id="editar-moneda-conversion" name="valor_conversion" type="text" inputmode="decimal" maxlength="39" pattern="\d+(?:[\.,]\d{1,3})?" required>
                        </label>
                        <label class="switch-row monedas-switch-fila">
                            <span>Activo</span>
                            <input id="editar-moneda-activa" class="erp-switch-control" name="activa" value="1" type="checkbox" role="switch">
                        </label>
                        <label class="switch-row monedas-switch-fila">
                            <span>Moneda principal</span>
                            <input id="editar-moneda-principal" class="erp-switch-control" name="es_base" value="1" type="checkbox" role="switch">
                        </label>
                    </div>
                    <div class="acciones">
                        <button class="btn btn-primary" id="guardar-editar-moneda" type="submit">Guardar</button>
                        <button class="btn-light-action" type="button" data-bs-dismiss="modal">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalConfirmarMonedaPrincipal" aria-labelledby="modalConfirmarMonedaPrincipalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarMonedaPrincipalLabel">Cambiar moneda principal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                Al cambiar la moneda principal se convertirán todos los costos y precios actuales de Productos y los importes operativos de Stock. Los datos históricos no serán modificados. ¿Desea continuar?
            </div>
            <div class="modal-footer">
                <button class="btn-light-action" type="button" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary" id="confirmar-moneda-principal" type="button">Continuar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const formularioNuevo = document.getElementById('form-nueva-moneda');
    const panelFormularioNuevo = document.getElementById('nueva-moneda-formulario');
    const busquedaNueva = document.getElementById('nueva-moneda-busqueda');
    const sugerenciasNuevas = document.getElementById('nueva-moneda-sugerencias');
    const nombreNuevo = document.getElementById('nueva-moneda-nombre');
    const codigoNuevo = document.getElementById('nueva-moneda-codigo');
    const simboloNuevo = document.getElementById('nueva-moneda-simbolo');
    const decimalesNuevos = document.getElementById('nueva-moneda-decimales');
    const separadorDecimalNuevo = document.getElementById('nueva-moneda-separador-decimal');
    const separadorMilesNuevo = document.getElementById('nueva-moneda-separador-miles');
    const posicionSimboloNueva = document.getElementById('nueva-moneda-posicion-simbolo');
    const conversionNueva = document.getElementById('nueva-moneda-conversion');
    const activaNueva = document.getElementById('nueva-moneda-activa');
    const botonGuardarNuevo = document.getElementById('guardar-nueva-moneda');
    const formularioEditar = document.getElementById('form-editar-moneda');
    const modalEditarElemento = document.getElementById('modalEditarMoneda');
    const modalEditar = bootstrap.Modal.getOrCreateInstance(modalEditarElemento);
    const identificadorEditar = document.getElementById('editar-moneda-id');
    const nombreEditar = document.getElementById('editar-moneda-nombre');
    const codigoEditar = document.getElementById('editar-moneda-codigo');
    const simboloEditar = document.getElementById('editar-moneda-simbolo');
    const decimalesEditar = document.getElementById('editar-moneda-decimales');
    const separadorDecimalEditar = document.getElementById('editar-moneda-separador-decimal');
    const separadorMilesEditar = document.getElementById('editar-moneda-separador-miles');
    const posicionSimboloEditar = document.getElementById('editar-moneda-posicion-simbolo');
    const conversionEditar = document.getElementById('editar-moneda-conversion');
    const activaEditar = document.getElementById('editar-moneda-activa');
    const principalEditar = document.getElementById('editar-moneda-principal');
    const botonGuardarEditar = document.getElementById('guardar-editar-moneda');
    const modalConfirmarElemento = document.getElementById('modalConfirmarMonedaPrincipal');
    const modalConfirmar = bootstrap.Modal.getOrCreateInstance(modalConfirmarElemento);
    const botonConfirmarPrincipal = document.getElementById('confirmar-moneda-principal');
    const tabla = document.getElementById('tabla-monedas');
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const urlMonedas = @json(route('configuracion.monedas.store'));
    const monedas = @json($monedas);
    const catalogoMonedas = @json($catalogoMonedas);
    let reabrirEdicionAlCerrarConfirmacion = false;

    const agregarCelda = (fila, texto, clase = '') => {
        const celda = document.createElement('td');
        celda.textContent = texto;
        celda.className = clase;
        fila.appendChild(celda);
    };

    const datosMoneda = (
        nombre,
        codigo,
        simbolo,
        decimales,
        separadorDecimal,
        separadorMiles,
        posicionSimbolo,
        conversion,
        activa,
        esBase = false
    ) => {
        const resultado = {
            nombre: nombre.value,
            codigo: codigo.value,
            simbolo: simbolo.value,
            decimales: decimales.value,
            separador_decimal: separadorDecimal.value,
            separador_miles: separadorMiles.value,
            posicion_simbolo: posicionSimbolo.value,
            valor_conversion: conversion.value.trim().replace(',', '.'),
            activa: activa.checked ? 1 : 0,
            es_base: esBase ? 1 : 0,
        };

        return resultado;
    };

    const normalizarBusqueda = (texto) => {
        const resultado = String(texto)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase('es');

        return resultado;
    };

    const monedasSugeridas = (termino) => {
        const consulta = normalizarBusqueda(termino.trim());
        const resultado = consulta === ''
            ? []
            : catalogoMonedas.filter((moneda) => {
                const texto = normalizarBusqueda(
                    `${moneda.nombre} ${moneda.codigo} ${moneda.simbolo}`
                );

                return texto.includes(consulta);
            }).slice(0, 30);

        return resultado;
    };

    const ocultarSugerencias = () => {
        sugerenciasNuevas.classList.remove('is-visible');
        sugerenciasNuevas.replaceChildren();
    };

    const completarDesdeCatalogo = (moneda) => {
        nombreNuevo.value = moneda.nombre;
        codigoNuevo.value = moneda.codigo;
        simboloNuevo.value = moneda.simbolo;
        decimalesNuevos.value = String(moneda.decimales);
        separadorDecimalNuevo.value = moneda.separador_decimal;
        separadorMilesNuevo.value = moneda.separador_miles;
        posicionSimboloNueva.value = moneda.posicion_simbolo;
        busquedaNueva.value = `${moneda.codigo} - ${moneda.nombre}`;
        ocultarSugerencias();
        conversionNueva.focus();
    };

    const renderizarSugerencias = () => {
        const sugeridas = monedasSugeridas(busquedaNueva.value);
        sugerenciasNuevas.replaceChildren();

        sugeridas.forEach((moneda) => {
            const boton = document.createElement('button');
            const codigo = document.createElement('span');
            const nombre = document.createElement('span');
            boton.className = 'monedas-sugerencia';
            boton.type = 'button';
            boton.dataset.codigoCatalogo = moneda.codigo;
            codigo.className = 'monedas-sugerencia-codigo';
            codigo.textContent = moneda.codigo;
            nombre.textContent = `${moneda.nombre} · ${moneda.simbolo} · ${moneda.decimales} dec.`;
            boton.append(codigo, nombre);
            sugerenciasNuevas.appendChild(boton);
        });

        sugerenciasNuevas.classList.toggle('is-visible', sugeridas.length > 0);
    };

    const mensajeError = (payload) => {
        let mensaje = payload.message || payload.mensaje || 'No se pudo guardar la moneda.';
        const errores = payload.errors || {};
        const primerError = Object.values(errores).flat()[0];

        if (primerError) {
            mensaje = primerError;
        }

        return mensaje;
    };

    const solicitarGuardado = async (monedaId, datos) => {
        const editando = monedaId !== '';
        const destino = editando ? `${urlMonedas}/${monedaId}` : urlMonedas;
        let resultado;

        try {
            const respuesta = await window.operacionesERP.solicitar(destino, {
                method: editando ? 'PUT' : 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify(datos),
            });
            const payload = await respuesta.json();
            resultado = {ok: respuesta.ok, payload};
        } catch (error) {
            resultado = {
                ok: false,
                payload: {mensaje: 'No se pudo comunicar con el servidor.'},
            };
        }

        return resultado;
    };

    const actualizarColeccion = (moneda) => {
        const posicion = monedas.findIndex((item) => item.id === moneda.id);

        if (posicion >= 0) {
            monedas[posicion] = moneda;
        } else {
            monedas.push(moneda);
        }

        monedas.sort((primera, segunda) => Number(segunda.es_base) - Number(primera.es_base)
            || primera.nombre.localeCompare(segunda.nombre, 'es'));
    };

    const reemplazarColeccion = (nuevasMonedas) => {
        monedas.splice(0, monedas.length, ...nuevasMonedas);
    };

    const formatearValorConversion = (valor, moneda, agrupar = true) => {
        const normalizado = String(valor).trim().replace(',', '.');
        const partes = normalizado.split('.', 2);
        const enteroBase = (partes[0] || '0').replace(/^0+(?=\d)/, '');
        const decimales = (partes[1] || '').slice(0, 3).replace(/0+$/, '');
        const entero = agrupar
            ? enteroBase.replace(/\B(?=(\d{3})+(?!\d))/g, moneda.separador_miles)
            : enteroBase;
        const resultado = decimales === ''
            ? entero
            : `${entero}${moneda.separador_decimal}${decimales}`;

        return resultado;
    };

    const crearInterruptorTabla = (moneda) => {
        const interruptor = document.createElement('input');
        interruptor.className = 'erp-switch-control';
        interruptor.type = 'checkbox';
        interruptor.role = 'switch';
        interruptor.checked = Boolean(moneda.activa);
        interruptor.disabled = Boolean(moneda.es_base);

        if (! moneda.es_base) {
            interruptor.dataset.activaMoneda = String(moneda.id);
        }

        interruptor.setAttribute('aria-label', `Cambiar estado de ${moneda.nombre}`);

        return interruptor;
    };

    const renderizarTabla = () => {
        tabla.replaceChildren();

        if (monedas.length === 0) {
            const fila = document.createElement('tr');
            const celda = document.createElement('td');
            celda.className = 'text-center text-muted';
            celda.colSpan = 8;
            celda.textContent = 'No hay monedas registradas.';
            fila.appendChild(celda);
            tabla.appendChild(fila);
        } else {
            monedas.forEach((moneda) => {
                const fila = document.createElement('tr');
                agregarCelda(fila, moneda.nombre);
                agregarCelda(fila, moneda.codigo);
                agregarCelda(fila, moneda.simbolo);
                agregarCelda(fila, String(moneda.decimales), 'text-center');
                agregarCelda(
                    fila,
                    formatearValorConversion(moneda.valor_conversion, moneda),
                    'text-end'
                );
                agregarCelda(fila, moneda.es_base ? 'Sí' : 'No');

                const celdaActivo = document.createElement('td');
                celdaActivo.appendChild(crearInterruptorTabla(moneda));

                fila.appendChild(celdaActivo);
                const acciones = document.createElement('td');
                acciones.className = 'text-end';

                const boton = document.createElement('button');
                boton.className = 'btn btn-sm btn-outline-primary';
                boton.type = 'button';
                boton.dataset.editarMoneda = String(moneda.id);
                boton.textContent = 'Editar';
                acciones.appendChild(boton);

                fila.appendChild(acciones);
                tabla.appendChild(fila);
            });
        }
    };

    const cargarModal = (moneda) => {
        identificadorEditar.value = String(moneda.id);
        nombreEditar.value = moneda.nombre;
        codigoEditar.value = moneda.codigo;
        simboloEditar.value = moneda.simbolo;
        decimalesEditar.value = String(moneda.decimales);
        separadorDecimalEditar.value = moneda.separador_decimal;
        separadorMilesEditar.value = moneda.separador_miles;
        posicionSimboloEditar.value = moneda.posicion_simbolo;
        conversionEditar.value = formatearValorConversion(moneda.valor_conversion, moneda, false);
        activaEditar.checked = Boolean(moneda.activa);
        activaEditar.disabled = Boolean(moneda.es_base);
        conversionEditar.readOnly = Boolean(moneda.es_base);
        principalEditar.checked = Boolean(moneda.es_base);
        principalEditar.disabled = Boolean(moneda.es_base);
        modalEditar.show();
    };

    formularioNuevo.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        botonGuardarNuevo.disabled = true;
        const resultado = await solicitarGuardado(
            '',
            datosMoneda(
                nombreNuevo,
                codigoNuevo,
                simboloNuevo,
                decimalesNuevos,
                separadorDecimalNuevo,
                separadorMilesNuevo,
                posicionSimboloNueva,
                conversionNueva,
                activaNueva,
                false
            )
        );

        if (resultado.ok) {
            actualizarColeccion(resultado.payload.moneda);
            renderizarTabla();
            formularioNuevo.reset();
            activaNueva.checked = true;
            decimalesNuevos.value = '2';
            separadorDecimalNuevo.value = ',';
            separadorMilesNuevo.value = '.';
            posicionSimboloNueva.value = 'antes';
            ocultarSugerencias();
            window.mostrarAlertaGlobal(resultado.payload.mensaje, 'exito');
        } else {
            window.mostrarAlertaGlobal(mensajeError(resultado.payload), 'error');
        }

        botonGuardarNuevo.disabled = false;
    });

    const guardarEdicion = async () => {
        reabrirEdicionAlCerrarConfirmacion = false;
        botonGuardarEditar.disabled = true;
        botonConfirmarPrincipal.disabled = true;
        const textoGuardar = botonGuardarEditar.textContent;
        const textoConfirmar = botonConfirmarPrincipal.textContent;
        botonGuardarEditar.textContent = 'Procesando...';
        botonConfirmarPrincipal.textContent = 'Procesando...';
        const resultado = await solicitarGuardado(
            identificadorEditar.value,
            datosMoneda(
                nombreEditar,
                codigoEditar,
                simboloEditar,
                decimalesEditar,
                separadorDecimalEditar,
                separadorMilesEditar,
                posicionSimboloEditar,
                conversionEditar,
                activaEditar,
                principalEditar.checked
            )
        );

        if (resultado.ok) {
            if (Array.isArray(resultado.payload.monedas)) {
                reemplazarColeccion(resultado.payload.monedas);
            } else {
                actualizarColeccion(resultado.payload.moneda);
            }

            renderizarTabla();
            modalConfirmar.hide();
            modalEditar.hide();
            window.mostrarAlertaGlobal(resultado.payload.mensaje, 'exito');
        } else {
            reabrirEdicionAlCerrarConfirmacion = true;
            window.mostrarAlertaGlobal(mensajeError(resultado.payload), 'error');
        }

        botonGuardarEditar.disabled = false;
        botonConfirmarPrincipal.disabled = false;
        botonGuardarEditar.textContent = textoGuardar;
        botonConfirmarPrincipal.textContent = textoConfirmar;
    };

    formularioEditar.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const monedaEditada = monedas.find(
            (item) => String(item.id) === identificadorEditar.value
        );
        const cambiaPrincipal = principalEditar.checked
            && monedaEditada !== undefined
            && ! monedaEditada.es_base;

        if (cambiaPrincipal) {
            reabrirEdicionAlCerrarConfirmacion = true;
            modalEditarElemento.addEventListener('hidden.bs.modal', () => {
                modalConfirmar.show();
            }, {once: true});
            modalEditar.hide();
        } else {
            await guardarEdicion();
        }
    });

    botonConfirmarPrincipal.addEventListener('click', async () => {
        await guardarEdicion();
    });

    modalConfirmarElemento.addEventListener('hidden.bs.modal', () => {
        if (reabrirEdicionAlCerrarConfirmacion) {
            reabrirEdicionAlCerrarConfirmacion = false;
            modalEditar.show();
        }
    });

    tabla.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-editar-moneda]');

        if (boton !== null) {
            const moneda = monedas.find((item) => String(item.id) === boton.dataset.editarMoneda);

            if (moneda !== undefined) {
                cargarModal(moneda);
            }
        }
    });

    tabla.addEventListener('change', async (evento) => {
        const interruptor = evento.target.closest('[data-activa-moneda]');

        if (interruptor !== null) {
            const moneda = monedas.find((item) => String(item.id) === interruptor.dataset.activaMoneda);

            if (moneda !== undefined && ! moneda.es_base) {
                interruptor.disabled = true;
                const resultado = await solicitarGuardado(String(moneda.id), {
                    nombre: moneda.nombre,
                    codigo: moneda.codigo,
                    simbolo: moneda.simbolo,
                    decimales: moneda.decimales,
                    separador_decimal: moneda.separador_decimal,
                    separador_miles: moneda.separador_miles,
                    posicion_simbolo: moneda.posicion_simbolo,
                    valor_conversion: moneda.valor_conversion,
                    activa: interruptor.checked ? 1 : 0,
                    es_base: 0,
                });

                if (resultado.ok) {
                    actualizarColeccion(resultado.payload.moneda);
                    renderizarTabla();
                    window.mostrarAlertaGlobal(resultado.payload.mensaje, 'exito');
                } else {
                    interruptor.checked = Boolean(moneda.activa);
                    interruptor.disabled = false;
                    window.mostrarAlertaGlobal(mensajeError(resultado.payload), 'error');
                }
            }
        }
    });

    document.getElementById('nueva-moneda').addEventListener('click', () => {
        panelFormularioNuevo.scrollIntoView({behavior: 'smooth', block: 'start'});
        window.setTimeout(() => busquedaNueva.focus({preventScroll: true}), 300);
    });

    busquedaNueva.addEventListener('input', renderizarSugerencias);
    busquedaNueva.addEventListener('focus', renderizarSugerencias);
    sugerenciasNuevas.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-codigo-catalogo]');

        if (boton !== null) {
            const moneda = catalogoMonedas.find(
                (item) => item.codigo === boton.dataset.codigoCatalogo
            );

            if (moneda !== undefined) {
                completarDesdeCatalogo(moneda);
            }
        }
    });
    document.addEventListener('click', (evento) => {
        const dentroAutocompletar = evento.target.closest('.monedas-autocompletar') !== null;

        if (! dentroAutocompletar) {
            ocultarSugerencias();
        }
    });

    modalEditarElemento.addEventListener('shown.bs.modal', () => nombreEditar.focus());
    renderizarTabla();
})();
</script>
@endpush
