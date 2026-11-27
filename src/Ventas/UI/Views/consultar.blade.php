@extends('core::layouts.app')

@section('titulo', 'Consultar ventas')

@section('contenido')
<style>
    .ventas-consulta-screen{
        grid-template-rows:auto minmax(0,1fr);
    }

    .ventas-consulta-barra{
        display:flex;
        align-items:stretch;
        gap:.5rem;
        width:100%;
        min-width:0;
    }

    .ventas-consulta-total{
        display:flex;
        flex:0 0 auto;
        align-items:center;
        gap:.25rem;
        min-height:0;
        width:max-content;
        white-space:nowrap;
    }

    .ventas-consulta-total strong{
        display:inline;
        margin-top:0;
    }

    .ventas-consulta-barra .filter-strip{
        display:flex;
        flex:1 1 auto;
        align-items:flex-end;
        gap:.5rem;
        width:100%;
        min-width:0;
    }

    .ventas-consulta-barra .filter-strip > label:not(.ventas-consulta-acciones){
        flex:1 1 0;
        min-width:0;
    }

    .ventas-consulta-barra .filter-strip > .ventas-consulta-acciones{
        display:flex;
        flex:0 0 auto;
        flex-direction:column;
        justify-content:flex-end;
        min-width:auto;
    }

    .ventas-consulta-acciones span{
        visibility:hidden;
        line-height:1.5;
        margin-bottom:.25rem;
    }

    .ventas-consulta-limpiar{
        width:auto;
        min-width:90px;
        white-space:nowrap;
    }

    @media(max-width:767.98px){
        .ventas-consulta-barra{
            flex-wrap:wrap;
        }

        .ventas-consulta-barra .filter-strip{
            flex-wrap:wrap;
        }

        .ventas-consulta-barra .filter-strip > label:not(.ventas-consulta-acciones){
            flex:1 1 125px;
            min-width:125px;
        }
    }
</style>
@php
    $columnasOrdenables = [
        'id' => 'Venta',
        'fecha' => 'Fecha',
        'comprobante' => 'Comprobante',
        'cliente' => 'Cliente',
        'plan' => 'Plan',
        'forma_pago' => 'Forma de pago',
        'total' => 'Total',
    ];
