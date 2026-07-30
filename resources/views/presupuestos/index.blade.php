@extends('layouts.app')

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

    <div class="fill-panel table-responsive" id="listado-presupuestos">
        <table>
            <thead>
                <tr>
                    <x-tabla-encabezado-ordenable campo="id" etiqueta="ID" :sort="$sort" :direction="$direction" />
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
                        <td>{{ $presupuesto['id'] ?? '' }}</td>
                        <td>{{ $presupuesto['cliente'] ?? '' }}</td>
                        <td>{{ $presupuesto['fecha'] ?? '' }}</td>
                        <td>$ {{ number_format((float) ($presupuesto['subtotal'] ?? 0), 2, ',', '.') }}</td>
                        <td>$ {{ number_format((float) ($presupuesto['descuento'] ?? 0), 2, ',', '.') }}</td>
                        <td>$ {{ number_format((float) ($presupuesto['total'] ?? 0), 2, ',', '.') }}</td>
                        <td class="acciones">
                            <div class="acciones-contenido">
                                <button class="btn btn-light-action btn-sm" type="button" data-comprobante-url="{{ route('presupuestos.ticket', ['id' => $presupuesto['id'] ?? 0]) }}" data-comprobante-titulo="Presupuesto #{{ $presupuesto['id'] ?? 0 }}">Ver detalle</button>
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

    <div id="paginacion-presupuestos">
        {{ $presupuestos->links() }}
    </div>
</div>

<x-comprobante-flotante />
<x-impresion-directa />
@endsection

@push('scripts')
<script>
(() => {
    'use strict';

    const formulario = document.getElementById('form-presupuestos');
    const busqueda = document.getElementById('buscar-presupuesto');
    const limpiar = document.getElementById('limpiar-presupuestos');
    const listado = document.getElementById('listado-presupuestos');
    const paginacion = document.getElementById('paginacion-presupuestos');
    let esperaBusqueda = null;
    let secuenciaListado = 0;
    let impresionEnCurso = false;

    const actualizarListado = async (urlSolicitada = '') => {
        const secuenciaActual = ++secuenciaListado;
        const parametros = new URLSearchParams(new FormData(formulario));
        parametros.delete('page');
        const url = urlSolicitada === ''
            ? `${formulario.action}?${parametros.toString()}`
            : urlSolicitada;
        const respuesta = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const html = await respuesta.text();
        const documento = new DOMParser().parseFromString(html, 'text/html');

        if (respuesta.ok && secuenciaActual === secuenciaListado) {
            const cuerpoNuevo = documento.querySelector('.presupuestos-screen tbody');
            const paginacionNueva = documento.getElementById('paginacion-presupuestos');
            const resumenNuevo = documento.getElementById('resumen-presupuestos');

            if (cuerpoNuevo !== null) {
                document.querySelector('.presupuestos-screen tbody').innerHTML = cuerpoNuevo.innerHTML;
            }

            if (paginacionNueva !== null) {
                paginacion.innerHTML = paginacionNueva.innerHTML;
            }

            if (resumenNuevo !== null) {
                document.getElementById('resumen-presupuestos').textContent = resumenNuevo.textContent;
            }

            window.history.replaceState({}, '', url);
        }
    };

    const programarBusqueda = () => {
        window.clearTimeout(esperaBusqueda);
        esperaBusqueda = window.setTimeout(actualizarListado, 300);
    };

    busqueda.addEventListener('input', programarBusqueda);
    limpiar.addEventListener('click', async () => {
        window.clearTimeout(esperaBusqueda);
        busqueda.value = '';
        await actualizarListado();
    });
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        window.clearTimeout(esperaBusqueda);
        await actualizarListado();
    });
    paginacion.addEventListener('click', async (evento) => {
        const enlace = evento.target.closest('a');

        if (enlace !== null) {
            evento.preventDefault();
            await actualizarListado(enlace.href);
        }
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

