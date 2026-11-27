@extends('core::layouts.app')

@section('titulo', 'Reparaciones')

@section('contenido')
<style>
    #reparacion-pin-telefono.pin-oculto { -webkit-text-security: disc; }
    .reparaciones-paginacion { display:flex; align-items:center; justify-content:center; gap:.7rem; margin-top:.75rem; }
    .reparaciones-paginacion .btn { min-height:0; padding:.2rem .55rem; font-size:.8rem; }
    .reparaciones-paginacion .btn:disabled { opacity:.45; cursor:default; }
    #panelNuevaReparacion .modal-content,
    #modalHistorialCliente .modal-content,
    #modalReparacionGuardada .modal-content,
    #modalEliminarSugerencia .modal-content,
    #modalEntregarReparacion .modal-content,
    #modalDetalleReparacion .modal-content,
    #modalAdjuntos .modal-content {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .28);
    }

    #panelNuevaReparacion .modal-header,
    #panelNuevaReparacion .modal-body,
    #panelNuevaReparacion .modal-footer,
    #modalHistorialCliente .modal-header,
    #modalHistorialCliente .modal-body,
    #modalReparacionGuardada .modal-body,
    #modalEliminarSugerencia .modal-body,
    #modalEliminarSugerencia .modal-footer,
    #modalReparacionGuardada .modal-footer,
    #modalEntregarReparacion .modal-header,
    #modalEntregarReparacion .modal-body,
    #modalEntregarReparacion .modal-footer,
    #modalDetalleReparacion .modal-header,
    #modalDetalleReparacion .modal-body,
    #modalAdjuntos .modal-header,
    #modalAdjuntos .modal-body {
        padding: .75rem .9rem;
    }

    #panelNuevaReparacion .modal-content > form {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }

    #panelNuevaReparacion .modal-body {
        overflow-y: auto;
    }

    #panelNuevaReparacion .modal-footer {
        flex: 0 0 auto;
    }

    .reparacion-seccion {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: .7rem;
    }

    .reparacion-seccion h6 {
        color: #334155;
        font-weight: 700;
        margin: 0 0 .55rem;
    }

    .reparacion-buscador-cliente,
    .reparacion-buscador-equipo {
        position: relative;
    }

    .reparacion-sugerencias {
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .12);
        display: grid;
        gap: .2rem;
        left: 0;
        margin-top: .25rem;
        max-height: 190px;
        overflow-y: auto;
        padding: .25rem;
        position: absolute;
        right: 0;
        z-index: 1080;
    }

    .reparacion-sugerencias:empty {
        display: none;
    }

    .reparacion-sugerencia-fila {
        align-items: center;
        display: flex;
        gap: .35rem;
        min-width: 0;
        width: 100%;
    }

    .reparacion-sugerencia {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 8px;
        color: #111827;
        display: flex;
        flex: 1 1 auto;
        gap: .65rem;
        justify-content: flex-start;
        min-height: 34px;
        min-width: 0;
        padding: .4rem .5rem;
        text-align: left;
    }

    .reparacion-sugerencia:hover {
        background: #eff6ff;
    }

    .reparacion-sugerencia-nombre {
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .reparacion-sugerencia-telefono {
        color: #64748b;
        margin-left: auto;
        white-space: nowrap;
    }

    .reparacion-sugerencia-eliminar {
        align-items: center;
        display: inline-flex;
        flex: 0 0 32px;
        height: 32px;
        justify-content: center;
        margin-left: auto;
        padding: 0;
        width: 32px;
    }

    #panelNuevaReparacion .input-group {
        flex-wrap: nowrap;
    }

    #panelNuevaReparacion .input-group #reparacion-pin-telefono {
        flex: 1 1 auto;
        min-width: 0;
        width: 1%;
    }

    #panelNuevaReparacion .input-group #alternar-pin-telefono {
        flex: 0 0 42px;
        width: 42px;
    }

    .telefono-pin-cabecera,
    .telefono-pin-campos {
        align-items: center;
        display: grid;
        gap: .5rem;
        grid-template-columns: minmax(0, 1fr) 9.5rem;
    }

    .telefono-pin-cabecera label {
        margin: 0;
    }

    .pin-cabecera {
        align-items: center;
        display: flex;
        gap: .45rem;
        justify-content: space-between;
        min-width: 0;
    }

    .pin-ticket-opcion {
        align-items: center;
        color: #475569;
        display: inline-flex;
        font-size: .72rem;
        gap: .25rem;
        margin: 0;
        white-space: nowrap;
    }

    .pin-ticket-opcion input {
        height: 1rem;
        margin: 0;
        width: 1rem;
    }

    .telefono-pin-campos input,
    .telefono-pin-campos button {
        height: 38px;
    }

    .reparacion-boton {
        align-items: center;
        border-radius: .375rem;
        display: inline-flex;
        justify-content: center;
        min-height: 38px;
        padding: .5rem 1rem;
    }

    #panelNuevaReparacion .modal-footer .reparacion-boton {
        width: 180px;
    }

    #modalReparacionGuardada .modal-footer .reparacion-boton {
        width: 100%;
    }

    #estado-listado:empty {
        display: none;
    }
    #panelNuevaReparacion textarea {
        min-height: 54px;
        resize: vertical;
    }

    .campo-obligatorio {
        color: #dc2626;
    }

    .confirmacion-exitosa-icono {
        align-items: center;
        background: #dcfce7;
        border-radius: 50%;
        color: #15803d;
        display: inline-flex;
        font-size: 1.65rem;
        height: 3.25rem;
        justify-content: center;
        width: 3.25rem;
    }

    .reparacion-acciones,
    .historial-acciones {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: .35rem;
        min-width: max-content;
    }

    .reparacion-acciones > button,
    .reparacion-acciones > a,
    .historial-acciones > button,
    .historial-acciones > a {
        align-items: center;
        display: inline-flex;
        justify-content: center;
        margin: 0;
        min-height: 31px;
        white-space: nowrap;
    }

    #modalHistorialCliente th:last-child,
    #modalHistorialCliente td:last-child {
        min-width: 205px;
    }

    @media (max-width: 767.98px) {
        .reparacion-sugerencia {
            align-items: flex-start;
            flex-direction: column;
            gap: 0;
        }

        .reparacion-sugerencia-telefono {
            margin-left: 0;
        }

        .reparacion-acciones,
        .historial-acciones {
            min-width: 0;
        }
    }

    #modalVistaTicket .modal-body{background:#e5e7eb;max-height:76vh;overflow:auto;padding:1rem}
    .ticket-marco{background:#fff;box-shadow:0 10px 32px rgba(15,23,42,.22);height:68vh;margin:0 auto;max-width:100%;transition:width .2s ease}
    .ticket-marco.formato-57{width:240px}.ticket-marco.formato-58{width:245px}.ticket-marco.formato-76{width:319px}.ticket-marco.formato-80{width:335px}.ticket-marco.formato-112{width:470px}.ticket-marco.formato-a6{width:397px}.ticket-marco.formato-a5{width:559px}.ticket-marco.formato-a4{width:794px}.ticket-marco.formato-carta,.ticket-marco.formato-oficio{width:816px}
    .ticket-marco iframe{background:#fff;border:0;display:block;height:100%;width:100%}
    @media(max-width:575.98px){#modalVistaTicket .modal-body{padding:.5rem}.ticket-marco{height:72vh}}
</style>
<div class="compact-screen reparaciones-screen">
    <div class="module-header">
        <div>
            <h1>Reparaciones</h1>
            <p class="text-muted mb-0">Gestion de trabajos, estados, tickets y equipos.</p>
        </div>
        <div class="module-toolbar">
            <button type="button" data-nueva-reparacion>Nueva Reparacion</button>
            <button type="button" id="boton-buscar-reparaciones">Buscar</button>
            <a class="btn btn-light-action btn-sm" href="{{ url('/reparaciones/resumen') }}">Resumen</a>
            <a class="btn btn-light-action btn-sm" href="{{ url('/reparaciones/configuracion') }}">Configuracion</a>
        </div>
    </div>

    <section class="resumen" id="resumen">
        <div class="dato">Total <strong data-k="total">0</strong></div>
        <div class="dato">En reparacion <strong data-k="en_reparacion">0</strong></div>
        <div class="dato">Entregadas <strong data-k="entregadas">0</strong></div>
        <div class="dato">Sin solucion <strong data-k="sin_solucion">0</strong></div>
        <div class="dato">Presupuesto total <strong data-k="total_presupuestado">0</strong></div>
    </section>

    <section class="filter-strip">
        <label>Buscar
            <input id="q" name="q" type="search" value="{{ request()->query('q', '') }}" data-orden-filtro placeholder="Codigo, cliente, telefono o problema">
        </label>
        <label>Estado
            <select id="estado" name="estado" data-orden-filtro><option value="">Todos</option></select>
        </label>
        <label>Activo
            <select id="activo" name="activo" data-orden-filtro>
                <option value="1" @selected((string) request()->query('activo', '1') === '1')>Activos</option>
                <option value="" @selected((string) request()->query('activo', '1') === '')>Todos</option>
                <option value="0" @selected((string) request()->query('activo', '1') === '0')>Inactivos</option>
            </select>
        </label>
        <label>Desde
            <input id="fecha_desde" name="fecha_desde" type="date" value="{{ request()->query('fecha_desde', '') }}" data-orden-filtro>
        </label>
        <label>Hasta
            <input id="fecha_hasta" name="fecha_hasta" type="date" value="{{ request()->query('fecha_hasta', '') }}" data-orden-filtro>
        </label>
        <button type="button" id="limpiar">Limpiar</button>
    </section>

    <div id="estado-listado" class="alert py-2 mb-2" role="status"></div>
    <div class="fill-panel">
    <table>
        <thead>
        <tr>
            <x-tabla-encabezado-ordenable campo="cliente" etiqueta="Cliente" :sort="$sort" :direction="$direction" />
            <x-tabla-encabezado-ordenable campo="equipo" etiqueta="Equipo" :sort="$sort" :direction="$direction" />
            <x-tabla-encabezado-ordenable campo="estado" etiqueta="Estado" :sort="$sort" :direction="$direction" />
            <x-tabla-encabezado-ordenable campo="ingreso" etiqueta="Ingreso" :sort="$sort" :direction="$direction" />
            <x-tabla-encabezado-ordenable campo="precio" etiqueta="Precio" :sort="$sort" :direction="$direction" />
            <th>Acciones</th>
        </tr>
        </thead>
        <tbody id="reparaciones"></tbody>
    </table>
    </div>
    <nav class="reparaciones-paginacion" aria-label="Paginación de reparaciones">
        <button class="btn btn-sm btn-outline-secondary" type="button" id="anterior" disabled>‹ Anterior</button>
        <span id="pagina" class="small text-muted" aria-live="polite">Página 1 de 1</span>
        <button class="btn btn-sm btn-outline-secondary" type="button" id="siguiente" disabled>Siguiente ›</button>
    </nav>
</div>

<div class="modal fade" tabindex="-1" id="panelNuevaReparacion" aria-labelledby="panelNuevaReparacionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="panelNuevaReparacionLabel">Nueva Reparacion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="form-reparacion" autocomplete="off" novalidate>
                <div class="modal-body">
                    <input id="reparacion-id" type="hidden">
                    <input id="reparacion-contacto-id" name="contacto_id" type="hidden">
                    <input id="reparacion-equipo-id" name="equipo_id" type="hidden">
                    <div class="row g-3 align-items-start">
                        <div class="col-xl-7 d-flex flex-column gap-3">
                            <section class="reparacion-seccion">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <h6 class="mb-0"><i class="bi bi-person-vcard"></i> Cliente</h6>
                                    <button type="button" class="btn-light-action btn-sm" id="ver-historial-cliente" disabled>Ver historial</button>
                                </div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-lg-6">
                                        <div class="reparacion-buscador-cliente">
                                            <label class="w-100">Nombre y apellido <span class="campo-obligatorio">*</span>
                                                <input id="reparacion-cliente-nombre-completo" name="cliente_nombre_completo" type="search" autocomplete="off" placeholder="Escriba nombre, apellido o telefono" required>
                                                <span class="invalid-feedback">Nombre y apellido es obligatorio.</span>
                                            </label>
                                            <div id="reparacion-clientes-resultados" class="reparacion-sugerencias"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="telefono-pin-cabecera">
                                            <label for="reparacion-cliente-telefono">Tel&eacute;fono <span class="campo-obligatorio">*</span></label>
                                            <div class="pin-cabecera">
                                                <label for="reparacion-pin-telefono">PIN</label>
                                                <label class="pin-ticket-opcion" id="incluir-pin-ticket-contenedor" hidden>
                                                    <input id="incluir-pin-ticket" type="checkbox"> Incluir en ticket
                                                </label>
                                            </div>
                                        </div>
                                        <div class="telefono-pin-campos">
                                            <div><input id="reparacion-cliente-telefono" name="cliente_telefono" type="tel" autocomplete="section-reparacion tel" required><span class="invalid-feedback">Tel&eacute;fono es obligatorio.</span></div>
                                            <div class="input-group">
                                                <input id="reparacion-pin-telefono" name="pin_telefono" type="text" class="pin-oculto" maxlength="120" autocomplete="off" autocapitalize="off" spellcheck="false" data-preservar-texto>
                                                <button type="button" class="btn btn-outline-secondary" id="alternar-pin-telefono" aria-label="Mostrar PIN" title="Mostrar PIN"><i class="bi bi-eye"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>
                            <section class="reparacion-seccion">
                                <h6><i class="bi bi-tools"></i> Reparaci&oacute;n</h6>
                                <div class="row g-2">
                                    <div class="col-md-6"><label class="w-100">Problema informado <textarea id="reparacion-problema" name="problema" rows="2"></textarea></label></div>
                                    <div class="col-md-6"><label class="w-100">Diagn&oacute;stico <textarea id="reparacion-diagnostico" name="diagnostico" rows="2"></textarea></label></div>
                                    <div class="col-12"><label class="w-100">Estado <select id="reparacion-estado" name="estado_id" required><option value="">Cargando estados...</option></select></label></div>
                                    <div class="col-12"><label class="w-100">Observaciones <textarea id="reparacion-observaciones" name="observaciones" rows="2"></textarea></label></div>
                                </div>
                            </section>
                        </div>
                        <div class="col-xl-5 d-flex flex-column gap-3">
                            <section class="reparacion-seccion">
                                <h6><i class="bi bi-laptop"></i> Equipo</h6>
                                <div class="row g-2">
                                    <div class="col-md-6"><div class="reparacion-buscador-equipo"><label class="w-100">Marca <span class="campo-obligatorio">*</span><input id="reparacion-equipo-marca" name="equipo_marca" type="search" autocomplete="off" required><span class="invalid-feedback">Marca es obligatoria.</span></label><div id="reparacion-equipos-resultados" class="reparacion-sugerencias"></div></div></div>
                                    <div class="col-md-6"><div class="reparacion-buscador-equipo"><label class="w-100">Modelo <span class="campo-obligatorio">*</span><input id="reparacion-equipo-modelo" name="equipo_modelo" type="search" autocomplete="off" required><span class="invalid-feedback">Modelo es obligatorio.</span></label><div id="reparacion-modelos-resultados" class="reparacion-sugerencias"></div></div></div>
                                    <div class="col-12"><label class="w-100">Accesorios entregados <textarea id="reparacion-equipo-accesorios" name="equipo_accesorios" rows="2"></textarea></label></div>
                                </div>
                            </section>
                            <section class="reparacion-seccion">
                                <h6><i class="bi bi-cash-coin"></i> Comercial</h6>
                                <div class="row g-2">
                                    <div class="col-md-6"><label class="w-100">Precio <span class="campo-obligatorio">*</span><input id="reparacion-precio" name="precio" type="number" min="0" step="0.01" value="0" required><span class="invalid-feedback">Precio es obligatorio.</span></label></div>
                                    <div class="col-md-6"><label class="w-100">Se&ntilde;a <input id="reparacion-entrega-parcial" name="entrega_parcial" type="number" min="0" step="0.01" value="0"></label></div>
                                    <div class="col-12"><label class="w-100">Fecha de ingreso <span class="campo-obligatorio">*</span><input id="reparacion-fecha-ingreso" name="fecha_ingreso" type="datetime-local" required><span class="invalid-feedback">Fecha de ingreso es obligatoria.</span></label></div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <span id="estado-reparacion-form" class="me-auto"></span>
                    <button type="button" class="btn btn-outline-secondary reparacion-boton" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary reparacion-boton" id="guardar-reparacion-form" disabled>Guardar reparacion</button>
                    <button class="btn btn-primary reparacion-boton" id="ticket-reparacion-form" type="button" hidden>Ver ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalReparacionGuardada" aria-labelledby="modalReparacionGuardadaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <span class="confirmacion-exitosa-icono mb-3" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                <h5 class="mb-2" id="modalReparacionGuardadaLabel">Reparaci&oacute;n guardada correctamente.</h5>
                <p class="text-muted mb-0">&iquest;Qu&eacute; desea hacer ahora?</p>
            </div>
            <div class="modal-footer justify-content-center flex-wrap">
                <button class="btn btn-primary reparacion-boton" id="imprimir-ticket-guardado" type="button">Ver ticket</button>
                <button type="button" class="btn btn-success reparacion-boton" id="nueva-reparacion-guardada">Nueva reparaci&oacute;n</button>
                <button type="button" class="btn btn-outline-secondary reparacion-boton" data-bs-dismiss="modal">Volver al listado</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalEliminarSugerencia" aria-labelledby="modalEliminarSugerenciaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEliminarSugerenciaLabel">Ocultar sugerencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">&iquest;Desea eliminar esta sugerencia del autocompletado?</p>
                <small class="text-muted">Las reparaciones, tickets y equipos asociados se conservar&aacute;n.</small>
                <div id="estado-eliminar-sugerencia" class="text-danger mt-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn-danger" id="confirmar-eliminar-sugerencia">Eliminar sugerencia</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalHistorialCliente" aria-labelledby="modalHistorialClienteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalHistorialClienteLabel">Historial del cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Ingreso</th><th>Equipo</th><th>Problema</th><th>Estado</th><th class="text-end">Precio</th><th>Entrega</th><th>Acciones</th></tr></thead>
                        <tbody id="historial-cliente-detalle"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalEntregarReparacion" aria-labelledby="modalEntregarReparacionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <form id="form-entregar-reparacion" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEntregarReparacionLabel">Entregar reparaci&oacute;n</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input id="entrega-reparacion-id" type="hidden">
                    <div class="row g-2">
                        <div class="col-md-6"><label class="w-100">Fecha de entrega <span class="campo-obligatorio">*</span><input id="entrega-fecha" name="fecha_entrega" type="date" required><span class="invalid-feedback">Fecha de entrega es obligatoria.</span></label></div>
                        <div class="col-md-6"><label class="w-100">Hora de entrega <span class="campo-obligatorio">*</span><input id="entrega-hora" name="hora_entrega" type="time" required><span class="invalid-feedback">Hora de entrega es obligatoria.</span></label></div>
                        <div class="col-md-6"><label class="w-100">Precio final <span class="campo-obligatorio">*</span><input id="entrega-precio" name="precio" type="number" min="0" step="0.01" required><span class="invalid-feedback">Precio final es obligatorio.</span></label></div>
                        <div class="col-md-6"><label class="w-100">Garant&iacute;a <span class="campo-obligatorio">*</span><input id="entrega-garantia" name="garantia" type="text" required><span class="invalid-feedback">Garant&iacute;a es obligatoria.</span></label></div>
                        <div class="col-12"><label class="w-100">Observaciones finales <textarea name="observaciones_finales" rows="2"></textarea></label></div>
                    </div>
                    <span id="estado-entrega"></span>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit">Confirmar entrega</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" tabindex="-1" id="modalDetalleReparacion" aria-labelledby="modalDetalleReparacionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetalleReparacionLabel">Detalle de reparacion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="detalle-reparacion"></div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalAdjuntos" aria-labelledby="modalAdjuntosLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAdjuntosLabel">Adjuntos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="form-adjunto">
                    <input id="adjunto-reparacion-id" type="hidden">
                    <label>Archivo <input id="adjunto-archivo" name="archivo" type="file" accept="image/*,.pdf"></label>
                    <button type="submit">Agregar adjunto</button>
                    <span id="estado-adjunto"></span>
                </form>
                <ul id="lista-adjuntos"></ul>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalVistaTicket" aria-labelledby="modalVistaTicketLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <div><h5 class="modal-title" id="modalVistaTicketLabel">Vista previa del ticket</h5><span class="badge text-bg-light border mt-1" id="formato-vista-ticket">80 mm</span></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body"><div class="ticket-marco formato-80" id="ticket-marco"><iframe id="ticket-iframe" title="Vista previa del ticket"></iframe></div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="imprimir-ticket-modal"><i class="bi bi-printer me-1"></i>Imprimir</button>
            </div>
        </div>
    </div>
</div>@endsection

@push('scripts')
<script>
(() => {
const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const cuerpo = document.getElementById('reparaciones');
const estado = document.getElementById('estado');
const estadoForm = document.getElementById('reparacion-estado');
const filtros = ['q', 'estado', 'activo', 'fecha_desde', 'fecha_hasta'];
let timer = null;
let pagina = 1;
let ultimaPagina = 1;
let estadosCache = [];
let reparacionesCache = [];

function debounce() {
    clearTimeout(timer);
    timer = setTimeout(() => {
        pagina = 1;
        cargar();
    }, 300);
}

function parametros() {
    const params = new URLSearchParams();
    params.set('page', String(pagina));
    params.set('sort', @json($sort));
    params.set('direction', @json($direction));
    filtros.forEach(id => {
        const valor = document.getElementById(id).value.trim();
        if (valor !== '') {
            params.set(id, valor);
        }
    });
    return params.toString();
}

async function leerRespuestaJson(respuesta) {
    const tipoContenido = respuesta.headers.get('content-type') || '';
    let datos = {};

    if (tipoContenido.includes('application/json')) {
        datos = await respuesta.json();
    } else {
        await respuesta.text();
        datos = {
            ok: false,
            mensaje: `El servidor respondio HTTP ${respuesta.status} sin un cuerpo JSON valido.`,
        };
    }

    return datos;
}

function mensajeErrorRespuesta(respuesta, datos) {
    let mensaje = datos.mensaje || datos.message || `La solicitud fallo con HTTP ${respuesta.status}.`;

    if (respuesta.status >= 500) {
        mensaje = `Error interno del servidor (HTTP ${respuesta.status}). Revise el registro de Laravel.`;
    }

    return mensaje;
}

async function cargarEstados() {
    const botonGuardar = document.getElementById('guardar-reparacion-form');
    estadoForm.innerHTML = '<option value="">Cargando estados...</option>';
    botonGuardar.disabled = true;

    try {
        const respuesta = await fetch('{{ url('/reparaciones/estados') }}', {
            headers: {
                'Accept': 'application/json',
            },
        });
        const items = await leerRespuestaJson(respuesta);

        if (!respuesta.ok) {
            throw new Error(mensajeErrorRespuesta(respuesta, items));
        }

        if (!Array.isArray(items) || items.length === 0) {
            throw new Error('No se encontraron estados disponibles para Reparaciones.');
        }

        estadosCache = items;
        estadoForm.innerHTML = '';
        items.forEach(item => {
            const option = document.createElement('option');
            option.value = item.nombre;
            option.textContent = nombreEstado(item.nombre);
            estado.appendChild(option);
            const optionForm = document.createElement('option');
            optionForm.value = item.id;
            optionForm.textContent = nombreEstado(item.nombre);
            optionForm.disabled = item.nombre === 'ENTREGADO';
            estadoForm.appendChild(optionForm);
        });
        const opcionTerminadas = document.createElement('option');
        opcionTerminadas.value = 'TERMINADAS';
        opcionTerminadas.textContent = 'Terminadas';
        estado.appendChild(opcionTerminadas);
        seleccionarEstadoInicial();
    } catch (error) {
        const mensaje = error instanceof Error ? error.message : 'No se pudieron cargar los estados.';
        estadoForm.innerHTML = '<option value="">Estados no disponibles</option>';
        document.getElementById('estado-reparacion-form').textContent = mensaje;
    } finally {
        botonGuardar.disabled = estadoForm.value === '';
    }
}

function nombreEstado(nombre) {
    const nombres = {
        EN_REPARACION: 'En reparación',
        ENTREGADO: 'Entregado',
        SIN_SOLUCION: 'Sin solución',
    };
    const visible = nombres[nombre] || nombre;

    return visible;
}

function seleccionarEstadoInicial() {
    const estadoInicial = estadosCache.find(item => item.nombre === 'EN_REPARACION');

    if (document.getElementById('reparacion-id').value === '' && estadoInicial) {
        estadoForm.value = String(estadoInicial.id);
    }

}
function aplicarFiltroInicial() {
    const estadoUrl = @json((string) request()->query('estado', ''));
    let estadoInicial = estadoUrl;

    if (estadoUrl === 'PENDIENTE') {
        estadoInicial = 'EN_REPARACION';
    } else if (estadoUrl === 'ENTREGADO') {
        estadoInicial = 'TERMINADAS';
    }

    estado.value = estadoInicial;
}

function cargarResumen() {
    fetch(`{{ url('/reparaciones/resumen') }}?${parametros()}`)
        .then(response => response.json())
        .then(data => {
            document.querySelectorAll('[data-k]').forEach(item => {
                const key = item.dataset.k;
                item.textContent = data[key] ?? 0;
            });
        });
}

function cargar() {
    const solicitud = fetch(`{{ url('/reparaciones/buscar') }}?${parametros()}`)
        .then(response => response.json())
        .then(data => {
            reparacionesCache = data.data ?? [];
            ultimaPagina = data.pagination?.last_page ?? 1;
            pagina = data.pagination?.current_page ?? 1;
            document.getElementById('pagina').textContent = `Página ${pagina} de ${ultimaPagina}`;
            document.getElementById('anterior').disabled = pagina <= 1;
            document.getElementById('siguiente').disabled = pagina >= ultimaPagina;
            cuerpo.innerHTML = '';
            reparacionesCache.forEach(reparacion => cuerpo.appendChild(fila(reparacion)));
        });
    cargarResumen();

    return solicitud;
}

function fila(reparacion) {
    const row = document.createElement('tr');
    const estadoNombre = reparacion.estado ?? '';
    const accionEntregar = estadoNombre === 'EN_REPARACION'
        ? `<button type="button" class="btn btn-success btn-sm" data-entregar-reparacion="${reparacion.id}">Entregar</button>`
        : '';
    row.innerHTML = `
        <td>${reparacion.cliente ?? ''}<br><small>${reparacion.telefono ?? ''}</small></td>
        <td>${reparacion.equipo ?? ''}</td>
        <td><span class="badge ${estadoNombre}">${nombreEstado(estadoNombre)}</span></td>
        <td>${formatearFechaVisible(reparacion.fecha_ingreso)}</td>
        <td>${reparacion.precio ?? '0.00'}</td>
        <td><div class="reparacion-acciones">
            <button type="button" class="btn btn-outline-primary btn-sm" data-editar-reparacion="${reparacion.id}">Editar</button>
            ${accionEntregar}
            <button class="btn btn-outline-secondary btn-sm" type="button" data-ticket-reparacion="${reparacion.id}">Ticket</button>
            <button type="button" class="btn btn-outline-danger btn-sm" data-desactivar-reparacion="${reparacion.id}">Eliminar</button>
        </div></td>
    `;
    return row;
}
function limpiar() {
    filtros.forEach(id => document.getElementById(id).value = '');
    document.getElementById('activo').value = '1';
    pagina = 1;
    cargar();
}

filtros.forEach(id => document.getElementById(id).addEventListener('input', debounce));
estado.addEventListener('change', debounce);
document.getElementById('limpiar').addEventListener('click', limpiar);
document.getElementById('boton-buscar-reparaciones').addEventListener('click', () => {
    pagina = 1;
    cargar();
});
document.getElementById('anterior').addEventListener('click', () => {
    pagina = Math.max(1, pagina - 1);
    cargar();
});
document.getElementById('siguiente').addEventListener('click', () => {
    pagina = Math.min(ultimaPagina, pagina + 1);
    cargar();
});

const elementoModalReparacion = document.getElementById('panelNuevaReparacion');
const elementoModalReparacionGuardada = document.getElementById('modalReparacionGuardada');
const elementoModalHistorial = document.getElementById('modalHistorialCliente');
const modalReparacion = bootstrap.Modal.getOrCreateInstance(elementoModalReparacion);
const modalReparacionGuardada = bootstrap.Modal.getOrCreateInstance(elementoModalReparacionGuardada);
const modalHistorialCliente = bootstrap.Modal.getOrCreateInstance(elementoModalHistorial);
const modalEntregarReparacion = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEntregarReparacion'));
const modalDetalleReparacion = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetalleReparacion'));
const modalAdjuntos = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAdjuntos'));
const modalEliminarSugerencia = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEliminarSugerencia'));
const modalVistaTicket = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalVistaTicket'));
const ticketIframe = document.getElementById('ticket-iframe');
const formatoTicketConfigurado = @json($formatoTicket ?? '80');
let temporizadorCliente = null;
let temporizadorEquipo = null;
let historialCliente = [];
let contactoSugerenciaPendiente = null;

function ocultarHistorialCliente() {
    historialCliente = [];
    document.getElementById('ver-historial-cliente').disabled = true;
    document.getElementById('historial-cliente-detalle').innerHTML = '';
}

function limpiarFormularioReparacion() {
    document.getElementById('form-reparacion').reset();
    document.getElementById('reparacion-id').value = '';
    document.getElementById('reparacion-contacto-id').value = '';
    document.getElementById('reparacion-equipo-id').value = '';
    document.getElementById('reparacion-clientes-resultados').innerHTML = '';
    document.getElementById('reparacion-equipos-resultados').innerHTML = '';
    document.getElementById('reparacion-modelos-resultados').innerHTML = '';
    document.getElementById('reparacion-cliente-nombre-completo').value = '';
    document.getElementById('reparacion-fecha-ingreso').value = fechaHoraLocal();
    document.getElementById('estado-reparacion-form').textContent = '';
    document.getElementById('ticket-reparacion-form').href = '#';
    document.querySelectorAll('#form-reparacion .is-invalid').forEach(campo => campo.classList.remove('is-invalid'));
    configurarModoFormulario(false);
    configurarPinVisible(false);
    configurarOpcionPinTicket();
    seleccionarEstadoInicial();
    ocultarHistorialCliente();
}

function fechaHoraLocal() {
    const ahora = new Date();
    const local = new Date(ahora.getTime() - ahora.getTimezoneOffset() * 60000).toISOString().slice(0, 16);

    return local;
}

function configurarModoFormulario(existente) {
    document.getElementById('panelNuevaReparacionLabel').textContent = existente ? 'Editar reparacion' : 'Nueva reparacion';
    document.getElementById('guardar-reparacion-form').textContent = existente ? 'Guardar cambios' : 'Guardar reparacion';
    document.getElementById('ticket-reparacion-form').hidden = !existente;
}

function configurarPinVisible(visible) {
    const campo = document.getElementById('reparacion-pin-telefono');
    const boton = document.getElementById('alternar-pin-telefono');
    campo.classList.toggle('pin-oculto', !visible);
    boton.setAttribute('aria-pressed', String(visible));
    boton.setAttribute('aria-label', visible ? 'Ocultar PIN' : 'Mostrar PIN');
    boton.setAttribute('title', visible ? 'Ocultar PIN' : 'Mostrar PIN');
    boton.innerHTML = visible ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
}


function urlTicket(id, evaluarPin = false) {
    const incluirPin = evaluarPin
        && document.getElementById('incluir-pin-ticket').checked
        && document.getElementById('reparacion-pin-telefono').value.trim() !== '';
    const sufijo = incluirPin ? '?incluir_pin=1' : '';

    return id ? '{{ url('/reparaciones') }}/' + id + '/ticket' + sufijo : 'about:blank';
}

function aplicarFormatoVistaTicket() {
    const formatos = {
        '57': 'Ticket 57 mm',
        '58': '58 mm',
        '76': 'Ticket 76 mm',
        '80': '80 mm',
        '112': 'Ticket 112 mm (etiquetas/POS)',
        'a6': 'A6',
        'a5': 'A5',
        'a4': 'A4',
        'carta': 'Carta',
        'oficio': 'Oficio',
    };
    const formato = Object.hasOwn(formatos, formatoTicketConfigurado) ? formatoTicketConfigurado : '80';
    document.getElementById('ticket-marco').className = 'ticket-marco formato-' + formato;
    document.getElementById('formato-vista-ticket').textContent = formatos[formato];
}

function abrirVistaTicket(id, evaluarPin = false) {
    if (String(id ?? '') !== '') {
        aplicarFormatoVistaTicket();
        ticketIframe.src = urlTicket(id, evaluarPin);
        modalVistaTicket.show();
    }
}

function actualizarEnlacesTicket() {
    const id = document.getElementById('reparacion-id').value;
    document.getElementById('ticket-reparacion-form').dataset.reparacionId = id;
    document.getElementById('imprimir-ticket-guardado').dataset.reparacionId = id;
}
function configurarOpcionPinTicket() {
    const disponible = document.getElementById('reparacion-pin-telefono').value.trim() !== '';
    const contenedor = document.getElementById('incluir-pin-ticket-contenedor');
    const casilla = document.getElementById('incluir-pin-ticket');
    contenedor.hidden = !disponible;

    if (!disponible) {
        casilla.checked = false;
    }

    actualizarEnlacesTicket();
}
function formatearFechaInput(valor) {
    const fecha = valor ? String(valor).replace(' ', 'T').slice(0, 16) : '';

    return fecha;
}

function formatearFechaVisible(valor) {
    const texto = String(valor ?? '').trim();
    let fecha = '-';

    if (/^\d{2}\/\d{2}\/\d{4}$/.test(texto)) {
        fecha = texto;
    } else if (texto !== '') {
        const interpretada = new Date(texto);

        if (!Number.isNaN(interpretada.getTime())) {
            fecha = interpretada.toLocaleDateString('es-AR');
        }
    }

    return fecha;
}

function nombreCompleto(contacto) {
    const nombre = `${contacto?.nombre || ''} ${contacto?.apellido || ''}`.trim();

    return nombre;
}

async function cargarFormularioReparacion(reparacion) {
    const contacto = reparacion.contacto || {};
    const equipo = reparacion.equipo || {};
    document.getElementById('reparacion-id').value = reparacion.id ?? '';
    document.getElementById('reparacion-contacto-id').value = reparacion.contacto_id ?? '';
    document.getElementById('reparacion-equipo-id').value = reparacion.equipo_id ?? '';
    document.getElementById('reparacion-cliente-nombre-completo').value = nombreCompleto(contacto);
    document.getElementById('reparacion-cliente-telefono').value = contacto.telefono ?? '';
    document.getElementById('reparacion-pin-telefono').value = reparacion.pin_telefono ?? '';

    configurarOpcionPinTicket();
    document.getElementById('reparacion-equipo-marca').value = equipo.marca ?? '';
    document.getElementById('reparacion-equipo-modelo').value = equipo.modelo ?? '';
    document.getElementById('reparacion-equipo-accesorios').value = equipo.observaciones ?? '';
    document.getElementById('reparacion-problema').value = reparacion.problema ?? '';
    document.getElementById('reparacion-diagnostico').value = reparacion.diagnostico ?? '';
    document.getElementById('reparacion-estado').value = reparacion.estado_id ?? '';
    if (document.getElementById('reparacion-estado').value === '') {
        seleccionarEstadoInicial();
    }

    document.getElementById('reparacion-precio').value = reparacion.precio ?? 0;
    document.getElementById('reparacion-fecha-ingreso').value = formatearFechaInput(reparacion.fecha_ingreso);
    document.getElementById('reparacion-entrega-parcial').value = reparacion.entrega_parcial ?? 0;
    document.getElementById('reparacion-observaciones').value = reparacion.observaciones ?? '';
    document.getElementById('ticket-reparacion-form').dataset.reparacionId = String(reparacion.id);
    configurarModoFormulario(true);
    configurarPinVisible(false);
    await cargarHistorialCliente(reparacion.contacto_id ?? 0);
}

async function obtenerHistorialCliente(contactoId) {
    const reparaciones = [];
    let paginaHistorial = 1;
    let ultimaPaginaHistorial = 1;

    do {
        const respuesta = await fetch(`{{ url('/reparaciones/buscar') }}?contacto_id=${contactoId}&page=${paginaHistorial}`);
        const datos = await respuesta.json();
        (datos.data || []).forEach(reparacion => reparaciones.push(reparacion));
        ultimaPaginaHistorial = Math.max(1, Number(datos.pagination?.last_page ?? 1));
        paginaHistorial += 1;
    } while (paginaHistorial <= ultimaPaginaHistorial);

    return reparaciones;
}

async function cargarHistorialCliente(contactoId) {
    let reparaciones = [];

    if (Number(contactoId) > 0) {
        reparaciones = await obtenerHistorialCliente(contactoId);
    }

    historialCliente = reparaciones;
    document.getElementById('ver-historial-cliente').disabled = reparaciones.length === 0;
}

async function seleccionarCliente(contacto) {
    document.getElementById('reparacion-contacto-id').value = contacto.id || '';
    document.getElementById('reparacion-cliente-nombre-completo').value = nombreCompleto(contacto);
    document.getElementById('reparacion-cliente-telefono').value = contacto.telefono || '';

    document.getElementById('reparacion-clientes-resultados').innerHTML = '';
    await cargarHistorialCliente(contacto.id || 0);
}

function renderizarClientes(clientes) {
    const contenedor = document.getElementById('reparacion-clientes-resultados');
    contenedor.innerHTML = '';
    clientes.forEach(contacto => {
        const filaSugerencia = document.createElement('div');
        const boton = document.createElement('button');
        const nombre = document.createElement('span');
        const telefono = document.createElement('small');
        const eliminar = document.createElement('button');
        filaSugerencia.className = 'reparacion-sugerencia-fila';
        boton.type = 'button';
        boton.className = 'reparacion-sugerencia';
        nombre.className = 'reparacion-sugerencia-nombre';
        nombre.textContent = nombreCompleto(contacto);
        telefono.className = 'reparacion-sugerencia-telefono';
        telefono.textContent = contacto.telefono || '-';
        boton.append(nombre, telefono);
        boton.addEventListener('click', async () => seleccionarCliente(contacto));
        eliminar.type = 'button';
        eliminar.className = 'btn btn-outline-danger btn-sm reparacion-sugerencia-eliminar';
        eliminar.setAttribute('aria-label', 'Eliminar sugerencia');
        eliminar.setAttribute('title', 'Eliminar sugerencia');
        eliminar.setAttribute('data-bs-toggle', 'tooltip');
        eliminar.innerHTML = '<i class="bi bi-trash"></i>';
        eliminar.addEventListener('click', event => {
            event.stopPropagation();
            contactoSugerenciaPendiente = contacto;
            document.getElementById('estado-eliminar-sugerencia').textContent = '';
            modalEliminarSugerencia.show();
        });
        filaSugerencia.append(boton, eliminar);
        contenedor.appendChild(filaSugerencia);
        bootstrap.Tooltip.getOrCreateInstance(eliminar);
    });
}
async function buscarClientes(texto) {
    let clientes = [];

    if (texto.length >= 2) {
        const respuesta = await fetch(`{{ url('/reparaciones/contactos') }}?q=${encodeURIComponent(texto)}`);
        clientes = await respuesta.json();
    }

    renderizarClientes(clientes);
}

function seleccionarEquipo(equipo) {
    document.getElementById('reparacion-equipo-id').value = equipo.id || '';
    document.getElementById('reparacion-equipo-marca').value = equipo.marca || '';
    document.getElementById('reparacion-equipo-modelo').value = equipo.modelo || '';
    document.getElementById('reparacion-equipo-accesorios').value = equipo.observaciones || '';
    document.getElementById('reparacion-equipos-resultados').innerHTML = '';
    document.getElementById('reparacion-modelos-resultados').innerHTML = '';
}

function renderizarEquipos(equipos, contenedorId) {
    const contenedor = document.getElementById(contenedorId);
    contenedor.innerHTML = '';
    equipos.forEach(equipo => {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'reparacion-sugerencia';
        boton.textContent = `${equipo.marca || 'Sin marca'} ${equipo.modelo || ''}`.trim();
        boton.addEventListener('click', () => seleccionarEquipo(equipo));
        contenedor.appendChild(boton);
    });
}

async function buscarEquipos(texto, contenedorId) {
    let equipos = [];

    if (texto.length >= 2) {
        const respuesta = await fetch(`{{ url('/reparaciones/equipos') }}?todos=1&q=${encodeURIComponent(texto)}`);
        const payload = await leerRespuestaJson(respuesta);

        if (respuesta.ok) {
            equipos = payload.data || [];
        }
    }

    renderizarEquipos(equipos, contenedorId);
}

function crearCeldaHistorial(texto, clase = '') {
    const celda = document.createElement('td');
    celda.textContent = texto || '-';
    celda.className = clase;

    return celda;
}

function renderizarHistorialDetalle() {
    const cuerpoHistorial = document.getElementById('historial-cliente-detalle');
    cuerpoHistorial.innerHTML = '';
    historialCliente.forEach(reparacion => {
        const filaHistorial = document.createElement('tr');
        filaHistorial.appendChild(crearCeldaHistorial(formatearFechaVisible(reparacion.fecha_ingreso)));
        filaHistorial.appendChild(crearCeldaHistorial(`${reparacion.equipo_marca || ''} ${reparacion.equipo_modelo || ''}`.trim()));
        filaHistorial.appendChild(crearCeldaHistorial(reparacion.problema));
        filaHistorial.appendChild(crearCeldaHistorial(nombreEstado(reparacion.estado)));
        filaHistorial.appendChild(crearCeldaHistorial(String(reparacion.precio ?? '0.00'), 'text-end'));
        filaHistorial.appendChild(crearCeldaHistorial(formatearFechaVisible(reparacion.fecha_entrega)));
        const acciones = document.createElement('td');
        acciones.innerHTML = `<div class="historial-acciones"><button type="button" class="btn btn-outline-secondary btn-sm" data-historial-ver="${reparacion.id}">Ver</button><button type="button" class="btn btn-outline-primary btn-sm" data-historial-editar="${reparacion.id}">Editar</button><button class="btn btn-outline-secondary btn-sm" type="button" data-ticket-reparacion="${reparacion.id}">Ticket</button></div>`;
        filaHistorial.appendChild(acciones);
        cuerpoHistorial.appendChild(filaHistorial);
    });
}
function abrirHistorialCliente() {
    renderizarHistorialDetalle();
    elementoModalReparacion.addEventListener('hidden.bs.modal', () => modalHistorialCliente.show(), { once: true });
    modalReparacion.hide();
}

function abrirNuevaReparacion() {
    limpiarFormularioReparacion();
    modalReparacion.show();
}

function abrirNuevaReparacionDesdeHash() {
    if (window.location.hash === '#nuevo') {
        abrirNuevaReparacion();
    }
}

async function ocultarSugerenciaSeleccionada() {
    const boton = document.getElementById('confirmar-eliminar-sugerencia');

    if (contactoSugerenciaPendiente !== null) {
        boton.disabled = true;
        const respuesta = await window.operacionesERP.solicitar(`{{ url('/reparaciones/contactos') }}/${contactoSugerenciaPendiente.id}/sugerencia`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
        });
        const payload = await leerRespuestaJson(respuesta);

        if (respuesta.ok) {
            modalEliminarSugerencia.hide();
            await buscarClientes(document.getElementById('reparacion-cliente-nombre-completo').value.trim());
        } else {

        }

        boton.disabled = false;
    }
}

document.getElementById('confirmar-eliminar-sugerencia').addEventListener('click', ocultarSugerenciaSeleccionada);
document.getElementById('modalEliminarSugerencia').addEventListener('hidden.bs.modal', () => {
    contactoSugerenciaPendiente = null;
    document.getElementById('estado-eliminar-sugerencia').textContent = '';
});

const camposObligatoriosReparacion = [
    'reparacion-cliente-nombre-completo',
    'reparacion-cliente-telefono',
    'reparacion-equipo-marca',
    'reparacion-equipo-modelo',

    'reparacion-precio',
    'reparacion-fecha-ingreso',
];

function validarCamposObligatorios(ids) {
    let primerInvalido = null;

    ids.forEach(id => {
        const campo = document.getElementById(id);
        const invalido = campo.value.trim() === '';
        campo.classList.toggle('is-invalid', invalido);

        if (invalido && primerInvalido === null) {
            primerInvalido = campo;
        }
    });

    if (primerInvalido !== null) {
        primerInvalido.focus();
    }

    const valido = primerInvalido === null;

    return valido;
}

camposObligatoriosReparacion.forEach(id => {
    document.getElementById(id).addEventListener('input', event => event.target.classList.remove('is-invalid'));
});

document.addEventListener('click', event => {
    const accion = event.target.closest('[data-nueva-reparacion], a[href]');
    if (!accion || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
    const url = accion.matches('a[href]') ? new URL(accion.href, window.location.href) : null;
    const enlaceNuevo = url && url.origin === window.location.origin && url.pathname === window.location.pathname && url.hash === '#nuevo';
    if (accion.hasAttribute('data-nueva-reparacion') || enlaceNuevo) {
        event.preventDefault();
        event.stopPropagation();
        if (enlaceNuevo && window.location.hash !== '#nuevo') window.history.pushState(null, '', url);
        abrirNuevaReparacion();
    }
}, true);
document.getElementById('ver-historial-cliente').addEventListener('click', abrirHistorialCliente);
document.getElementById('alternar-pin-telefono').addEventListener('click', () => {
    configurarPinVisible(document.getElementById('reparacion-pin-telefono').classList.contains('pin-oculto'));
});
elementoModalHistorial.addEventListener('hidden.bs.modal', () => modalReparacion.show());
abrirNuevaReparacionDesdeHash();
document.getElementById('reparacion-pin-telefono').addEventListener('input', configurarOpcionPinTicket);
document.getElementById('incluir-pin-ticket').addEventListener('change', actualizarEnlacesTicket);
document.getElementById('ticket-reparacion-form').addEventListener('click', () => abrirVistaTicket(document.getElementById('reparacion-id').value, true));
document.getElementById('imprimir-ticket-guardado').addEventListener('click', (event) => abrirVistaTicket(event.currentTarget.dataset.reparacionId));
document.addEventListener('click', (event) => {
    const botonTicket = event.target.closest('[data-ticket-reparacion]');

    if (botonTicket !== null) {
        abrirVistaTicket(botonTicket.dataset.ticketReparacion);
    }
});
document.getElementById('imprimir-ticket-modal').addEventListener('click', () => {
    const ventanaTicket = ticketIframe.contentWindow;

    if (ventanaTicket !== null) {
        ventanaTicket.focus();
        ventanaTicket.print();
    }
});
document.getElementById('modalVistaTicket').addEventListener('hidden.bs.modal', () => {
    ticketIframe.src = 'about:blank';
});
window.addEventListener('hashchange', abrirNuevaReparacionDesdeHash);
document.getElementById('reparacion-cliente-nombre-completo').addEventListener('input', event => {
    const texto = event.target.value.trim();
    const esTelefono = /^[0-9+()\-\s]+$/.test(texto);
    document.getElementById('reparacion-contacto-id').value = '';
    ocultarHistorialCliente();

    if (esTelefono) {
        document.getElementById('reparacion-cliente-telefono').value = texto;
    }

    clearTimeout(temporizadorCliente);
    temporizadorCliente = setTimeout(async () => buscarClientes(texto), 250);
});
document.getElementById('reparacion-equipo-marca').addEventListener('input', event => {
    const texto = event.target.value.trim();
    document.getElementById('reparacion-equipo-id').value = '';
    clearTimeout(temporizadorEquipo);
    temporizadorEquipo = setTimeout(async () => buscarEquipos(texto, 'reparacion-equipos-resultados'), 250);
});
document.getElementById('reparacion-equipo-modelo').addEventListener('input', event => {
    const texto = event.target.value.trim();
    document.getElementById('reparacion-equipo-id').value = '';
    clearTimeout(temporizadorEquipo);
    temporizadorEquipo = setTimeout(async () => buscarEquipos(texto, 'reparacion-modelos-resultados'), 250);
});
async function guardarReparacion(formulario) {
    const id = document.getElementById('reparacion-id').value;
    const esNuevaReparacion = id === '';
    const datos = new FormData(formulario);
    const url = esNuevaReparacion ? '{{ url('/reparaciones') }}' : `{{ url('/reparaciones') }}/${id}`;
    const botonGuardar = document.getElementById('guardar-reparacion-form');

    if (id !== '') {
        datos.append('_method', 'PUT');
    }

    botonGuardar.disabled = true;


    try {
        const respuesta = await window.operacionesERP.solicitar(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: datos,
        });
        const payload = await leerRespuestaJson(respuesta);

        if (!respuesta.ok) {
            throw new Error(mensajeErrorRespuesta(respuesta, payload));
        }


        document.getElementById('reparacion-id').value = payload.id;
        document.getElementById('ticket-reparacion-form').dataset.reparacionId = String(payload.id);
        document.getElementById('imprimir-ticket-guardado').dataset.reparacionId = String(payload.id);
        await cargar();

        if (esNuevaReparacion) {
            elementoModalReparacion.addEventListener('hidden.bs.modal', () => modalReparacionGuardada.show(), { once: true });
        }

        modalReparacion.hide();
    } catch (error) {
        window.mostrarAlertaGlobal(error instanceof Error ? error.message : 'No se pudo guardar la reparacion.', 'error');
    } finally {
        botonGuardar.disabled = false;
    }
}

document.getElementById('form-reparacion').addEventListener('submit', async event => {
    event.preventDefault();
    const camposValidacion = camposObligatoriosReparacion;

    if (validarCamposObligatorios(camposValidacion)) {
        await guardarReparacion(event.target);
    }
});

document.getElementById('nueva-reparacion-guardada').addEventListener('click', () => {
    elementoModalReparacionGuardada.addEventListener('hidden.bs.modal', () => {
        limpiarFormularioReparacion();
        elementoModalReparacion.addEventListener('shown.bs.modal', () => document.getElementById('reparacion-cliente-nombre-completo').focus(), { once: true });
        modalReparacion.show();
    }, { once: true });
    modalReparacionGuardada.hide();
});

async function eliminarReparacion(id) {
    const confirmado = window.confirm('Eliminar esta reparacion?');

    if (confirmado) {
        try {
            const respuesta = await window.operacionesERP.solicitar(`{{ url('/reparaciones') }}/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
            });
            const payload = await leerRespuestaJson(respuesta);

            if (!respuesta.ok) {
                throw new Error(mensajeErrorRespuesta(respuesta, payload));
            }

            await cargar();
        } catch (error) {
            window.mostrarAlertaGlobal(error instanceof Error ? error.message : 'No se pudo eliminar la reparacion.', 'error');
        }
    }
}

function abrirEntrega(id) {
    const fechaHora = fechaHoraLocal().split('T');
    const reparacion = reparacionesCache.find(item => String(item.id) === String(id)) || {};
    document.getElementById('form-entregar-reparacion').reset();
    document.getElementById('entrega-reparacion-id').value = id;
    document.querySelectorAll('#form-entregar-reparacion .is-invalid').forEach(campo => campo.classList.remove('is-invalid'));
    document.getElementById('entrega-fecha').value = fechaHora[0];
    document.getElementById('entrega-hora').value = fechaHora[1];
    document.getElementById('entrega-precio').value = reparacion.precio ?? 0;
    document.getElementById('entrega-garantia').value = reparacion.garantia ?? '';
    document.getElementById('estado-entrega').textContent = '';
    modalEntregarReparacion.show();
}
async function guardarEntrega(formulario) {
    const id = document.getElementById('entrega-reparacion-id').value;
    const respuesta = await window.operacionesERP.solicitar(`{{ url('/reparaciones') }}/${id}/entregar`, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: new FormData(formulario),
    });
    const payload = await respuesta.json();


    if (respuesta.ok) {
        modalEntregarReparacion.hide();
        cargar();
    }
}

['entrega-fecha', 'entrega-hora', 'entrega-precio', 'entrega-garantia'].forEach(id => {
    document.getElementById(id).addEventListener('input', event => event.target.classList.remove('is-invalid'));
});

document.getElementById('form-entregar-reparacion').addEventListener('submit', async event => {
    event.preventDefault();

    if (validarCamposObligatorios(['entrega-fecha', 'entrega-hora', 'entrega-precio', 'entrega-garantia'])) {
        await guardarEntrega(event.target);
    }
});


cuerpo.addEventListener('click', async event => {

    const editar = event.target.closest('[data-editar-reparacion]');
    const entregar = event.target.closest('[data-entregar-reparacion]');
    const desactivar = event.target.closest('[data-desactivar-reparacion]');

    if (editar) {
        const respuesta = await fetch(`{{ url('/reparaciones') }}/${editar.dataset.editarReparacion}`);
        const payload = await respuesta.json();
        await cargarFormularioReparacion(payload.reparacion || {});
        modalReparacion.show();
    }

    if (entregar) {
        abrirEntrega(entregar.dataset.entregarReparacion);
    }


    if (desactivar) {
        await eliminarReparacion(desactivar.dataset.desactivarReparacion);
    }
});

function mostrarDetalleHistorial(reparacion) {
    const campos = [
        ['Fecha', formatearFechaVisible(reparacion.fecha_ingreso)],
        ['Equipo', reparacion.equipo],
        ['Problema', reparacion.problema],
        ['Diagnostico', reparacion.diagnostico],
        ['Estado', nombreEstado(reparacion.estado)],
        ['PIN del telefono', reparacion.pin_telefono ? 'Registrado' : '-'],
        ['Precio', String(reparacion.precio ?? '0.00')],
    ];
    const detalle = document.getElementById('detalle-reparacion');
    detalle.innerHTML = '';
    campos.forEach(campo => {
        const filaDetalle = document.createElement('div');
        filaDetalle.className = 'border-bottom py-2';
        const etiqueta = document.createElement('strong');
        etiqueta.textContent = `${campo[0]}: `;
        filaDetalle.appendChild(etiqueta);
        filaDetalle.appendChild(document.createTextNode(campo[1] || '-'));
        detalle.appendChild(filaDetalle);
    });
    modalDetalleReparacion.show();
}

document.getElementById('historial-cliente-detalle').addEventListener('click', async event => {
    const ver = event.target.closest('[data-historial-ver]');
    const editar = event.target.closest('[data-historial-editar]');

    if (ver) {
        const reparacion = historialCliente.find(item => String(item.id) === String(ver.dataset.historialVer));

        if (reparacion) {
            mostrarDetalleHistorial(reparacion);
        }
    }

    if (editar) {
        const respuesta = await fetch(`{{ url('/reparaciones') }}/${editar.dataset.historialEditar}`);
        const payload = await respuesta.json();
        await cargarFormularioReparacion(payload.reparacion || {});
        modalHistorialCliente.hide();
    }
});

async function cargarAdjuntos(id) {
    document.getElementById('adjunto-reparacion-id').value = id;
    const respuesta = await fetch(`{{ url('/reparaciones') }}/${id}/adjuntos`);
    const payload = await respuesta.json();
    const lista = document.getElementById('lista-adjuntos');
    lista.innerHTML = '';
    (payload.data || []).forEach(adjunto => {
        const li = document.createElement('li');
        li.innerHTML = `${adjunto.nombre_original || adjunto.ruta || adjunto.id} <button type="button" data-eliminar-adjunto="${adjunto.id}">Eliminar</button>`;
        lista.appendChild(li);
    });
}

document.getElementById('form-adjunto').addEventListener('submit', async event => {
    event.preventDefault();
    const id = document.getElementById('adjunto-reparacion-id').value;
    const respuesta = await window.operacionesERP.solicitar(`{{ url('/reparaciones') }}/${id}/adjuntos`, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: new FormData(event.target),
    });
    const payload = await respuesta.json();

    await cargarAdjuntos(id);
    if (respuesta.ok) {
        event.target.reset();
    }
});
document.getElementById('lista-adjuntos').addEventListener('click', async event => {
    const boton = event.target.closest('[data-eliminar-adjunto]');

    if (boton) {
        await window.operacionesERP.solicitar(`{{ url('/reparaciones/adjuntos') }}/${boton.dataset.eliminarAdjunto}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
            },
        });
        await cargarAdjuntos(document.getElementById('adjunto-reparacion-id').value);
    }
});

async function inicializarReparaciones() {
    await cargarEstados();
    aplicarFiltroInicial();
    await cargar();
}

inicializarReparaciones();
})();
</script>
@endpush
