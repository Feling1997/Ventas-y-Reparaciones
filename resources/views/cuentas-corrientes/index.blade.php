@extends('layouts.app')

@section('titulo', 'Cuentas Corrientes')

@section('contenido')
<style>
    .cuentas-corrientes-screen .resumen-vencidas {
        background: transparent;
        border: 0;
        color: inherit;
        cursor: pointer;
        padding: 0;
        text-align: left;
        width: 100%;
    }

    .cuentas-corrientes-screen .filter-strip {
        align-items: flex-end;
        display: flex;
        gap: .5rem;
    }

    .cuentas-corrientes-screen .filtro-busqueda-cuentas {
        flex: 1 1 auto;
        margin-bottom: 0;
        min-width: 0;
    }

    .cuentas-corrientes-screen .filtros-acciones-cuentas {
        align-self: flex-end;
        flex: 0 0 auto;
        margin-left: auto;
    }

    .cuentas-corrientes-screen .filtros-acciones-cuentas .btn {
        min-width: 0;
        white-space: nowrap;
        width: auto;
    }

    .cuentas-corrientes-screen tbody tr.cuenta-vencida td {
        background: #fff5f5;
    }

    .cuentas-corrientes-screen tbody tr.cuenta-vencida td:first-child {
        border-left: 3px solid #dc3545;
    }

    .cuentas-corrientes-screen .estado-vencida {
        color: #b4232d;
        font-weight: 600;
    }

    .cuentas-corrientes-screen th.acciones,
    .cuentas-corrientes-screen td.acciones {
        text-align: right;
        vertical-align: middle;
        white-space: nowrap;
        width: 1%;
    }

    .cuentas-corrientes-screen .acciones-contenido {
        align-items: center;
        display: inline-flex;
        justify-content: flex-end;
        white-space: nowrap;
    }

    .cuentas-vencidas-toolbar {
        align-items: center;
        display: flex;
        justify-content: space-between;
        margin-bottom: .75rem;
    }

    .cuentas-vencidas-lista {
        display: grid;
        gap: .55rem;
    }

    .cuenta-vencida-item {
        align-items: center;
        border: 1px solid var(--erp-border);
        border-radius: 8px;
        display: flex;
        gap: .75rem;
        justify-content: space-between;
        padding: .7rem .8rem;
    }

    .cuenta-vencida-item-pendiente {
        background: #fff5f5;
        border-left: 3px solid #dc3545;
    }

    .cuenta-vencida-datos {
        display: grid;
        gap: .15rem;
        min-width: 0;
    }

    .cuenta-vencida-meta {
        color: var(--erp-muted);
        display: flex;
        flex-wrap: wrap;
        gap: .3rem .75rem;
    }

    @media (max-width: 680px) {
        .cuentas-corrientes-screen .filter-strip,
        .cuenta-vencida-item {
            align-items: stretch;
            flex-direction: column;
        }

        .cuentas-corrientes-screen .filtros-acciones-cuentas {
            margin-left: 0;
        }
    }