@endphp
<div class="compact-screen ventas-consulta-screen">
    <div class="ventas-consulta-barra">
        <div class="dato ventas-consulta-total">
            <span>Ventas:</span>
            <strong id="total-ventas-consulta">{{ $ventas->total() }}</strong>
        </div>

        <form class="filter-strip erp-card" id="filtros-ventas" method="get" action="{{ route('ventas.consultar') }}">
            <input class="d-none" name="sort" type="hidden" value="{{ $filtros['sort'] }}" hidden>
            <input class="d-none" name="direction" type="hidden" value="{{ $filtros['direction'] }}" hidden>
            <label for="buscar-venta">Buscar
                <input id="buscar-venta" name="q" type="search" value="{{ $filtros['q'] }}" autocomplete="off" placeholder="ID, cliente o documento">
            </label>
            <label for="fecha-desde-venta">Fecha desde
                <input id="fecha-desde-venta" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] }}">
            </label>
            <label for="fecha-hasta-venta">Fecha hasta
                <input id="fecha-hasta-venta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] }}">
            </label>
            <label for="tipo-comprobante-venta">
                Tipo de comprobante
                <select id="tipo-comprobante-venta" name="tipo_comprobante">
                    <option value="0">Todos</option>
                    @foreach ($tiposComprobante as $codigo => $nombre)
                        <option value="{{ $codigo }}" @selected((int) $filtros['tipo_comprobante'] === $codigo)>
                            {{ $nombre }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="ventas-consulta-acciones">
                <span>&nbsp;</span>

                <a class="btn btn-light-action btn-sm ventas-consulta-limpiar"
                href="{{ route('ventas.consultar') }}">
                    Limpiar
                </a>
            </label>
        </form>
    </div>

    <div id="listado-ventas">
    @fragment('listado')
    <span data-total-ventas hidden>{{ $ventas->total() }}</span>
    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    @foreach ($columnasOrdenables as $campo => $etiqueta)
                        <x-tabla-encabezado-ordenable
                            :campo="$campo"
                            :etiqueta="$etiqueta"
                            :sort="$filtros['sort']"
                            :direction="$filtros['direction']" />
                    @endforeach
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ventas as $venta)
                    <tr>
                        <td>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::identificador($venta['id']) }}</td>
                        <td>{{ $venta['fecha'] }}</td>
                        <td>{{ $tiposComprobante[(int) $venta['tipo_comprobante']] ?? 'Comprobante' }}</td>
                        <td>{{ $venta['cliente_nombre'] }}</td>
                        <td>{{ $planesPago[$venta['plan_pago']] ?? $venta['plan_pago'] }}</td>
                        <td>{{ $venta['forma_pago_nombre'] !== '' ? $venta['forma_pago_nombre'] : 'No aplica' }}</td>
                        <td>{{ $venta['total_formateado'] }}</td>
                        <td class="acciones">
                            <button class="btn btn-light-action btn-sm" type="button" data-comprobante-url="{{ route('ventas.imprimir', ['id' => $venta['id']]) }}" data-comprobante-titulo="Ticket Nº {{ $venta['id'] }}">Ver detalle</button>
                            <button class="btn btn-light-action btn-sm" type="button" data-imprimir-venta-url="{{ route('ventas.imprimir', ['id' => $venta['id']]) }}">Imprimir</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">No se encontraron ventas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div data-paginacion>
        {{ $ventas->links() }}
    </div>
    @endfragment
    </div>
</div>

<x-comprobante-flotante />
<x-listado-ajax />
@endsection

@push('scripts')
<script>
    (() => {
        'use strict';

        let impresionEnCurso = false;
        window.crearListadoAjax({
            formulario: '#filtros-ventas',
            contenedor: '#listado-ventas',
            limpiar: '.ventas-consulta-limpiar',
            filtrosInmediatos: 'input[type="date"], select',
            filtrosConDemora: 'input[type="search"]',
            despuesActualizar: (documento) => {
                const total = documento.querySelector('[data-total-ventas]');

                if (total !== null) {
                    document.getElementById('total-ventas-consulta').textContent = total.textContent;
                }
            },
        });

        document.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-imprimir-venta-url]');

            if (boton !== null && !impresionEnCurso) {
                evento.preventDefault();
                impresionEnCurso = true;
                boton.disabled = true;
                const iframeImpresion = document.createElement('iframe');
                const limpiarImpresion = () => {
                    iframeImpresion.remove();
                    boton.disabled = false;
                    impresionEnCurso = false;
                };
                iframeImpresion.setAttribute('aria-hidden', 'true');
                iframeImpresion.setAttribute('title', 'Impresión del comprobante');
                Object.assign(iframeImpresion.style, {
                    border: '0',
                    bottom: '0',
                    height: '0',
                    opacity: '0',
                    pointerEvents: 'none',
                    position: 'fixed',
                    right: '0',
                    width: '0',
                });
                iframeImpresion.addEventListener('load', () => {
                    const ventanaComprobante = iframeImpresion.contentWindow;

                    if (ventanaComprobante !== null) {
                        ventanaComprobante.addEventListener('afterprint', limpiarImpresion, { once: true });
                        try {
                            ventanaComprobante.focus();
                            ventanaComprobante.print();
                        } finally {
                            window.setTimeout(limpiarImpresion, 0);
                        }
                    } else {
                        limpiarImpresion();
                    }
                }, { once: true });
                iframeImpresion.src = boton.dataset.imprimirVentaUrl;
                document.body.appendChild(iframeImpresion);
            }
        });
    })();
</script>
@endpush
