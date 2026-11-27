@extends('core::layouts.app')

@section('titulo', 'Nueva Venta')

@section('contenido')
@php
    $configuracionPos = is_array($configuracionVenta ?? null) ? $configuracionVenta : [];
    $clientePredeterminadoId = (int) ($configuracionPos['cliente_predeterminado_id'] ?? $configuracionPos['id_cliente_predeterminado'] ?? 1);
    $clientePredeterminadoNombre = trim((string) ($configuracionPos['cliente_predeterminado_nombre'] ?? 'Consumidor Final'));
    $clientePredeterminadoNombre = $clientePredeterminadoNombre !== '' ? $clientePredeterminadoNombre : 'Consumidor Final';
    $planPagoPredeterminado = strtoupper((string) ($configuracionPos['forma_pago_predeterminada'] ?? 'CONTADO'));
    $planPagoPredeterminado = in_array($planPagoPredeterminado, ['CONTADO', 'CUENTA_CORRIENTE'], true) ? $planPagoPredeterminado : 'CONTADO';
    $medioPagoPredeterminado = 'EFECTIVO';
    $tipoComprobantePredeterminado = (int) ($configuracionPos['tipo_comprobante_predeterminado'] ?? 97);
    $tipoComprobantePredeterminado = isset(($tiposComprobante ?? [])[$tipoComprobantePredeterminado]) ? $tipoComprobantePredeterminado : 97;
    $interesPredeterminado = max(0, (float) ($configuracionPos['ventas_interes_predeterminado'] ?? 0));
    $tipoInteresPredeterminado = (string) ($configuracionPos['ventas_tipo_interes_predeterminado'] ?? 'TOTAL');
    $cuotasMaximas = max(1, (int) ($configuracionPos['ventas_cuotas_maximas'] ?? 12));
    $listaPredeterminadaId = (int) ($configuracionPos['lista_precio_predeterminada_id'] ?? $configuracionPos['id_lista_precio_predeterminada'] ?? 0);
    if ($listaPredeterminadaId <= 0) {
        foreach (($listasPrecios ?? []) as $listaDisponible) {
            $nombreListaDisponible = mb_strtolower(trim((string) ($listaDisponible['nombre'] ?? '')));
            if ($listaPredeterminadaId <= 0 && ($nombreListaDisponible === 'público' || $nombreListaDisponible === 'publico')) {
                $listaPredeterminadaId = (int) ($listaDisponible['id'] ?? 0);
            }
        }
    }
    $listaPredeterminadaId = $listaPredeterminadaId > 0 ? $listaPredeterminadaId : (int) ($idListaPredeterminada ?? 0);