</style>
<div class="compact-screen cuentas-corrientes-screen">

    <section class="resumen">
        <div class="dato">Cuentas <strong id="resumen-cuentas">{{ $resumen['cuentas'] ?? 0 }}</strong></div>
        <div class="dato">Saldo <strong id="resumen-saldo">$ {{ number_format((float) ($resumen['saldo'] ?? 0), 2, ',', '.') }}</strong></div>
        <div class="dato">
            <button class="resumen-vencidas" id="abrir-vencidas-cuentas" type="button">
                Vencidas <strong id="resumen-vencidas">{{ $resumen['vencidas'] ?? 0 }}</strong>
            </button>
        </div>
        <div class="dato">Próximas <strong id="resumen-proximas">{{ $resumen['proximas'] ?? 0 }}</strong></div>
    </section>

    <form class="filter-strip erp-card" id="form-cuentas-corrientes" method="get" action="{{ url('/cuentas-corrientes') }}">
        <input class="d-none" name="sort" type="hidden" value="{{ $sort }}" hidden>
        <input class="d-none" name="direction" type="hidden" value="{{ $direction }}" hidden>
        <label class="filtro-busqueda-cuentas" for="buscar-cuenta">Buscar
            <input
                id="buscar-cuenta"
                name="q"
                type="search"
                value="{{ $q }}"
                autocomplete="off"
                placeholder="Buscar cliente, concepto o comprobante..."
            >
        </label>
        <div class="filtros-acciones-cuentas">
            <button class="btn btn-light-action btn-sm" id="limpiar-cuentas" type="button">Limpiar</button>
        </div>
    </form>

    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    <x-tabla-encabezado-ordenable campo="cliente" etiqueta="Cliente" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="concepto" etiqueta="Concepto" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="vencimiento" etiqueta="Vencimiento" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="monto" etiqueta="Monto" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="pendiente" etiqueta="Pendiente" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="estado" etiqueta="Estado" :sort="$sort" :direction="$direction" />
                    <th class="acciones">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cuotas as $cuota)
                    <tr @class(['cuenta-vencida' => (bool) ($cuota['vencida'] ?? false)])>
                        <td>{{ $cuota['cliente_nombre'] ?? '' }}</td>
                        <td>{{ $cuota['concepto'] ?? '' }}</td>
                        <td>{{ $cuota['vencimiento'] ?? '' }}</td>
                        <td>$ {{ number_format((float) ($cuota['monto'] ?? 0), 2, ',', '.') }}</td>
                        <td>$ {{ number_format((float) ($cuota['pendiente'] ?? 0), 2, ',', '.') }}</td>
                        <td @class(['estado-vencida' => (bool) ($cuota['vencida'] ?? false)])>
                            {{ ($cuota['vencida'] ?? 0) ? 'Vencida' : 'Pendiente' }}
                        </td>
                        <td class="acciones">
                            <div class="acciones-contenido">
                                @if ((float) ($cuota['pendiente'] ?? 0) > 0)
                                    <button
                                        class="btn btn-light-action btn-sm"
                                        type="button"
                                        data-cobrar-cuota="{{ (int) ($cuota['id'] ?? 0) }}"
                                        data-cuenta="{{ (int) ($cuota['id_cuenta'] ?? 0) }}"
                                        data-cliente="{{ $cuota['cliente_nombre'] ?? '' }}"
                                        data-venta="{{ (int) ($cuota['id_venta'] ?? 0) }}"
                                        data-fecha="{{ $cuota['vencimiento'] ?? '' }}"
                                        data-total="{{ (float) ($cuota['monto'] ?? 0) }}"
                                        data-pendiente="{{ (float) ($cuota['pendiente'] ?? 0) }}"
                                    >Cobrar</button>
                                @elseif ((int) ($cuota['id_venta'] ?? 0) > 0)
                                    <a
                                        class="btn btn-light-action btn-sm"
                                        href="{{ route('ventas.show', ['id' => (int) $cuota['id_venta']]) }}"
                                    >Ver detalle</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">No hay cuotas pendientes para mostrar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div id="paginacion-cuentas">
        {{ $cuotas->links() }}
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalVencidasCuentas" aria-labelledby="modalVencidasCuentasLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalVencidasCuentasLabel">Cuentas vencidas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="cuentas-vencidas-toolbar">
                    <span id="estado-vencidas-cuentas" class="text-muted"></span>
                    <button type="button" id="marcar-todas-vencidas">Marcar todas como leídas</button>
                </div>
                <div class="cuentas-vencidas-lista" id="lista-vencidas-cuentas"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade erp-abm-modal" tabindex="-1" id="panelPagoCuenta" aria-labelledby="panelPagoCuentaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="panelPagoCuentaLabel">Cobrar cuota</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
            <form id="form-pago-cuenta" class="erp-abm-form">
                <input id="pago-id-cuenta" name="id_cuenta" type="hidden">
                <input id="pago-id-cuota" name="id_cuota" type="hidden">
                <div class="erp-card p-2">
                    <div class="row g-2">
                        <div class="col-6"><span class="text-muted d-block">Cliente</span><strong id="pago-cliente"></strong></div>
                        <div class="col-6"><span class="text-muted d-block">Venta</span><strong id="pago-venta"></strong></div>
                        <div class="col-6"><span class="text-muted d-block">Fecha</span><strong id="pago-fecha"></strong></div>
                        <div class="col-6"><span class="text-muted d-block">Total de la cuota</span><strong id="pago-total-cuota"></strong></div>
                        <div class="col-12"><span class="text-muted d-block">Saldo pendiente</span><strong id="pago-saldo-pendiente"></strong></div>
                    </div>
                </div>
                <div class="erp-abm-form-grid">
                <label>Importe recibido
                    <input id="pago-importe" name="importe" type="number" min="0.01" step="0.01" required>
                </label>
                <label>Forma de pago
                    <select name="forma_pago" id="pago-forma-pago">
                        <option value="EFECTIVO">Efectivo</option>
                        <option value="TARJETA">Tarjeta</option>
                        <option value="TRANSFERENCIA">Transferencia</option>
                        <option value="QR">QR</option>
                    </select>
                </label>
                <label id="pago-tipo-tarjeta-campo" hidden>Tipo de tarjeta
                    <select name="tipo_tarjeta" id="pago-tipo-tarjeta">
                        <option value="DEBITO">Debito</option>
                        <option value="CREDITO">Credito</option>
                    </select>
                </label>
                <label id="pago-cuotas-tarjeta-campo" hidden>Cuotas de tarjeta
                    <input name="cuotas_tarjeta" id="pago-cuotas-tarjeta" type="number" min="1" step="1" value="1">
                </label>
                <label>Observación
                    <input name="observacion" type="text">
                </label>
                </div>
                <div class="acciones">
                    <button type="submit">Cobrar</button>
                    <button type="button" class="btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                    <span id="estado-pago-cuenta"></span>
                </div>
            </form>
            </div>
        </div>
    </div>
