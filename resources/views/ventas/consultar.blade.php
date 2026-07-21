@extends('layouts.app')

@section('titulo', 'Consultar ventas')

@section('contenido')
<style>
    .ventas-consulta-screen{grid-template-rows:auto minmax(0,1fr)}
    .ventas-consulta-barra{align-items:stretch;display:flex;gap:.5rem;min-width:0}
    .ventas-consulta-total{align-items:center;display:flex;flex:0 0 auto;gap:.25rem;min-height:0;white-space:nowrap}
    .ventas-consulta-total strong{display:inline;margin-top:0}
    .ventas-consulta-barra .filter-strip{flex:1;min-width:0}
    .ventas-consulta-limpiar{justify-self:start;width:auto}
    @media(max-width:767.98px){.ventas-consulta-barra{flex-wrap:wrap}.ventas-consulta-total,.ventas-consulta-barra .filter-strip{width:100%}}
</style>
<div class="compact-screen ventas-consulta-screen">
    <div class="ventas-consulta-barra">
        <div class="dato ventas-consulta-total">
            <span>Ventas:</span>
            <strong>{{ $ventas->total() }}</strong>
        </div>

        <form class="filter-strip erp-card" id="filtros-ventas" method="get" action="{{ route('ventas.consultar') }}">
            <label for="buscar-venta">Buscar
                <input id="buscar-venta" name="q" type="search" value="{{ $filtros['q'] }}" autocomplete="off" placeholder="ID, cliente o documento">
            </label>
            <label for="fecha-desde-venta">Fecha desde
                <input id="fecha-desde-venta" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] }}">
            </label>
            <label for="fecha-hasta-venta">Fecha hasta
                <input id="fecha-hasta-venta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] }}">
            </label>
            <label for="tipo-comprobante-venta">Tipo de comprobante
                <select id="tipo-comprobante-venta" name="tipo_comprobante">
                    <option value="0">Todos</option>
                    @foreach ($tiposComprobante as $codigo => $nombre)
                        <option value="{{ $codigo }}" @selected((int) $filtros['tipo_comprobante'] === $codigo)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <a class="btn btn-light-action btn-sm ventas-consulta-limpiar" href="{{ route('ventas.consultar') }}">Limpiar</a>
        </form>
    </div>

    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Comprobante</th>
                    <th>Cliente</th>
                    <th>Plan</th>
                    <th>Forma de pago</th>
                    <th>Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ventas as $venta)
                    <tr>
                        <td>{{ $venta['id'] }}</td>
                        <td>{{ $venta['fecha'] }}</td>
                        <td>{{ $tiposComprobante[(int) $venta['tipo_comprobante']] ?? 'Comprobante' }}</td>
                        <td>{{ $venta['cliente_nombre'] }}</td>
                        <td>{{ $planesPago[$venta['plan_pago']] ?? $venta['plan_pago'] }}</td>
                        <td>{{ $venta['forma_pago_nombre'] !== '' ? $venta['forma_pago_nombre'] : 'No aplica' }}</td>
                        <td>{{ number_format((float) $venta['total'], 2, ',', '.') }}</td>
                        <td class="acciones">
                            <button class="btn btn-light-action btn-sm" type="button" data-comprobante-url="{{ route('ventas.imprimir', ['id' => $venta['id']]) }}" data-comprobante-titulo="Ticket #{{ $venta['id'] }}">Ver detalle</button>
                            <button class="btn btn-light-action btn-sm" type="button" data-comprobante-url="{{ route('ventas.imprimir', ['id' => $venta['id']]) }}" data-comprobante-titulo="Ticket #{{ $venta['id'] }}">Imprimir</button>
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

    {{ $ventas->links() }}
</div>

<x-comprobante-flotante />
@endsection

@push('scripts')
<script>
    (() => {
        'use strict';

        const formulario = document.getElementById('filtros-ventas');
        const busqueda = document.getElementById('buscar-venta');
        const filtrosInmediatos = [
            document.getElementById('fecha-desde-venta'),
            document.getElementById('fecha-hasta-venta'),
            document.getElementById('tipo-comprobante-venta'),
        ];
        let temporizadorBusqueda = null;
        const aplicarFiltros = () => {
            const parametros = new URLSearchParams(new FormData(formulario));
            window.location.assign(`${formulario.action}?${parametros.toString()}`);
        };
        const programarBusqueda = () => {
            window.clearTimeout(temporizadorBusqueda);
            temporizadorBusqueda = window.setTimeout(aplicarFiltros, 300);
        };

        busqueda.addEventListener('input', programarBusqueda);

        filtrosInmediatos.forEach((filtro) => {
            filtro.addEventListener('change', () => {
                window.clearTimeout(temporizadorBusqueda);
                aplicarFiltros();
            });
        });
    })();
</script>
@endpush
