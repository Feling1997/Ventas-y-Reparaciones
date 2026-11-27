@extends('core::layouts.app')

@section('titulo', 'Presupuestos')

@section('contenido')
<style>
    .presupuestos-screen .filter-strip {
        align-items: flex-end;
        display: flex;
        gap: .5rem;
    }

    .presupuestos-screen .filtro-busqueda-presupuestos {
        flex: 1 1 auto;
        margin-bottom: 0;
        min-width: 0;
    }

    .presupuestos-screen .filtros-acciones-presupuestos {
        align-self: flex-end;
        flex: 0 0 auto;
        margin-left: auto;
    }

    .presupuestos-screen .filtros-acciones-presupuestos .btn {
        min-width: 0;
        white-space: nowrap;
        width: auto;
    }

    .presupuestos-screen th.acciones,
    .presupuestos-screen td.acciones {
        display: table-cell;
        text-align: right;
        vertical-align: middle;
        white-space: nowrap;
        width: 1%;
    }

    .presupuestos-screen .acciones-contenido {
        align-items: center;
        border: 0;
        display: inline-flex;
        gap: .4rem;
        justify-content: flex-end;
        margin: 0;
        white-space: nowrap;
    }
</style>
<div class="compact-screen presupuestos-screen">
    <section class="resumen">
        <div class="dato">
            Presupuestos
            <strong id="resumen-presupuestos">{{ method_exists($presupuestos, 'total') ? $presupuestos->total() : $presupuestos->count() }}</strong>
        </div>
    </section>

    <form class="filter-strip erp-card" id="form-presupuestos" method="get" action="{{ url('/presupuestos') }}">
        <input class="d-none" name="sort" type="hidden" value="{{ $sort }}" hidden>
        <input class="d-none" name="direction" type="hidden" value="{{ $direction }}" hidden>
        <label class="filtro-busqueda-presupuestos" for="buscar-presupuesto">Buscar
            <input
                id="buscar-presupuesto"
                name="q"
                type="search"
                value="{{ $q }}"
                autocomplete="off"
                placeholder="Buscar presupuesto, cliente o producto..."
            >
        </label>
        <div class="filtros-acciones-presupuestos">
            <button class="btn btn-light-action btn-sm" id="limpiar-presupuestos" type="button">Limpiar</button>
        </div>
    </form>

    <div id="listado-presupuestos">
    @fragment('listado')
    <span data-total-presupuestos hidden>{{ method_exists($presupuestos, 'total') ? $presupuestos->total() : $presupuestos->count() }}</span>
    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    <x-tabla-encabezado-ordenable campo="id" etiqueta="Presupuesto" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="cliente" etiqueta="Cliente" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="fecha" etiqueta="Fecha" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="subtotal" etiqueta="Subtotal" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="descuento" etiqueta="Descuento" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="total" etiqueta="Total" :sort="$sort" :direction="$direction" />
                    <th class="acciones">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($presupuestos as $presupuesto)
                    <tr>
                        <td>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::identificador($presupuesto['id'] ?? null) }}</td>
                        <td>{{ $presupuesto['cliente'] ?? '' }}</td>
                        <td>{{ $presupuesto['fecha'] ?? '' }}</td>
                        <td>{{ $presupuesto['subtotal_formateado'] ?? '' }}</td>
                        <td>{{ $presupuesto['descuento_formateado'] ?? '' }}</td>
                        <td>{{ $presupuesto['total_formateado'] ?? '' }}</td>
                        <td class="acciones">
                            <div class="acciones-contenido">
                                <button class="btn btn-light-action btn-sm" type="button" data-comprobante-url="{{ route('presupuestos.ticket', ['id' => $presupuesto['id'] ?? 0]) }}" data-comprobante-titulo="Presupuesto Nº {{ $presupuesto['id'] ?? 0 }}">Ver detalle</button>
                                <button class="btn btn-light-action btn-sm" type="button" data-imprimir-presupuesto-url="{{ route('presupuestos.ticket', ['id' => $presupuesto['id'] ?? 0]) }}">Imprimir</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">No se encontraron presupuestos.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div id="paginacion-presupuestos" data-paginacion>
        {{ $presupuestos->links() }}
    </div>
    @endfragment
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

    const listado = document.getElementById('listado-presupuestos');
    let impresionEnCurso = false;
    window.crearListadoAjax({
        formulario: '#form-presupuestos',
        contenedor: '#listado-presupuestos',
        limpiar: '#limpiar-presupuestos',
        filtrosInmediatos: 'select, input[type="date"]',
        filtrosConDemora: 'input[type="search"]',
        despuesActualizar: (documento) => {
            const total = documento.querySelector('[data-total-presupuestos]');

            if (total !== null) {
                document.getElementById('resumen-presupuestos').textContent = total.textContent;
            }
        },
    });
    listado.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('[data-imprimir-presupuesto-url]');

        if (boton !== null && ! impresionEnCurso) {
            evento.preventDefault();
            impresionEnCurso = true;
            boton.disabled = true;
            await window.imprimirComprobanteDirecto(boton.dataset.imprimirPresupuestoUrl);
            boton.disabled = false;
            impresionEnCurso = false;
        }
    });
})();
</script>
@endpush