</div>
<x-impresion-directa />
@endsection

@push('scripts')
<script>
const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const formFiltrosCuentas = document.getElementById('form-cuentas-corrientes');
const buscarCuenta = document.getElementById('buscar-cuenta');
const limpiarCuentas = document.getElementById('limpiar-cuentas');
const paginacionCuentas = document.getElementById('paginacion-cuentas');
const panelListadoCuentas = document.querySelector('.cuentas-corrientes-screen .fill-panel');
const formPagoCuenta = document.getElementById('form-pago-cuenta');
const estadoPagoCuenta = document.getElementById('estado-pago-cuenta');
const formaPagoCuenta = document.getElementById('pago-forma-pago');
const tipoTarjetaCuenta = document.getElementById('pago-tipo-tarjeta');
const campoTipoTarjetaCuenta = document.getElementById('pago-tipo-tarjeta-campo');
const campoCuotasTarjetaCuenta = document.getElementById('pago-cuotas-tarjeta-campo');
const modalVencidasCuentas = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalVencidasCuentas'));
const listaVencidasCuentas = document.getElementById('lista-vencidas-cuentas');
const estadoVencidasCuentas = document.getElementById('estado-vencidas-cuentas');
const marcarTodasVencidas = document.getElementById('marcar-todas-vencidas');
const modalPagoCuenta = bootstrap.Modal.getOrCreateInstance(document.getElementById('panelPagoCuenta'));
let esperaBusquedaCuenta = null;
let secuenciaListadoCuentas = 0;
let secuenciaVencidasCuentas = 0;