@endphp
<style>
#items-carrito tr.is-selected>td{background-color:#edf5ff;box-shadow:inset 0 1px #dbeafe,inset 0 -1px #dbeafe}
.pos-workspace{display:grid;gap:.55rem;grid-template-rows:auto minmax(0,1fr) auto;height:calc(100vh - 86px);min-height:560px;overflow:hidden}.pos-heading{align-items:center;display:flex;justify-content:space-between;min-height:34px}.pos-heading h1{font-size:1.15rem;margin:0}.pos-heading small{color:#64748b}.pos-commandbar{align-items:end;background:#fff;border:1px solid #dbe2ea;border-radius:.65rem;box-shadow:0 1px 2px rgba(15,23,42,.05);display:grid;gap:.55rem;grid-template-columns:minmax(150px,.7fr) minmax(260px,1.35fr) minmax(170px,.7fr) minmax(170px,.7fr) auto auto;margin:0!important;padding:.65rem!important}.pos-field{min-width:0;position:relative}.pos-field label,.pos-window-field label{color:#334155;display:block;font-size:.72rem;font-weight:700;margin-bottom:.22rem}.pos-field input,.pos-field select,.pos-window-field input{height:2.25rem;width:100%}.pos-client-results{background:#fff;border:1px solid #cbd5e1;border-radius:.45rem;box-shadow:0 12px 28px rgba(15,23,42,.18);left:0;list-style:none;margin:.2rem 0 0;max-height:230px;overflow:auto;padding:.2rem;position:absolute;right:0;top:100%;z-index:1040}.pos-client-results:empty{display:none}.pos-client-results button{background:#fff;border:0;border-radius:.35rem;color:#1f2937;text-align:left;width:100%}.pos-client-results button:hover,.pos-client-results button:focus{background:#eaf3ff}.pos-open-loader{height:2.25rem;white-space:nowrap}.pos-account{align-items:end;display:grid;gap:.45rem;grid-template-columns:120px 150px}.pos-account p{font-size:.75rem;margin:0}.pos-products{background:#fff;border:1px solid #dbe2ea;border-radius:.65rem;display:flex;flex-direction:column;margin:0!important;min-height:0;overflow:hidden;padding:0!important}.pos-products-title{align-items:center;border-bottom:1px solid #e5e7eb;display:flex;gap:1rem;justify-content:space-between;min-height:40px;padding:.45rem .7rem}.pos-products-title h2{font-size:1rem;margin:0}.pos-message{font-size:.8rem;margin:0;text-align:right}.pos-table-scroll{flex:1;min-height:0;overflow:auto}.pos-table{border-collapse:separate;border-spacing:0;margin:0;width:100%}.pos-table th{background:#f1f5f9;border-bottom:1px solid #cbd5e1;color:#334155;font-size:.72rem;letter-spacing:.025em;padding:.5rem .6rem;position:sticky;text-transform:uppercase;top:0;z-index:2}.pos-table td{border-bottom:1px solid #e5e7eb;padding:.42rem .6rem;vertical-align:middle}.pos-table th:nth-child(1),.pos-table td:nth-child(1){width:115px}.pos-table th:nth-child(3),.pos-table td:nth-child(3),.pos-table th:nth-child(4),.pos-table td:nth-child(4),.pos-table th:nth-child(5),.pos-table td:nth-child(5){text-align:right;width:130px}.pos-table th:last-child,.pos-table td:last-child{text-align:center;width:90px}.pos-table input{height:2rem;min-width:78px;width:100%}.pos-empty{color:#64748b;padding:2rem!important;text-align:center!important}.pos-footer{align-items:stretch;background:#111827;border-radius:.7rem;color:#fff;display:grid;gap:.7rem;grid-template-columns:minmax(0,1fr) auto;padding:.65rem .75rem}.pos-totals{align-items:center;display:grid;gap:.45rem;grid-template-columns:repeat(3,minmax(105px,1fr)) minmax(160px,1.3fr)}.pos-total{border-right:1px solid rgba(255,255,255,.16);display:flex;flex-direction:column;font-size:.72rem;padding-right:.65rem}.pos-total strong{font-size:1rem}.pos-total-total{border-right:0}.pos-total-total strong{color:#65b5ff;font-size:1.55rem;line-height:1.1}.pos-actions{align-items:center;display:flex;gap:.5rem}.pos-actions button{min-width:125px}.pos-floating-window{background:#f8fafc;border:1px solid #9aa5b1;border-radius:.6rem;box-shadow:0 18px 48px rgba(15,23,42,.28);display:flex;flex-direction:column;margin:0!important;max-height:none;max-width:none;min-height:120px;min-width:280px;overflow:hidden;padding:0!important;position:fixed;z-index:1060}.pos-floating-window[hidden]{display:none}.pos-loader-window{height:220px;width:600px}.pos-search-window{height:520px;width:900px;z-index:1070}.pos-window-resize{position:absolute;z-index:5}.pos-window-resize[data-edge="n"],.pos-window-resize[data-edge="s"]{cursor:ns-resize;height:7px;left:10px;right:10px}.pos-window-resize[data-edge="n"]{top:-2px}.pos-window-resize[data-edge="s"]{bottom:-2px}.pos-window-resize[data-edge="e"],.pos-window-resize[data-edge="w"]{bottom:10px;cursor:ew-resize;top:10px;width:7px}.pos-window-resize[data-edge="e"]{right:-2px}.pos-window-resize[data-edge="w"]{left:-2px}.pos-window-resize[data-edge="ne"],.pos-window-resize[data-edge="nw"],.pos-window-resize[data-edge="se"],.pos-window-resize[data-edge="sw"]{height:12px;width:12px}.pos-window-resize[data-edge="ne"]{cursor:nesw-resize;right:-2px;top:-2px}.pos-window-resize[data-edge="nw"]{cursor:nwse-resize;left:-2px;top:-2px}.pos-window-resize[data-edge="se"]{bottom:-2px;cursor:nwse-resize;right:-2px}.pos-window-resize[data-edge="sw"]{bottom:-2px;cursor:nesw-resize;left:-2px}.pos-window-titlebar{align-items:center;background:#e8edf3;border-bottom:1px solid #b8c2cc;cursor:move;display:flex;justify-content:space-between;min-height:38px;padding:.4rem .65rem;touch-action:none;user-select:none}.pos-window-titlebar strong{font-size:.86rem}.pos-window-titlebar button{cursor:pointer;min-height:28px;padding:.15rem .55rem}.pos-window-body{flex:1;min-height:0;overflow:auto;padding:.75rem}.pos-loader-fields{align-items:end;display:grid;gap:.4rem;grid-template-columns:minmax(180px,260px) 76px 76px 100px auto auto}.pos-loader-fields button{font-size:.78rem;height:2rem;padding:.25rem .55rem;white-space:nowrap}.pos-loader-fields input{height:2rem}.pos-search-body{display:grid;gap:.55rem;grid-template-rows:auto minmax(0,1fr);overflow:hidden}.pos-search-toolbar{display:grid;gap:.45rem;grid-template-columns:190px minmax(260px,1fr)}.pos-search-toolbar label{color:#334155;font-size:.7rem;font-weight:700;margin:0}.pos-search-toolbar input,.pos-search-toolbar select{height:2.2rem;margin-top:.18rem;width:100%}.pos-search-results{border:1px solid #d4dbe3;border-radius:.4rem;overflow:auto}.pos-search-table{border-collapse:collapse;width:100%}.pos-search-table th{background:#eef2f6;font-size:.72rem;padding:0;position:sticky;text-align:left;top:0}.pos-search-table th button{background:transparent;border:0;color:#334155;font:inherit;font-weight:700;padding:.5rem;text-align:left;width:100%}.pos-search-table th button:hover{background:#e2e8f0}.pos-search-table th span{color:#2563eb;font-size:.65rem}.pos-search-table td{border-top:1px solid #e5e7eb;padding:.45rem}.pos-product-row{cursor:pointer}.pos-product-row:hover,.pos-product-row:focus,.pos-product-row.is-selected{background:#dcecff;outline:0}.pos-product-row.is-disabled{color:#9ca3af;cursor:not-allowed}.pos-window-status{color:#64748b;font-size:.78rem;padding:1.5rem;text-align:center}.pos-window-close{background:transparent!important;border:0!important;color:#334155!important}.pos-window-close:hover{background:#dc3545!important;color:#fff!important}@media(max-width:991.98px){.pos-workspace{height:auto;min-height:calc(100vh - 86px);overflow:visible}.pos-commandbar{grid-template-columns:1fr 1fr}.pos-field-cliente{grid-column:1/-1}.pos-products{min-height:460px}.pos-footer{grid-template-columns:1fr}.pos-floating-window{min-width:320px}.pos-loader-fields{grid-template-columns:1fr 1fr}.pos-window-field-code{grid-column:1/-1}.pos-loader-fields button{grid-column:1/-1}.pos-totals{grid-template-columns:repeat(2,1fr)}}@media(max-width:575.98px){.pos-commandbar{grid-template-columns:1fr}.pos-field-cliente{grid-column:auto}.pos-account{grid-template-columns:1fr}.pos-totals{grid-template-columns:1fr 1fr}.pos-actions{display:grid;grid-template-columns:1fr 1fr}.pos-actions button{min-width:0}.pos-floating-window{left:8px!important;width:calc(100vw - 16px)!important}}
.pos-commandbar{grid-template-columns:minmax(260px,1.35fr) minmax(170px,.7fr) auto}.confirmation-grid{display:grid;gap:.75rem;grid-template-columns:repeat(3,minmax(0,1fr))}.pos-account{grid-column:1/-1;grid-template-columns:repeat(2,minmax(180px,1fr))}.pos-card-payment{align-items:end;display:grid;gap:.75rem;grid-column:1/-1;grid-template-columns:repeat(2,minmax(140px,220px))}#modal-confirmacion-comercial{z-index:1090}body:has(#modal-confirmacion-comercial.show) .modal-backdrop{z-index:1080}@media(max-width:991.98px){.pos-account{grid-template-columns:repeat(2,1fr)}}@media(max-width:575.98px){.confirmation-grid,.pos-account,.pos-card-payment{grid-template-columns:1fr}}
.pos-due-interval{display:grid;gap:.4rem;grid-template-columns:minmax(80px,.45fr) minmax(120px,1fr)}.pos-financing-summary{background:#f8fafc;border:1px solid #dbe2ea;border-radius:.5rem;grid-column:1/-1;padding:.6rem}.pos-financing-summary-grid{display:grid;gap:.35rem;grid-template-columns:repeat(4,minmax(120px,1fr))}.pos-financing-summary p{font-size:.78rem;margin:0}.pos-installments-preview{display:grid;gap:.2rem;grid-template-columns:repeat(2,minmax(0,1fr));list-style:none;margin:.55rem 0 0;padding:0}.pos-installments-preview li{background:#fff;border:1px solid #e2e8f0;border-radius:.35rem;font-size:.75rem;padding:.3rem .4rem}.pos-financing-error{color:#dc3545;font-size:.78rem;grid-column:1/-1;margin:0}@media(max-width:767.98px){.pos-financing-summary-grid,.pos-installments-preview{grid-template-columns:1fr 1fr}}@media(max-width:575.98px){.pos-financing-summary-grid,.pos-installments-preview{grid-template-columns:1fr}}
</style>

<div class="pos-workspace">
    <section class="pos-commandbar" aria-label="Datos principales de la venta">
        <div class="pos-field pos-field-cliente">
            <label for="buscar-cliente">Cliente</label>
            <input id="buscar-cliente" type="search" autocomplete="off" placeholder="Nombre, teléfono o documento" value="{{ $clientePredeterminadoNombre }}">
            <input id="id-cliente" type="hidden" value="{{ $clientePredeterminadoId > 0 ? $clientePredeterminadoId : 1 }}">
            <ul class="pos-client-results" id="sugerencias-clientes"></ul>
        </div>
        <div class="pos-field">
            <label for="lista-precio-venta">Lista de precios</label>
            <select id="lista-precio-venta">
                @foreach (($listasPrecios ?? []) as $listaPrecio)
                    <option value="{{ $listaPrecio['id'] }}" {{ $listaPredeterminadaId === (int) $listaPrecio['id'] ? 'selected' : '' }}>{{ $listaPrecio['nombre'] }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-primary pos-open-loader" id="abrir-carga-producto" type="button" aria-label="Abrir carga de productos">Cargar producto</button>
    </section>

    <section class="pos-products">
        <div class="pos-products-title"><h2>Productos</h2><p class="pos-message" id="mensaje-venta" role="status" aria-live="polite"></p></div>
        <div class="pos-table-scroll">
            <table class="pos-table">
                <thead><tr><th>Cantidad</th><th>Descripción</th><th>Precio</th><th>Descuento</th><th>Subtotal</th><th>Acciones</th></tr></thead>
                <tbody id="items-carrito"></tbody>
            </table>
        </div>
    </section>

    <footer class="pos-footer">
        <div class="pos-totals">
            <div class="pos-total">Subtotal <strong id="subtotal-carrito" data-valor="{{ $carrito['subtotal'] ?? 0 }}">{{ $carrito['subtotal_formateado'] ?? '0' }}</strong></div>
            <div class="pos-total">Descuento <strong id="descuento-carrito" data-valor="{{ $carrito['descuento'] ?? 0 }}">{{ $carrito['descuento_formateado'] ?? '0' }}</strong></div>
            <div class="pos-total">Items <strong id="cantidad-items-carrito">{{ $carrito['cantidad_items'] ?? 0 }}</strong></div>
            <div class="pos-total pos-total-total">Total <strong id="total-carrito" data-valor="{{ $carrito['total'] ?? 0 }}">{{ $carrito['total_formateado'] ?? '0' }}</strong></div>
        </div>
        <div class="pos-actions"><button id="confirmar-venta" type="button">Confirmar</button><button id="vaciar-carrito" class="btn-light-action" type="button">Vaciar</button></div>
    </footer>
</div>

<section class="pos-floating-window pos-loader-window" id="ventana-carga-producto" aria-label="Carga de productos">
    <div class="pos-window-titlebar" data-window-handle>
        <strong>Carga de productos</strong>
        <button class="pos-window-close" type="button" data-window-close aria-label="Cerrar">✕</button>
    </div>
    <div class="pos-window-body">
        <div class="pos-loader-fields">
            <div class="pos-window-field pos-window-field-code"><label for="codigo-producto">Código de barras</label><input id="codigo-producto" type="text" inputmode="numeric" autocomplete="off" spellcheck="false"></div>
            <div class="pos-window-field"><label for="cantidad-producto">Cantidad</label><input id="cantidad-producto" type="number" min="0.001" step="0.001" value="1"></div>
            <div class="pos-window-field"><label for="descuento-producto">Descuento %</label><input id="descuento-producto" type="number" min="0" max="100" step="0.01" value="0"></div>
            <div class="pos-window-field"><label for="precio-producto">Precio</label><input id="precio-producto" type="number" min="0" step="{{ $contextoMonetario->decimales() === 0 ? '1' : '0.'.str_repeat('0', $contextoMonetario->decimales() - 1).'1' }}" disabled></div>
            <button id="abrir-buscador-productos" type="button" aria-label="Buscar producto">Buscar</button>
            <button class="btn btn-primary" id="agregar-producto-actual" type="button" aria-label="Agregar producto actual">Agregar</button>
        </div>
    </div>
</section>

<section class="pos-floating-window pos-search-window" id="ventana-buscar-producto" aria-label="Buscar producto" hidden>
    <div class="pos-window-titlebar" data-window-handle>
        <strong>Buscar producto activo</strong>
        <button class="pos-window-close" type="button" data-window-close aria-label="Cerrar">✕</button>
    </div>
    <div class="pos-window-body pos-search-body">
        <div class="pos-search-toolbar">
            <label>Buscar por
                <select id="filtro-producto">
                    <option value="nombre" selected>Descripción o nombre</option>
                    <option value="codigo">Código interno</option>
                    <option value="codigo_barras">Código de barras</option>
                </select>
            </label>
            <label>Buscar
                <input id="buscar-producto-venta" type="search" autocomplete="off" placeholder="Escribí para buscar">
            </label>
        </div>        <div class="pos-search-results">
            <table class="pos-search-table">
                <thead><tr><th><button type="button" data-orden="codigo">Código <span></span></button></th><th><button type="button" data-orden="codigo_barras">Código de barras <span></span></button></th><th><button type="button" data-orden="nombre">Descripción <span>▲</span></button></th><th><button type="button" data-orden="precio">Precio <span></span></button></th><th><button type="button" data-orden="stock">Stock <span></span></button></th></tr></thead>
                <tbody id="sugerencias-productos-venta"><tr><td class="pos-window-status" colspan="5">Escribí para buscar productos activos.</td></tr></tbody>
            </table>
        </div>
    </div>
</section>
<div class="modal fade erp-abm-modal" id="modal-confirmacion-comercial" tabindex="-1" aria-labelledby="modalConfirmacionComercialLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmacionComercialLabel">Confirmación comercial</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="confirmation-grid">
                    <div class="pos-field">
                        <label for="tipo-comprobante">Tipo de comprobante</label>
                        <select id="tipo-comprobante">
                            @foreach (($tiposComprobante ?? []) as $codigoTipo => $tipoComprobante)
                                <option value="{{ $codigoTipo }}" @selected($tipoComprobantePredeterminado === (int) $codigoTipo)>{{ $tipoComprobante['texto'] ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pos-field">
                        <label for="plan-pago">Plan de pago</label>
                        <select id="plan-pago"><option value="CONTADO" @selected($planPagoPredeterminado === 'CONTADO')>Contado</option><option value="CUENTA_CORRIENTE" @selected($planPagoPredeterminado === 'CUENTA_CORRIENTE')>Cuenta corriente</option></select>
                    </div>
                    <div class="pos-field" id="campo-medio-pago">
                        <label for="medio-pago">Forma de pago</label>
                        <select id="medio-pago"><option value="EFECTIVO">Efectivo</option><option value="TARJETA">Tarjeta</option><option value="TRANSFERENCIA">Transferencia</option><option value="QR">QR</option></select>
                    </div>
                </div>
                <div class="pos-card-payment mt-3" id="panel-tarjeta" hidden>
                    <div class="pos-field"><label for="tipo-tarjeta">Tipo de tarjeta</label><select id="tipo-tarjeta"><option value="DEBITO">Débito</option><option value="CREDITO">Crédito</option></select></div>
                    <div class="pos-field" id="campo-cuotas-tarjeta" hidden><label for="cuotas-tarjeta">Cuotas de tarjeta</label><input id="cuotas-tarjeta" type="number" min="1" step="1" value="1"></div>
                </div>
                <div class="pos-account mt-3" id="panel-cuenta-corriente" hidden>
                    <div class="pos-field"><label for="cc-cuotas">Cuotas</label><input id="cc-cuotas" type="number" min="1" max="{{ $cuotasMaximas }}" step="1" value="1"></div>
                    <div class="pos-field"><label for="cc-fecha-inicio">Primer vencimiento</label><input id="cc-fecha-inicio" type="date" value="{{ date('Y-m-d') }}"></div>
                    <div class="pos-field"><label for="cc-tipo-interes">Tipo de interés</label><select id="cc-tipo-interes"><option value="TOTAL" @selected($tipoInteresPredeterminado === 'TOTAL')>Total</option><option value="MENSUAL" @selected($tipoInteresPredeterminado === 'MENSUAL')>Mensual</option></select></div>
                    <div class="pos-field"><label for="cc-interes">Interés (%)</label><input id="cc-interes" type="number" min="0" step="0.01" value="{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimalEntrada((string) $interesPredeterminado) }}"></div>
                    <div class="pos-field"><label for="cc-modalidad-vencimiento">Modalidad de vencimiento</label><select id="cc-modalidad-vencimiento"><option value="INTERVALO">Intervalo</option><option value="DIA_FIJO">Día fijo del mes</option></select></div>
                    <div class="pos-field" id="campo-intervalo-vencimiento"><label for="cc-intervalo-cantidad">Vencimiento cada</label><div class="pos-due-interval"><input id="cc-intervalo-cantidad" type="number" min="1" step="1" value="1"><select id="cc-intervalo-unidad"><option value="DIAS">Días</option><option value="SEMANAS">Semanas</option><option value="MESES" selected>Meses</option></select></div></div>
                    <div class="pos-field" id="campo-dia-fijo" hidden><label for="cc-dia-fijo">Día de vencimiento</label><input id="cc-dia-fijo" type="number" min="1" max="31" step="1" value="1"></div>
                    <div class="pos-field"><label for="cc-observaciones">Observaciones</label><input id="cc-observaciones" type="text" maxlength="1000"></div>
                    <div class="pos-financing-summary">
                        <div class="pos-financing-summary-grid">
                            <p>Importe original<br><strong id="cc-importe-original">{{ $carrito['total_formateado'] ?? '0' }}</strong></p>
                            <p>Importe del interés<br><strong id="cc-importe-interes">{{ $carrito['descuento_formateado'] ?? '0' }}</strong></p>
                            <p>Total financiado<br><strong id="saldo-financiar">{{ $carrito['total_formateado'] ?? '0' }}</strong></p>
                            <p>Cuota estimada<br><strong id="cc-cuota-estimada">{{ $carrito['descuento_formateado'] ?? '0' }}</strong></p>
                        </div>
                        <ul class="pos-installments-preview" id="cc-vista-cuotas"></ul>
                    </div>
                    <p class="pos-financing-error" id="estado-cuenta-corriente" role="alert"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="aceptar-confirmacion-comercial">Aceptar</button>
            </div>
        </div>
    </div>
</div>

<x-impresion-directa />
@endsection
@push('scripts')
<script>
(() => {
'use strict';
const $=id=>document.getElementById(id), token=document.querySelector('meta[name="csrf-token"]').content;
const cliente=$('buscar-cliente'),idCliente=$('id-cliente'),clientes=$('sugerencias-clientes'),codigo=$('codigo-producto'),cantidad=$('cantidad-producto'),descuento=$('descuento-producto'),precio=$('precio-producto'),abrirBuscar=$('abrir-buscador-productos'),abrirCarga=$('abrir-carga-producto'),botonAgregar=$('agregar-producto-actual'),lista=$('lista-precio-venta'),planPago=$('plan-pago'),medioPago=$('medio-pago'),campoMedioPago=$('campo-medio-pago'),panelTarjeta=$('panel-tarjeta'),tipoTarjeta=$('tipo-tarjeta'),campoCuotasTarjeta=$('campo-cuotas-tarjeta'),cuotasTarjeta=$('cuotas-tarjeta'),panelCuenta=$('panel-cuenta-corriente'),ccCuotas=$('cc-cuotas'),ccFechaInicio=$('cc-fecha-inicio'),ccTipoInteres=$('cc-tipo-interes'),ccInteres=$('cc-interes'),ccObservaciones=$('cc-observaciones'),saldo=$('saldo-financiar'),estadoCuenta=$('estado-cuenta-corriente'),items=$('items-carrito'),subtotal=$('subtotal-carrito'),descuentoTotal=$('descuento-carrito'),total=$('total-carrito'),cantidadItems=$('cantidad-items-carrito'),mensaje=$('mensaje-venta'),vaciar=$('vaciar-carrito'),confirmar=$('confirmar-venta');
const buscador=$('buscar-producto-venta'),campoFiltro=$('filtro-producto'),tablaBusqueda=$('sugerencias-productos-venta'),tipoComprobante=$('tipo-comprobante');
const modalConfirmacionElemento=$('modal-confirmacion-comercial'),modalConfirmacion=bootstrap.Modal.getOrCreateInstance(modalConfirmacionElemento),aceptarConfirmacion=$('aceptar-confirmacion-comercial');
const ocultarConfirmacion=()=>new Promise(resolve=>{modalConfirmacionElemento.addEventListener('hidden.bs.modal',resolve,{once:true});modalConfirmacion.hide()});
const ccModalidad=$('cc-modalidad-vencimiento'),campoIntervalo=$('campo-intervalo-vencimiento'),ccIntervaloCantidad=$('cc-intervalo-cantidad'),ccIntervaloUnidad=$('cc-intervalo-unidad'),campoDiaFijo=$('campo-dia-fijo'),ccDiaFijo=$('cc-dia-fijo'),ccImporteOriginal=$('cc-importe-original'),ccImporteInteres=$('cc-importe-interes'),ccCuotaEstimada=$('cc-cuota-estimada'),ccVistaCuotas=$('cc-vista-cuotas');
const KEY_LISTA='ventas.pos.lista-precio',KEY_PLAN='ventas.pos.plan-pago',KEY_MEDIO='ventas.pos.medio-pago'; let z=1080,esperaCliente,esperaBuscar,productos=[],seleccion=0,pendiente=null,productoActual=null,procesando=false,procesandoConfirmacion=false,confirmacionFinalizada=false,ordenActual={campo:'nombre',direccion:'asc'};
const leer=(k,d=null)=>{try{const v=localStorage.getItem(k);return v===null?d:JSON.parse(v)}catch{return d}},guardar=(k,v)=>{try{localStorage.setItem(k,JSON.stringify(v))}catch{}},limitar=(v,a,b)=>Math.min(Math.max(v,a),Math.max(a,b));
const crearVentanaFlotante=(el,key,opt)=>{
 const minW=opt.minW||280,minH=opt.minH||120;
 ['n','ne','e','se','s','sw','w','nw'].forEach(edge=>{const h=document.createElement('i');h.className='pos-window-resize';h.dataset.edge=edge;el.appendChild(h)});
 const estadoActual=()=>leer(key,{}),numero=(valor,alternativa)=>Number.isFinite(Number(valor))?Number(valor):alternativa;
 const corregirFueraPantalla=(x,y,w,h)=>{let nx=x,ny=y;if(x+w<0||x>innerWidth)nx=limitar(x,8,innerWidth-w-8);if(y+h<0||y>innerHeight)ny=limitar(y,8,innerHeight-h-8);return{x:nx,y:ny}};
 const restaurarGeometria=()=>{const estado=estadoActual(),w=limitar(numero(estado.width,opt.width),minW,innerWidth-16),h=limitar(numero(estado.height,opt.height),minH,innerHeight-16),pos=corregirFueraPantalla(numero(estado.x,opt.x(w)),numero(estado.y,opt.y(h)),w,h);Object.assign(el.style,{width:w+'px',height:h+'px',left:pos.x+'px',top:pos.y+'px'})};
 restaurarGeometria();el.hidden=!(estadoActual().open??opt.open);
 const geometria=()=>({x:Math.round(el.offsetLeft),y:Math.round(el.offsetTop),width:Math.round(el.offsetWidth),height:Math.round(el.offsetHeight)});
 const salvarGeometria=()=>guardar(key,{...estadoActual(),...geometria()});
 const salvar=()=>guardar(key,{...geometria(),open:!el.hidden});
 const frente=()=>el.style.zIndex=String(++z),abrir=()=>{restaurarGeometria();el.hidden=false;frente();salvar()},cerrar=()=>{salvarGeometria();el.hidden=true;guardar(key,{...estadoActual(),open:false})},ocultarTemporal=()=>{salvarGeometria();el.hidden=true},alternar=()=>el.hidden?abrir():cerrar();
 el.querySelectorAll('[data-window-close]').forEach(b=>b.addEventListener('click',cerrar)); el.addEventListener('pointerdown',frente);
 const iniciar=(ev,tipo)=>{if(tipo==='move'&&ev.target.closest('button,input,select'))return;ev.preventDefault();frente();const sx=ev.clientX,sy=ev.clientY,r=el.getBoundingClientRect(),edge=tipo==='move'?'':tipo;document.body.style.userSelect='none';
  const mover=e=>{let x=r.left,y=r.top,w=r.width,h=r.height,dx=e.clientX-sx,dy=e.clientY-sy;if(tipo==='move'){x+=dx;y+=dy}else{if(edge.includes('e'))w+=dx;if(edge.includes('s'))h+=dy;if(edge.includes('w')){w-=dx;x+=dx}if(edge.includes('n')){h-=dy;y+=dy}if(w<minW){if(edge.includes('w'))x-=minW-w;w=minW}if(h<minH){if(edge.includes('n'))y-=minH-h;h=minH}w=Math.min(w,innerWidth-16);h=Math.min(h,innerHeight-16)}x=limitar(x,8,innerWidth-w-8);y=limitar(y,8,innerHeight-h-8);Object.assign(el.style,{left:x+'px',top:y+'px',width:w+'px',height:h+'px'})};
  const fin=()=>{document.removeEventListener('pointermove',mover);document.removeEventListener('pointerup',fin);document.removeEventListener('pointercancel',fin);document.body.style.userSelect='';requestAnimationFrame(salvarGeometria)};document.addEventListener('pointermove',mover);document.addEventListener('pointerup',fin);document.addEventListener('pointercancel',fin)};
 el.querySelector('[data-window-handle]').addEventListener('pointerdown',e=>iniciar(e,'move'));el.querySelectorAll('.pos-window-resize').forEach(h=>h.addEventListener('pointerdown',e=>iniciar(e,h.dataset.edge)));
 addEventListener('resize',()=>{if(!el.hidden){restaurarGeometria();salvarGeometria()}});
 return{abrir,cerrar,ocultarTemporal,alternar,estaAbierta:()=>!el.hidden,frente,salvar,salvarGeometria};
};
const winCarga=crearVentanaFlotante($('ventana-carga-producto'),'ventas.pos.ventana-carga.v2',{width:600,height:220,minW:320,minH:135,open:true,x:w=>innerWidth-w-20,y:()=>70});
const winBuscar=crearVentanaFlotante($('ventana-buscar-producto'),'ventas.pos.ventana-busqueda.v2',{width:900,height:520,minW:520,minH:280,open:false,x:w=>Math.round((innerWidth-w)/2),y:()=>60});
const api=async(url,opt={})=>{const r=await fetch(url,{headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},...opt}),d=await r.json();d.http_ok=r.ok;return d};
let contextoAudio=null,claveSeleccionada=null,carritoActual=[],mutandoCarrito=false;
const habilitarAudio=()=>{try{const Audio=window.AudioContext||window.webkitAudioContext;if(Audio){contextoAudio??=new Audio();if(contextoAudio.state==='suspended')contextoAudio.resume().catch(()=>{})}}catch{}};
document.addEventListener('pointerdown',habilitarAudio,{passive:true});

const sonarError=async()=>{try{if(contextoAudio?.state==='suspended')await contextoAudio.resume();if(contextoAudio?.state==='running'){const tono=contextoAudio.createOscillator(),volumen=contextoAudio.createGain(),inicio=contextoAudio.currentTime;tono.type='sine';tono.frequency.setValueAtTime(440,inicio);tono.frequency.exponentialRampToValueAtTime(330,inicio+.12);volumen.gain.setValueAtTime(0,inicio);volumen.gain.linearRampToValueAtTime(.035,inicio+.015);volumen.gain.linearRampToValueAtTime(0,inicio+.14);tono.connect(volumen);volumen.connect(contextoAudio.destination);tono.onended=()=>{tono.disconnect();volumen.disconnect()};tono.start(inicio);tono.stop(inicio+.15)}}catch{}};
const mostrar=(t,error=false)=>{mensaje.textContent=error?'':(t||'');mensaje.className='pos-message '+(error?'text-danger':'text-success');if(error&&t){window.mostrarAlertaGlobal(t,'error',{autoOcultar:false});sonarError()}};
const seleccionarFila=(clave,desplazar=false)=>{
 claveSeleccionada=clave??null;
 items.querySelectorAll('tr[data-clave-detalle]').forEach(fila=>{const activa=fila.dataset.claveDetalle===claveSeleccionada;fila.classList.toggle('is-selected',activa);fila.setAttribute('aria-selected',String(activa));if(activa&&desplazar){const contenedor=items.closest('.pos-table-scroll')||items.parentElement.parentElement,limites=contenedor.getBoundingClientRect(),rect=fila.getBoundingClientRect(),superior=limites.top+(items.parentElement.tHead?.getBoundingClientRect().height||0);if(rect.top<superior)contenedor.scrollTop+=rect.top-superior;else if(rect.bottom>limites.bottom)contenedor.scrollTop+=rect.bottom-limites.bottom}});
};
const mutarCarrito=async accion=>{if(mutandoCarrito)return;mutandoCarrito=true;try{await accion()}catch(e){mostrar(e.message||'No se pudo actualizar el carrito.',true)}finally{mutandoCarrito=false}};
const quitarItem=clave=>mutarCarrito(async()=>{
 const indice=carritoActual.findIndex(item=>item.clave_detalle===clave),item=carritoActual[indice];if(!item)return;
 const siguiente=carritoActual[indice+1]?.clave_detalle??carritoActual[indice-1]?.clave_detalle??null;
 const p=await api('{{ url('/ventas/carrito') }}/'+item.idx,{method:'DELETE'});
 if(p.http_ok&&!p.error&&claveSeleccionada===clave)claveSeleccionada=siguiente;
 resultado(p);
});
const imprimirDirecto=window.imprimirComprobanteDirecto;
const advertir=(t='')=>{if(t)window.mostrarAlertaGlobal(t,'advertencia',{autoOcultar:false});else window.ocultarAlertaGlobal()};
const limpiarEstadoValidacion=()=>{window.ocultarAlertaGlobal();mensaje.textContent='';mensaje.className='pos-message'};
const limpiarProductoActual=()=>{pendiente=null;productoActual=null;precio.value='';precio.disabled=true;limpiarEstadoValidacion()};
const predeterminados={clienteId:@json($clientePredeterminadoId > 0 ? $clientePredeterminadoId : 1),clienteNombre:@json($clientePredeterminadoNombre),lista:@json((string) $listaPredeterminadaId),plan:@json($planPagoPredeterminado),medio:@json($medioPagoPredeterminado),comprobante:@json((string) $tipoComprobantePredeterminado)};
const contextoMoneda={id:@json($contextoMonetario->monedaId()),codigo:@json($contextoMonetario->codigo()),simbolo:@json($contextoMonetario->simbolo()),decimales:@json($contextoMonetario->decimales()),separadorDecimal:@json($contextoMonetario->separadorDecimal()),separadorMiles:@json($contextoMonetario->separadorMiles()),posicionSimbolo:@json($contextoMonetario->posicionSimbolo())};
const redondear=valor=>{const factor=10**contextoMoneda.decimales;return Math.round((Number(valor)+Number.EPSILON)*factor)/factor};
const formatearMoneda=valor=>{const numero=redondear(Number(valor)||0),negativo=numero<0,partes=Math.abs(numero).toFixed(contextoMoneda.decimales).split('.'),entero=partes[0].replace(/\B(?=(\d{3})+(?!\d))/g,contextoMoneda.separadorMiles),decimales=partes[1]?contextoMoneda.separadorDecimal+partes[1]:'',texto=(negativo?'-':'')+entero+decimales;return contextoMoneda.posicionSimbolo==='despues'?(texto+' '+contextoMoneda.simbolo).trim():(contextoMoneda.simbolo+' '+texto).trim()};
const fechaDesdeIso=valor=>{const partes=String(valor||'').split('-').map(Number);let fecha=null;if(partes.length===3&&partes.every(Number.isInteger)){const candidata=new Date(partes[0],partes[1]-1,partes[2]);if(candidata.getFullYear()===partes[0]&&candidata.getMonth()===partes[1]-1&&candidata.getDate()===partes[2])fecha=candidata}return fecha};
const fechaVisible=fecha=>[String(fecha.getDate()).padStart(2,'0'),String(fecha.getMonth()+1).padStart(2,'0'),fecha.getFullYear()].join('/');
const fechaMensual=(inicio,meses,dia)=>{const fecha=new Date(inicio.getFullYear(),inicio.getMonth()+meses,1),ultimoDia=new Date(fecha.getFullYear(),fecha.getMonth()+1,0).getDate();fecha.setDate(Math.min(Math.max(1,dia),ultimoDia));return fecha};
const vencimientoCuota=(inicio,indice,modalidad,intervalo,unidad,diaFijo)=>{let fecha=new Date(inicio.getFullYear(),inicio.getMonth(),inicio.getDate());if(indice>0&&modalidad==='DIA_FIJO')fecha=fechaMensual(inicio,indice,diaFijo);else if(indice>0&&unidad==='DIAS')fecha.setDate(fecha.getDate()+(indice*intervalo));else if(indice>0&&unidad==='SEMANAS')fecha.setDate(fecha.getDate()+(indice*intervalo*7));else if(indice>0)fecha=fechaMensual(inicio,indice*intervalo,inicio.getDate());return fecha};
const calcularFinanciacionVista=()=>{
 const capital=redondear(Math.max(0,Number(total.dataset.valor||0))),cantidad=Number(ccCuotas.value),porcentaje=Number(ccInteres.value),inicio=fechaDesdeIso(ccFechaInicio.value),intervalo=Number(ccIntervaloCantidad.value),diaFijo=Number(ccDiaFijo.value),modalidad=ccModalidad.value,unidad=ccIntervaloUnidad.value;let error='';
 campoIntervalo.hidden=modalidad!=='INTERVALO';campoDiaFijo.hidden=modalidad!=='DIA_FIJO';ccImporteOriginal.textContent=formatearMoneda(capital);ccVistaCuotas.replaceChildren();
 if(!Number.isInteger(cantidad)||cantidad<1)error='La cantidad de cuotas debe ser mayor o igual a 1.';else if(cantidad>Number(ccCuotas.max||cantidad))error='La cantidad de cuotas supera el máximo permitido.';else if(!Number.isFinite(porcentaje)||porcentaje<0)error='El porcentaje de interés no puede ser negativo.';else if(inicio===null)error='Ingresá el primer vencimiento.';else if(modalidad==='INTERVALO'&&(!Number.isInteger(intervalo)||intervalo<1))error='El intervalo entre vencimientos debe ser mayor o igual a 1.';else if(modalidad==='INTERVALO'&&!['DIAS','SEMANAS','MESES'].includes(unidad))error='Seleccioná una unidad de vencimiento válida.';else if(modalidad==='DIA_FIJO'&&(!Number.isInteger(diaFijo)||diaFijo<1||diaFijo>31))error='El día fijo debe estar entre 1 y 31.';
 const periodos=ccTipoInteres.value==='MENSUAL'&&Number.isInteger(cantidad)&&cantidad>0?cantidad:1,importeInteres=error?0:redondear(capital*(porcentaje/100)*periodos),totalFinanciado=redondear(capital+importeInteres),montoBase=!error?redondear(totalFinanciado/cantidad):0,cuotas=[];let acumulado=0;
 if(!error){for(let numero=1;numero<=cantidad;numero++){const monto=numero===cantidad?redondear(totalFinanciado-acumulado):montoBase,vencimiento=vencimientoCuota(inicio,numero-1,modalidad,intervalo,unidad,diaFijo);acumulado=redondear(acumulado+monto);cuotas.push({numero,monto,vencimiento})}if(totalFinanciado<capital)error='El total financiado no puede ser menor al importe original.';else if(Math.abs(acumulado-totalFinanciado)>.001)error='La suma de las cuotas no coincide con el total financiado.'}
 ccImporteInteres.textContent=formatearMoneda(importeInteres);saldo.textContent=formatearMoneda(totalFinanciado);ccCuotaEstimada.textContent=formatearMoneda(cuotas[0]?.monto||0);cuotas.forEach(cuota=>{const item=document.createElement('li');item.textContent='Cuota '+cuota.numero+' — '+fechaVisible(cuota.vencimiento)+' — '+formatearMoneda(cuota.monto);ccVistaCuotas.append(item)});estadoCuenta.textContent=error;aceptarConfirmacion.disabled=planPago.value==='CUENTA_CORRIENTE'&&error!=='';return{capital,importeInteres,totalFinanciado,cuotas,error};
};
const actualizarCondiciones=t=>{const cc=planPago.value==='CUENTA_CORRIENTE',tarjeta=!cc&&medioPago.value==='TARJETA',credito=tarjeta&&tipoTarjeta.value==='CREDITO';panelCuenta.hidden=!cc;campoMedioPago.hidden=cc;panelTarjeta.hidden=!tarjeta;campoCuotasTarjeta.hidden=!credito;if(cc)calcularFinanciacionVista();else{saldo.textContent=formatearMoneda(Math.max(0,parseFloat(t||0)));estadoCuenta.textContent='';aceptarConfirmacion.disabled=false}};
const renderCarrito=p=>{carritoActual=p.items||[];if(!carritoActual.some(i=>i.clave_detalle===claveSeleccionada))claveSeleccionada=null;items.innerHTML='';subtotal.dataset.valor=p.subtotal||'0';subtotal.textContent=p.subtotal_formateado||formatearMoneda(p.subtotal||0);descuentoTotal.dataset.valor=p.descuento||'0';descuentoTotal.textContent=p.descuento_formateado||formatearMoneda(p.descuento||0);total.dataset.valor=p.total||'0';total.textContent=p.total_formateado||formatearMoneda(p.total||0);cantidadItems.textContent=p.cantidad_items||0;actualizarCondiciones(p.total||0);const xs=p.items||[];if(!xs.length){items.innerHTML='<tr><td class="pos-empty" colspan="6">Todavía no hay productos en la venta.</td></tr>';return}xs.forEach(i=>{const tr=document.createElement('tr'),q=document.createElement('input'),b=document.createElement('button');tr.dataset.claveDetalle=i.clave_detalle;tr.addEventListener('click',()=>seleccionarFila(i.clave_detalle));q.type='number';q.min='.001';q.step='.001';q.value=window.sistemaPresentacionVisual.decimalEntrada(i.cantidad||1);q.ariaLabel='Cantidad de '+(i.nombre||'producto');q.addEventListener('change',()=>actualizarItem(i.idx||0,q.value,i.precio_unit||0,i.descuento||0));b.type='button';b.className='btn btn-sm btn-outline-danger';b.textContent='Quitar';b.addEventListener('click',()=>quitarItem(i.clave_detalle));tr.innerHTML='<td></td><td></td><td></td><td></td><td></td><td></td>';tr.children[0].append(q);tr.children[1].textContent=i.nombre||'';tr.children[2].textContent=i.precio_unit_formateado||formatearMoneda(i.precio_unit||0);tr.children[3].textContent=window.sistemaPresentacionVisual.decimal(i.descuento||0)+' %';tr.children[4].textContent=i.subtotal_formateado||formatearMoneda(i.subtotal||0);tr.children[5].append(b);items.append(tr)});seleccionarFila(claveSeleccionada)};
const resultado=p=>{mostrar(p.error||p.mensaje||p.message||(p.http_ok===false?'No se pudo completar la operación.':''),p.http_ok===false||!!p.error);if(Array.isArray(p.items))renderCarrito(p)};
const agregar=async(prod,cod='',manual=null)=>{const body={id_producto:prod.id||0,cantidad:cantidad.value||1,descuento:descuento.value||0,buscar_producto:cod,id_lista_precio:lista.value||0};if(manual!==null){body.precio_manual_raw=String(manual);body.precio_manual=String(manual)}const clavesAnteriores=new Set(carritoActual.map(i=>i.clave_detalle));const p=await api('{{ url('/ventas/carrito') }}',{method:'POST',body:JSON.stringify(body)}),errorPrecio=p.error&&/precio/i.test(p.error);if(p.http_ok&&!p.error){const agregado=p.items?.find(i=>!clavesAnteriores.has(i.clave_detalle)&&String(i.id_producto)===String(prod.id))||p.items?.find(i=>String(i.id_producto)===String(prod.id));if(agregado)claveSeleccionada=agregado.clave_detalle}resultado(p);if(errorPrecio){pendiente=prod;productoActual=prod;winCarga.abrir();advertir('Este producto no tiene precio en la lista seleccionada. Ingrese un precio manual para continuar.');precio.disabled=false;precio.focus()}return p.http_ok===true&&!p.error};
const actualizarItem=(idx,cantidad,precio_unit,descuento)=>mutarCarrito(async()=>resultado(await api('{{ url('/ventas/carrito') }}',{method:'PUT',body:JSON.stringify({idx,cantidad,precio_unit,descuento})})));
const limpiarCarga=()=>{codigo.value='';cantidad.value='1';descuento.value='0';limpiarProductoActual()};
const productosActivos=x=>(Array.isArray(x)?x:[]).filter(p=>p.activo!==false);
const buscarApi=async(q='')=>{const p=await api('{{ url('/ventas/productos') }}?q='+encodeURIComponent(q.trim())+'&id_lista_precio='+encodeURIComponent(lista.value||0));if(p.http_ok===false||p.error)throw new Error(p.error||p.message||'No fue posible buscar productos.');return productosActivos(p)};
const normalizar=p=>({...p,codigo:p.codigo??p.id??'',codigo_barras:p.codigo_barras??p.barcode??'',nombre:p.nombre??p.descripcion??'',precio:String(p.precio||'0'),stock:Number(p.stock||0)});
const validarCarga=()=>{const valorCantidad=Number(cantidad.value),valorDescuento=Number(descuento.value),requierePrecio=pendiente!==null,valorPrecio=Number(precio.value);let error='';if(!productoActual)error='Seleccioná o ingresá un producto activo antes de agregar.';else if(productoActual.activo===false)error='El producto seleccionado no está activo.';else if(!Number.isFinite(valorCantidad)||valorCantidad<=0)error='Ingresá una cantidad válida mayor que cero.';else if(!Number.isFinite(valorDescuento)||valorDescuento<0||valorDescuento>100)error='Ingresá un descuento entre 0 y 100.';else if(requierePrecio&&(precio.value.trim()===''||!Number.isFinite(valorPrecio)||valorPrecio<0))error='Ingresá un precio válido mayor o igual a cero.';if(error)mostrar(error,true);return error?null:{manual:requierePrecio?precio.value.trim():null}};
const agregarProductoActual=async()=>{if(!productoActual){if(codigo.value.trim()==='')mostrar('Seleccioná o ingresá un producto activo antes de agregar.',true);else await procesarCodigo()}else await mutarCarrito(async()=>{const datos=validarCarga();if(datos){const ok=await agregar(productoActual,productoActual.codigo_barras||codigo.value.trim(),datos.manual);if(ok){limpiarCarga();codigo.focus()}}});};
const preparar=async(p,desdeBusqueda=true)=>{limpiarProductoActual();p=normalizar(p);productoActual=p;if(desdeBusqueda)cantidad.value='1';winCarga.abrir();winBuscar.cerrar();codigo.value=p.codigo_barras||String(p.codigo||'');if(p.sin_precio===true){pendiente=p;precio.disabled=false;precio.value='';advertir('Este producto no tiene precio en la lista seleccionada. Ingrese un precio manual para continuar.');precio.focus()}else{pendiente=null;precio.value=window.sistemaPresentacionVisual.decimalEntrada(p.precio);precio.disabled=true;advertir();if(!desdeBusqueda)await agregarProductoActual()}if(desdeBusqueda){cantidad.focus();cantidad.select()}};
const valorFiltro=p=>{const f=campoFiltro.value;if(f==='codigo')return String(p.codigo||p.id||'');if(f==='codigo_barras')return String(p.codigo_barras||'');return String(p.nombre||'')};
const comparar=(a,b)=>{const campo=ordenActual.campo,d=ordenActual.direccion==='desc'?-1:1;if(campo==='precio'||campo==='stock')return (Number(a[campo]||0)-Number(b[campo]||0))*d;return String(a[campo]||'').localeCompare(String(b[campo]||''),'es',{numeric:true,sensitivity:'base'})*d};
const actualizarIndicadoresOrden=()=>{document.querySelectorAll('[data-orden]').forEach(b=>{const activo=b.dataset.orden===ordenActual.campo;b.querySelector('span').textContent=activo?(ordenActual.direccion==='asc'?'▲':'▼'):''})};
const ordenarProductos=xs=>[...xs].sort(comparar);
const marcar=i=>{const filas=[...tablaBusqueda.querySelectorAll('.pos-product-row')];if(!filas.length)return;seleccion=limitar(i,0,filas.length-1);filas.forEach((f,j)=>f.classList.toggle('is-selected',j===seleccion));filas[seleccion].scrollIntoView({block:'nearest'})};
const estadoVacio=()=>buscador.value.trim()===''?'No hay productos activos disponibles.':'No se encontraron productos con esa búsqueda.';
const renderBusqueda=()=>{const q=buscador.value.trim().toLocaleLowerCase('es'),vistos=ordenarProductos(productos.filter(p=>valorFiltro(p).toLocaleLowerCase('es').includes(q)));tablaBusqueda.innerHTML='';seleccion=0;if(!vistos.length){tablaBusqueda.innerHTML='<tr><td class="pos-window-status" colspan="5">'+estadoVacio()+'</td></tr>';actualizarIndicadoresOrden();return}vistos.forEach((p,i)=>{const tr=document.createElement('tr');tr.className='pos-product-row';tr.tabIndex=0;tr.innerHTML='<td></td><td></td><td></td><td></td><td></td>';tr.children[0].textContent=p.codigo||p.id||'';tr.children[1].textContent=p.codigo_barras||'';tr.children[2].textContent=p.nombre||'';tr.children[3].textContent=p.sin_precio?'Sin precio':(p.precio_texto||p.precio);tr.children[4].textContent=String(p.stock??0);tr.addEventListener('click',()=>marcar(i));tr.addEventListener('dblclick',()=>preparar(p));tr.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();preparar(p)}});tablaBusqueda.append(tr)});actualizarIndicadoresOrden();marcar(0)};
const cargarBusqueda=async()=>{tablaBusqueda.innerHTML='<tr><td class="pos-window-status" colspan="5">Buscando productos activos…</td></tr>';try{productos=(await buscarApi('')).map(normalizar);renderBusqueda()}catch(e){mostrar(e.message||'No fue posible cargar los productos.',true);tablaBusqueda.innerHTML='<tr><td class="pos-window-status text-danger" colspan="5">No fue posible cargar los productos. Revise la conexión o el registro del sistema.</td></tr>'}};
document.querySelectorAll('[data-orden]').forEach(b=>b.addEventListener('click',()=>{const campo=b.dataset.orden;if(ordenActual.campo!==campo)ordenActual={campo,direccion:'asc'};else if(ordenActual.direccion==='asc')ordenActual.direccion='desc';else ordenActual={campo:'nombre',direccion:'asc'};renderBusqueda()}));const abrirBusqueda=()=>{clearTimeout(timerLector);winBuscar.abrir();buscador.focus();buscador.select();cargarBusqueda()};
const procesarCodigo=async entrada=>{if(procesando)return;entrada=(entrada??codigo.value).trim();if(!entrada)return;let cod=entrada,q=Number(cantidad.value||'1'),m=entrada.match(/^([1-9][0-9]*)\*([0-9]+)$/);if(m){q=parseInt(m[1],10);cod=m[2]}else if(!/^[0-9]+$/.test(entrada)){mostrar('Usá un código numérico o el formato cantidad*código.',true);return}procesando=true;cantidad.value=String(q);try{const ps=await buscarApi(cod),p=ps.map(normalizar).find(x=>String(x.codigo_barras)===cod||String(x.codigo)===cod||String(x.id)===cod);if(!p){mostrar('No se encontró un producto activo con el código '+cod+'.',true);return}await preparar(p,false)}catch(e){mostrar(e.message||'No se pudo agregar el producto.',true)}finally{procesando=false}};
precio.addEventListener('input',limpiarEstadoValidacion);
[cantidad,descuento].forEach(campo=>campo.addEventListener('input',limpiarEstadoValidacion));
let timerLector=0,ultima=0,pulsos=0,rapido=true;
const manejarEnterCarga=e=>{if(e.key==='Enter'&&(e.target!==cantidad||productoActual)){e.preventDefault();e.stopPropagation();clearTimeout(timerLector);if(!e.repeat)agregarProductoActual()}};
[codigo,cantidad,descuento,precio].forEach(campo=>campo.addEventListener('keydown',manejarEnterCarga));
botonAgregar.addEventListener('click',agregarProductoActual);
codigo.addEventListener('keydown',e=>{if(e.key==='Tab'&&!e.shiftKey&&!e.ctrlKey&&!e.altKey&&!e.metaKey&&document.activeElement===codigo&&codigo.value.trim()===''){e.preventDefault();abrirBusqueda();return}if(e.key!=='Enter'){if(e.key.length===1&&/^[0-9*]$/.test(e.key)){const ahora=performance.now();if(codigo.value===''||(codigo.selectionStart===0&&codigo.selectionEnd===codigo.value.length)){pulsos=1;rapido=true}else{pulsos++;if(ultima&&ahora-ultima>35)rapido=false}ultima=ahora}else if(e.key==='Backspace'||e.key==='Delete')rapido=false}});
codigo.addEventListener('input',()=>{if(productoActual||pendiente)limpiarProductoActual();else limpiarEstadoValidacion();clearTimeout(timerLector);const v=codigo.value.trim(),c=v.includes('*')?v.split('*').pop():v;if(rapido&&pulsos>=6&&c.length>=5&&/^([1-9][0-9]*\*)?[0-9]+$/.test(v))timerLector=setTimeout(()=>procesarCodigo(),65)});
let bufferGlobal='',ultimaGlobal=0,timerGlobal=0;
document.addEventListener('keydown',e=>{habilitarAudio();if(e.key==='Escape'){e.preventDefault();if(winBuscar.estaAbierta())winBuscar.cerrar();else if(winCarga.estaAbierta()){limpiarProductoActual();winCarga.cerrar()}else winCarga.abrir();return}if(e.key==='F2'){e.preventDefault();abrirBusqueda();return}const t=e.target,editable=t instanceof HTMLInputElement||t instanceof HTMLTextAreaElement||t instanceof HTMLSelectElement||t?.isContentEditable||!!t?.closest('[role=textbox],[role=combobox],[role=spinbutton]');if(editable||e.ctrlKey||e.altKey||e.metaKey)return;if(!winBuscar.estaAbierta()&&!modalConfirmacionElemento.classList.contains('show')&&['ArrowUp','ArrowDown','Delete'].includes(e.key)){if(carritoActual.length){if(e.key==='Delete'){if(claveSeleccionada){e.preventDefault();if(!e.repeat)quitarItem(claveSeleccionada)}}else{e.preventDefault();const indice=carritoActual.findIndex(i=>i.clave_detalle===claveSeleccionada),destino=indice<0?(e.key==='ArrowDown'?0:carritoActual.length-1):limitar(indice+(e.key==='ArrowDown'?1:-1),0,carritoActual.length-1);seleccionarFila(carritoActual[destino].clave_detalle,true)}}return}if(e.key.length===1&&/^[0-9*]$/.test(e.key)){const ahora=performance.now();if(!ultimaGlobal||ahora-ultimaGlobal>120)bufferGlobal='';bufferGlobal+=e.key;ultimaGlobal=ahora;clearTimeout(timerGlobal);const c=bufferGlobal.includes('*')?bufferGlobal.split('*').pop():bufferGlobal;if(c.length>=5)timerGlobal=setTimeout(()=>{const v=bufferGlobal;bufferGlobal='';winCarga.abrir();codigo.value=v;procesarCodigo(v)},65)}},true);
cliente.addEventListener('input',()=>{clearTimeout(esperaCliente);esperaCliente=setTimeout(async()=>{const q=cliente.value.trim();clientes.innerHTML='';if(!q)return;(await api('{{ url('/ventas/clientes') }}?q='+encodeURIComponent(q))).forEach(c=>{const li=document.createElement('li'),b=document.createElement('button');b.type='button';b.textContent=[c.nombre,c.documento_visible||c.documento,c.telefono].filter(Boolean).join(' ');b.addEventListener('click',()=>{idCliente.value=c.id||1;cliente.value=c.nombre||'';clientes.innerHTML=''});li.append(b);clientes.append(li)})},250)});
buscador.addEventListener('input',()=>{clearTimeout(esperaBuscar);esperaBuscar=setTimeout(async()=>{try{productos=(await buscarApi(buscador.value)).map(normalizar);renderBusqueda()}catch(e){mostrar(e.message||'No fue posible cargar los productos.',true);tablaBusqueda.innerHTML='<tr><td class="pos-window-status text-danger" colspan="5">No fue posible cargar los productos. Revise la conexión o el registro del sistema.</td></tr>'}},180)});campoFiltro.addEventListener('change',()=>{buscador.value='';cargarBusqueda()});
buscador.addEventListener('keydown',e=>{if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();marcar(seleccion+(e.key==='ArrowDown'?1:-1))}else if(e.key==='Enter'){e.preventDefault();const filas=[...tablaBusqueda.querySelectorAll('.pos-product-row')],fila=filas[seleccion]||filas[0];fila?.dispatchEvent(new MouseEvent('dblclick'))}});
abrirBuscar.addEventListener('click',abrirBusqueda);
abrirCarga.addEventListener('click',()=>{winCarga.abrir();setTimeout(()=>codigo.focus(),0)});
document.getElementById('ventana-carga-producto').querySelector('[data-window-close]').addEventListener('click',limpiarProductoActual);
lista.addEventListener('change',()=>{guardar(KEY_LISTA,lista.value);if(winBuscar.estaAbierta())cargarBusqueda();limpiarProductoActual()});
planPago.addEventListener('change',()=>{guardar(KEY_PLAN,planPago.value);actualizarCondiciones(total.dataset.valor||0)});medioPago.addEventListener('change',()=>{guardar(KEY_MEDIO,medioPago.value);actualizarCondiciones(total.dataset.valor||0)});tipoTarjeta.addEventListener('change',()=>actualizarCondiciones(total.dataset.valor||0));
[ccCuotas,ccFechaInicio,ccInteres,ccIntervaloCantidad,ccDiaFijo].forEach(campo=>campo.addEventListener('input',()=>actualizarCondiciones(total.dataset.valor||0)));
[ccTipoInteres,ccModalidad,ccIntervaloUnidad].forEach(campo=>campo.addEventListener('change',()=>actualizarCondiciones(total.dataset.valor||0)));
vaciar.addEventListener('click',()=>mutarCarrito(async()=>{resultado(await api('{{ url('/ventas/carrito') }}',{method:'DELETE'}));codigo.focus()}));
const reiniciarPos=async()=>{const p=await api('{{ url('/ventas/carrito') }}',{method:'DELETE'});renderCarrito(p);limpiarCarga();cliente.value=predeterminados.clienteNombre;idCliente.value=predeterminados.clienteId;lista.value=predeterminados.lista;planPago.value=predeterminados.plan;medioPago.value=predeterminados.medio;tipoComprobante.value=predeterminados.comprobante;tipoTarjeta.value='DEBITO';cuotasTarjeta.value='1';ccCuotas.value='1';ccModalidad.value='INTERVALO';ccIntervaloCantidad.value='1';ccIntervaloUnidad.value='MESES';ccDiaFijo.value='1';ccObservaciones.value='';buscador.value='';productos=[];seleccion=0;ordenActual={campo:'nombre',direccion:'asc'};tablaBusqueda.innerHTML='<tr><td class="pos-window-status" colspan="5">No hay productos activos disponibles.</td></tr>';mostrar('');actualizarCondiciones(0);codigo.focus()};
confirmar.addEventListener('click',()=>{if(Number(cantidadItems.textContent||0)<=0){mostrar('Agregá al menos un producto antes de confirmar.',true)}else{actualizarCondiciones(total.dataset.valor||0);confirmacionFinalizada=false;winCarga.salvarGeometria();winCarga.ocultarTemporal();if(winBuscar.estaAbierta())winBuscar.ocultarTemporal();modalConfirmacion.show()}});
modalConfirmacionElemento.addEventListener('hidden.bs.modal',()=>{if(!confirmacionFinalizada){winCarga.abrir();setTimeout(()=>codigo.focus(),0)}confirmacionFinalizada=false});
aceptarConfirmacion.addEventListener('click',async()=>{if(!procesandoConfirmacion){procesandoConfirmacion=true;aceptarConfirmacion.disabled=true;const textoAceptar=aceptarConfirmacion.textContent;aceptarConfirmacion.textContent='Procesando…';try{const r=await window.operacionesERP.solicitar('{{ route('ventas.confirmar') }}',{method:'POST',body:JSON.stringify({id_cliente:idCliente.value||1,id_lista_precio:lista.value||0,tipo_comprobante:tipoComprobante.value||97,plan_pago:planPago.value||'CONTADO',medio_pago:medioPago.value||'EFECTIVO',tipo_tarjeta:tipoTarjeta.value||'',cuotas_tarjeta:cuotasTarjeta.value||1,cc_cuotas:ccCuotas.value,cc_fecha_inicio:ccFechaInicio.value,cc_tipo_interes:ccTipoInteres.value,cc_interes:ccInteres.value,cc_modalidad_vencimiento:ccModalidad.value,cc_intervalo_cantidad:ccIntervaloCantidad.value,cc_intervalo_unidad:ccIntervaloUnidad.value,cc_dia_fijo:ccDiaFijo.value,cc_observaciones:ccObservaciones.value||'',moneda_id:contextoMoneda.id,moneda_codigo:contextoMoneda.codigo}),headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token}},{control:aceptarConfirmacion,procesando:'Procesando venta o presupuesto...'});const p=await r.json();p.http_ok=r.ok;if(p.http_ok&&p.ok){confirmacionFinalizada=true;await ocultarConfirmacion();window.mostrarAlertaGlobal(p.tipo_operacion==='presupuesto'?'Presupuesto registrado correctamente.':'Venta registrada correctamente.','exito');await imprimirDirecto(p.url_impresion||'');await reiniciarPos();winCarga.abrir();setTimeout(()=>codigo.focus(),0)}else resultado(p)}catch(e){mostrar(e.message||'No fue posible guardar la operación.',true)}finally{procesandoConfirmacion=false;aceptarConfirmacion.textContent=textoAceptar;actualizarCondiciones(total.dataset.valor||0)}}});
actualizarCondiciones(total.dataset.valor||0);api('{{ url('/ventas/carrito') }}').then(renderCarrito).catch(e=>mostrar(e.message,true));setTimeout(()=>{if(winCarga.estaAbierta())codigo.focus()},0);
})();
</script>
@endpush
