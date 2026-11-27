@extends('core::layouts.app')

@section('titulo', 'Recibos')

@section('contenido')
<div class="compact-screen cuentas-corrientes-screen">
    <form class="erp-card p-2 mb-2" id="form-recibos" method="get" action="{{ route('cuentas-corrientes.recibos') }}">
        <input name="sort" type="hidden" value="{{ $sort }}">
        <input name="direction" type="hidden" value="{{ $direction }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg">
                <label class="form-label mb-1" for="buscar-recibo">Buscar</label>
                <input
                    class="form-control"
                    id="buscar-recibo"
                    name="q"
                    type="search"
                    value="{{ $filtros['q'] }}"
                    placeholder="Número de recibo o cliente..."
                    autocomplete="off"
                >
            </div>
            <div class="col-6 col-md-auto">
                <label class="form-label mb-1" for="estado-recibo">Estado</label>
                <select class="form-select" id="estado-recibo" name="estado">
                    <option value="">Todos</option>
                    <option value="VIGENTE" @selected($filtros['estado'] === 'VIGENTE')>Vigentes</option>
                    <option value="ANULADO" @selected($filtros['estado'] === 'ANULADO')>Anulados</option>
                </select>
            </div>
            <div class="col-6 col-md-auto">
                <label class="form-label mb-1" for="desde-recibo">Desde</label>
                <input class="form-control" id="desde-recibo" name="desde" type="date" value="{{ $filtros['desde'] }}">
            </div>
            <div class="col-6 col-md-auto">
                <label class="form-label mb-1" for="hasta-recibo">Hasta</label>
                <input class="form-control" id="hasta-recibo" name="hasta" type="date" value="{{ $filtros['hasta'] }}">
            </div>
            <div class="col-6 col-md-auto">
                <label class="form-label mb-1" for="moneda-recibo">Moneda</label>
                <select class="form-select" id="moneda-recibo" name="moneda">
                    <option value="">Todas</option>
                    @foreach ($monedasRecibos as $moneda)
                        <option value="{{ $moneda['codigo'] }}" @selected($filtros['moneda'] === $moneda['codigo'])>
                            {{ $moneda['codigo'] }} - {{ $moneda['nombre'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto ms-md-auto">
                <button class="btn btn-light-action btn-sm" id="limpiar-recibos" type="button">Limpiar</button>
            </div>
        </div>
    </form>

    <div id="listado-recibos">
    @fragment('listado')
        <div class="fill-panel table-responsive">
            <table>
                <thead>
                    <tr>
                        <x-tabla-encabezado-ordenable campo="numero" etiqueta="N.º recibo" :sort="$sort" :direction="$direction" />
                        <x-tabla-encabezado-ordenable campo="fecha" etiqueta="Fecha" :sort="$sort" :direction="$direction" />
                        <x-tabla-encabezado-ordenable campo="cliente" etiqueta="Cliente" :sort="$sort" :direction="$direction" />
                        <x-tabla-encabezado-ordenable campo="venta" etiqueta="Venta" :sort="$sort" :direction="$direction" />
                        <x-tabla-encabezado-ordenable campo="importe" etiqueta="Importe" :sort="$sort" :direction="$direction" />
                        <x-tabla-encabezado-ordenable campo="moneda" etiqueta="Moneda" :sort="$sort" :direction="$direction" />
                        <x-tabla-encabezado-ordenable campo="forma_pago" etiqueta="Medio de pago" :sort="$sort" :direction="$direction" />
                        <x-tabla-encabezado-ordenable campo="estado" etiqueta="Estado" :sort="$sort" :direction="$direction" />
                        <th class="acciones-columna">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recibos as $recibo)
                        @php
                            $idRecibo = (int) ($recibo['id'] ?? 0);
                            $idVenta = (int) ($recibo['id_venta'] ?? 0);
                            $anulado = ($recibo['estado'] ?? 'VIGENTE') === 'ANULADO';
                            $puedeAnular = !$anulado && in_array(($recibo['tipo'] ?? ''), ['PAGO_CUENTA', 'ANTICIPO'], true);
                            $urlRecibo = route('cuentas-corrientes.recibo', ['id' => $idRecibo]);
                        @endphp
                        <tr>
                            <td>N.º {{ $idRecibo }}</td>
                            <td>{{ $recibo['fecha'] ?? '' }}</td>
                            <td>{{ $recibo['cliente_nombre'] ?? '' }}</td>
                            <td>{{ $idVenta > 0 ? \Ventas\Core\Domain\Servicios\PresentacionVisual::identificador($idVenta) : '—' }}</td>
                            <td>{{ $recibo['monto_formateado'] ?? '' }}</td>
                            <td>{{ $recibo['moneda_codigo'] ?? '' }}</td>
                            <td>{{ $recibo['forma_pago_nombre'] ?? $recibo['forma_pago'] ?? '' }}</td>
                            <td>
                                <span class="badge {{ $anulado ? 'text-bg-danger' : 'text-bg-success' }}">
                                    {{ $anulado ? 'Anulado' : 'Vigente' }}
                                </span>
                            </td>
                            <td class="acciones">
                                <div class="acciones-contenido">
                                    <button
                                        class="btn btn-light-action btn-sm"
                                        type="button"
                                        data-comprobante-url="{{ $urlRecibo }}"
                                        data-comprobante-titulo="Recibo Nº {{ $idRecibo }}"
                                    >Ver</button>
                                    <button
                                        class="btn btn-light-action btn-sm"
                                        type="button"
                                        data-imprimir-recibo="{{ $urlRecibo }}"
                                    >Imprimir</button>
                                    @if ($puedeAnular)
                                        <button
                                            class="btn btn-danger btn-sm"
                                            type="button"
                                            data-anular-recibo="{{ $idRecibo }}"
                                            data-anular-venta="{{ $idVenta }}"
                                        >Anular</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">No hay recibos para mostrar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-paginacion>
            {{ $recibos->links() }}
        </div>
    @endfragment
    </div>
</div>

<div class="modal fade" id="modal-anular-recibo" tabindex="-1" aria-labelledby="titulo-anular-recibo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form-anular-recibo">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo-anular-recibo">Anular recibo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p>Esta operación revertirá los efectos económicos del cobro.</p>
                    <p class="mb-2" id="venta-anular-recibo"></p>
                    <label class="form-label" for="motivo-anular-recibo">Motivo</label>
                    <textarea class="form-control" id="motivo-anular-recibo" name="motivo" maxlength="500" rows="3" required></textarea>
                    <div class="mt-2" id="estado-anular-recibo" role="status"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light-action" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-danger" id="confirmar-anular-recibo" type="submit">Anular recibo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<x-comprobante-flotante />
<x-impresion-directa />
<x-listado-ajax />
@endsection

@push('scripts')
<script>
(() => {
    'use strict';
    const contenedor = document.getElementById('listado-recibos');
    const formularioAnular = document.getElementById('form-anular-recibo');
    const tituloAnular = document.getElementById('titulo-anular-recibo');
    const ventaAnular = document.getElementById('venta-anular-recibo');
    const motivoAnular = document.getElementById('motivo-anular-recibo');
    const estadoAnular = document.getElementById('estado-anular-recibo');
    const confirmarAnular = document.getElementById('confirmar-anular-recibo');
    const modalAnular = bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-anular-recibo'));
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let idReciboAnular = 0;
    const listadoAjax = window.crearListadoAjax({
        formulario: '#form-recibos',
        contenedor: '#listado-recibos',
        limpiar: '#limpiar-recibos',
        filtrosInmediatos: 'select[name], input[type="date"]',
        filtrosConDemora: 'input[type="search"]',
    });

    contenedor.addEventListener('click', async (evento) => {
        const botonImprimir = evento.target.closest('[data-imprimir-recibo]');
        const botonAnular = evento.target.closest('[data-anular-recibo]');

        if (botonImprimir !== null) {
            await window.imprimirComprobanteDirecto(botonImprimir.dataset.imprimirRecibo || '');
        }

        if (botonAnular !== null) {
            idReciboAnular = Number(botonAnular.dataset.anularRecibo || 0);
            tituloAnular.textContent = `Anular recibo Nº ${idReciboAnular}`;
            ventaAnular.textContent = Number(botonAnular.dataset.anularVenta || 0) > 0
                ? `Venta Nº ${botonAnular.dataset.anularVenta}`
                : '';
            motivoAnular.value = '';
            estadoAnular.textContent = '';
            modalAnular.show();
            window.setTimeout(() => motivoAnular.focus(), 150);
        }
    });

    formularioAnular.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        confirmarAnular.disabled = true;
        

        try {
            const respuesta = await window.operacionesERP.solicitar(`{{ url('/cuentas-corrientes/recibos') }}/${idReciboAnular}/anular`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({motivo: motivoAnular.value.trim()}),
            });
            const payload = await respuesta.json();

            if (!respuesta.ok || payload.ok !== true) {
                throw new Error(payload.mensaje || 'No fue posible anular el recibo.');
            }

            modalAnular.hide();
            await listadoAjax.actualizar();
        } catch (error) {
            window.mostrarAlertaGlobal(error.message || 'No fue posible anular el recibo.', 'error');
        } finally {
            confirmarAnular.disabled = false;
        }
    });
})();
</script>
@endpush