const formatearMonedaCuenta = (valor) => {
    const numero = Number(valor || 0);
    const formateado = numero.toLocaleString('es-AR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    return `$ ${formateado}`;
};

const actualizarTarjetaCuenta = () => {
    const esTarjeta = formaPagoCuenta.value === 'TARJETA';
    campoTipoTarjetaCuenta.hidden = !esTarjeta;
    campoCuotasTarjetaCuenta.hidden = !esTarjeta || tipoTarjetaCuenta.value !== 'CREDITO';
};

const renderizarVencidasCuentas = (payload) => {
    const resumen = payload.resumen || {};
    const pendientes = Number(resumen.pendientes || 0);
    document.getElementById('resumen-vencidas').textContent = Number(resumen.total || 0);
    marcarTodasVencidas.disabled = pendientes === 0;
    listaVencidasCuentas.innerHTML = '';
    window.dispatchEvent(new CustomEvent('cuentas-corrientes:vencidas-actualizadas', {
        detail: { pendientes },
    }));

    if ((payload.data || []).length === 0) {
        const vacio = document.createElement('p');
        vacio.className = 'text-muted mb-0';
        vacio.textContent = 'No hay cuentas vencidas.';
        listaVencidasCuentas.appendChild(vacio);
    }

    (payload.data || []).forEach((cuenta) => {
        const item = document.createElement('article');
        const datos = document.createElement('div');
        const cliente = document.createElement('strong');
        const concepto = document.createElement('span');
        const metadatos = document.createElement('div');
        const vencimiento = document.createElement('span');
        const importe = document.createElement('span');
        const estado = document.createElement('span');
        const leida = cuenta.leida === true;
        item.className = `cuenta-vencida-item${leida ? '' : ' cuenta-vencida-item-pendiente'}`;
        datos.className = 'cuenta-vencida-datos';
        metadatos.className = 'cuenta-vencida-meta';
        cliente.textContent = cuenta.cliente || '';
        concepto.textContent = cuenta.concepto || 'Sin concepto';
        vencimiento.textContent = `Vencimiento: ${cuenta.vencimiento || ''}`;
        importe.textContent = `Importe: ${formatearMonedaCuenta(cuenta.importe)}`;
        estado.textContent = leida ? 'Leída' : 'Pendiente';
        metadatos.append(vencimiento, importe, estado);
        datos.append(cliente, concepto, metadatos);
        item.appendChild(datos);

        if (!leida) {
            const marcar = document.createElement('button');
            marcar.type = 'button';
            marcar.textContent = 'Marcar como leída';
            marcar.addEventListener('click', async () => {
                const respuesta = await fetch(
                    `{{ url('/cuentas-corrientes/vencidas') }}/${cuenta.id_cuota || 0}/leida`,
                    {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                    }
                );

                if (respuesta.ok) {
                    await refrescarTodoCuentas();
                } else {
                    window.mostrarAlertaGlobal('No se pudo actualizar la cuenta vencida.', 'error');
                }
            });
            item.appendChild(marcar);
        }

        listaVencidasCuentas.appendChild(item);
    });
};

const refrescarVencidasCuentas = async () => {
    const secuenciaActual = ++secuenciaVencidasCuentas;
    const respuesta = await fetch('{{ route('cuentas-corrientes.vencidas') }}', {
        headers: { 'Accept': 'application/json' },
    });
    const payload = await respuesta.json();

    if (respuesta.ok && secuenciaActual === secuenciaVencidasCuentas) {
        renderizarVencidasCuentas(payload);
    }
};

const refrescarListadoCuentas = async (urlSolicitada = '') => {
    const secuenciaActual = ++secuenciaListadoCuentas;
    const parametros = new URLSearchParams(new FormData(formFiltrosCuentas));
    parametros.delete('page');
    const url = urlSolicitada === ''
        ? `${formFiltrosCuentas.action}?${parametros.toString()}`
        : urlSolicitada;
    const respuesta = await fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
    const html = await respuesta.text();
    const documento = new DOMParser().parseFromString(html, 'text/html');

    if (respuesta.ok && secuenciaActual === secuenciaListadoCuentas) {
        const cuerpoNuevo = documento.querySelector('.cuentas-corrientes-screen tbody');
        const paginacionNueva = documento.querySelector('#paginacion-cuentas');
        const idsResumen = ['resumen-cuentas', 'resumen-saldo', 'resumen-vencidas', 'resumen-proximas'];

        if (cuerpoNuevo !== null) {
            document.querySelector('.cuentas-corrientes-screen tbody').innerHTML = cuerpoNuevo.innerHTML;
        }

        if (paginacionNueva !== null) {
            paginacionCuentas.innerHTML = paginacionNueva.innerHTML;
        }

        idsResumen.forEach((id) => {
            const origen = documento.getElementById(id);
            const destino = document.getElementById(id);

            if (origen !== null && destino !== null) {
                destino.textContent = origen.textContent;
            }
        });
        window.history.replaceState({}, '', url);
    }
};

const refrescarTodoCuentas = async () => {
    await Promise.all([
        refrescarListadoCuentas(),
        refrescarVencidasCuentas(),
    ]);
};

buscarCuenta.addEventListener('input', () => {
    window.clearTimeout(esperaBusquedaCuenta);
    esperaBusquedaCuenta = window.setTimeout(refrescarTodoCuentas, 300);
});

limpiarCuentas.addEventListener('click', async () => {
    buscarCuenta.value = '';
    await refrescarTodoCuentas();
});

formFiltrosCuentas.addEventListener('submit', async (event) => {
    event.preventDefault();
    await refrescarTodoCuentas();
});

paginacionCuentas.addEventListener('click', async (event) => {
    const enlace = event.target.closest('a');

    if (enlace !== null) {
        event.preventDefault();
        await refrescarListadoCuentas(enlace.href);
    }
});

panelListadoCuentas.addEventListener('click', (event) => {
    const boton = event.target.closest('[data-cobrar-cuota]');

    if (boton !== null) {
        document.getElementById('pago-id-cuenta').value = boton.dataset.cuenta || '';
        document.getElementById('pago-id-cuota').value = boton.dataset.cobrarCuota || '';
        document.getElementById('pago-cliente').textContent = boton.dataset.cliente || '';
        document.getElementById('pago-venta').textContent = `#${boton.dataset.venta || '0'}`;
        document.getElementById('pago-fecha').textContent = boton.dataset.fecha || '';
        document.getElementById('pago-total-cuota').textContent = formatearMonedaCuenta(boton.dataset.total);
        document.getElementById('pago-saldo-pendiente').textContent = formatearMonedaCuenta(boton.dataset.pendiente);
        document.getElementById('pago-importe').value = boton.dataset.pendiente || '';
        document.querySelector('#form-pago-cuenta [name="observacion"]').value = '';
        formaPagoCuenta.value = 'EFECTIVO';
        tipoTarjetaCuenta.value = 'DEBITO';
        estadoPagoCuenta.textContent = '';
        actualizarTarjetaCuenta();
        modalPagoCuenta.show();
    }
});

document.getElementById('abrir-vencidas-cuentas').addEventListener('click', async () => {
    estadoVencidasCuentas.textContent = '';
    await refrescarVencidasCuentas();
    modalVencidasCuentas.show();
});

marcarTodasVencidas.addEventListener('click', async () => {
    estadoVencidasCuentas.textContent = 'Actualizando cuentas vencidas…';
    const respuesta = await fetch('{{ route('cuentas-corrientes.vencidas.leidas') }}', {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token,
        },
    });
    const payload = await respuesta.json();
    estadoVencidasCuentas.textContent = payload.mensaje || '';

    if (respuesta.ok) {
        await refrescarTodoCuentas();
    } else {
        window.mostrarAlertaGlobal('No se pudieron actualizar las cuentas vencidas.', 'error');
    }
});

formaPagoCuenta.addEventListener('change', actualizarTarjetaCuenta);
tipoTarjetaCuenta.addEventListener('change', actualizarTarjetaCuenta);
actualizarTarjetaCuenta();
formPagoCuenta.addEventListener('submit', async (event) => {
    event.preventDefault();
    const respuesta = await fetch('{{ url('/cuentas-corrientes/pago') }}', {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': token,
        },
        body: new FormData(formPagoCuenta),
    });
    const payload = await respuesta.json();
    const saldoFavor = Number(payload.saldo_favor || 0);
    const mensajeExito = saldoFavor > 0
        ? `Pago registrado. Saldo a favor generado: ${formatearMonedaCuenta(saldoFavor)}.`
        : 'Pago registrado correctamente.';
    const mensaje = payload.mensaje || payload.error || (respuesta.ok ? mensajeExito : 'No se pudo registrar.');
    estadoPagoCuenta.textContent = mensaje;
    window.mostrarAlertaGlobal(mensaje, respuesta.ok ? 'exito' : 'error');

    if (respuesta.ok) {
        modalPagoCuenta.hide();
        await window.imprimirComprobanteDirecto(payload.url_recibo || '');
        await refrescarTodoCuentas();
    }
});

refrescarVencidasCuentas();
</script>
@endpush
