@extends('core::layouts.app')

@section('titulo', 'Estadísticas')

@section('contenido')
<style>
    .estadisticas-screen {
        --estadisticas-azul: #2f6fed;
        --estadisticas-azul-oscuro: #243b5a;
        --estadisticas-azul-suave: #f2f6fd;
        --estadisticas-borde: #dbe4f0;
        --estadisticas-verde: #24966d;
        --estadisticas-verde-suave: #eff9f4;
        --estadisticas-rojo-suave: #fff2f2;
        --estadisticas-amarillo-suave: #fff8e8;
        display: grid;
        gap: .45rem;
        min-width: 0;
    }
    .estadisticas-filtros { align-items: flex-end; background: #fff; border: 1px solid var(--estadisticas-borde); border-radius: var(--erp-radius); box-shadow: 0 1px 3px rgba(36, 59, 90, .05); display: flex; gap: .45rem; padding: .45rem .55rem; }
    .estadisticas-filtros label { margin: 0; min-width: 0; }
    .estadisticas-filtros .form-label { font-size: .68rem; line-height: 1.1; margin-bottom: .18rem !important; }
    .estadisticas-filtros .periodo { flex: 1 1 260px; }
    .estadisticas-filtros .fecha { flex: 0 1 145px; }
    .estadisticas-filtros .ranking { flex: 0 0 94px; }
    .estadisticas-filtros .acciones { align-items: flex-end; align-self: flex-end; display: flex; flex: 0 0 auto; margin: 0 0 0 auto; }
    .estadisticas-filtros .acciones .btn { display: inline-flex; align-items: center; justify-content: center; min-height: calc(1.5em + .5rem + 2px); white-space: nowrap; width: auto; }
    .estadisticas-estado { line-height: 1.2; }
    .estadisticas-estado:empty { display: none; }
    .estadisticas-contenido[aria-busy="true"] { opacity: .58; pointer-events: none; }
    .estadisticas-panel { display: grid; gap: .5rem; min-width: 0; }
    .estadisticas-grid { align-items: stretch; display: grid; gap: .45rem; grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .estadistica-card, .estadistica-bloque { background: #fff; border: 1px solid var(--estadisticas-borde); border-radius: var(--erp-radius); box-shadow: 0 1px 3px rgba(36, 59, 90, .045); }
    .estadistica-card { border-left: 3px solid var(--estadisticas-azul); height: 100%; min-height: 68px; padding: .48rem .55rem; }
    .estadistica-card:nth-child(2), .estadistica-card:nth-child(3) { border-left-color: var(--estadisticas-verde); }
    .estadistica-card .etiqueta { color: #526b89; font-size: .63rem; font-weight: 700; letter-spacing: .035em; line-height: 1.15; text-transform: uppercase; }
    .estadistica-card .valor { color: var(--estadisticas-azul-oscuro); font-size: 1.05rem; font-weight: 700; line-height: 1.15; margin-top: .18rem; }
    .estadistica-card:nth-child(2) .valor, .estadistica-card:nth-child(3) .valor { color: #1f684f; }
    .estadistica-card .valor-multiple { display: grid; font-size: .78rem; gap: .1rem; }
    .estadistica-comparacion { font-size: .63rem; font-weight: 600; line-height: 1.15; margin-top: .12rem; }
    .estadistica-comparacion.sube { color: #198754; }
    .estadistica-comparacion.baja { color: #dc3545; }
    .estadistica-comparacion.igual { color: #64748b; }
    .estadistica-seccion-doble { align-items: stretch; display: grid; gap: .5rem; grid-template-columns: minmax(0, 2fr) minmax(250px, 1fr); }
    .estadistica-seccion-mitad { align-items: stretch; display: grid; gap: .5rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .estadistica-bloque { height: 100%; min-width: 0; padding: .52rem .58rem; }
    .estadistica-bloque-header { align-items: center; background: var(--estadisticas-azul-suave); border-left: 3px solid var(--estadisticas-azul); border-radius: 5px; display: flex; gap: .45rem; justify-content: space-between; margin-bottom: .4rem; min-width: 0; padding: .24rem .38rem; }
    .estadistica-bloque h2 { color: var(--estadisticas-azul-oscuro); font-size: .73rem; font-weight: 700; margin: 0; text-transform: uppercase; }
    .estadistica-leyenda { color: #64748b; display: flex; flex-wrap: wrap; font-size: .62rem; gap: .5rem; }
    .leyenda-marca { border-radius: 2px; display: inline-block; height: 8px; margin-right: .2rem; width: 8px; }
    .grafico-barras { align-items: end; display: flex; gap: .25rem; height: 128px; max-width: 100%; overflow-x: auto; overflow-y: hidden; padding: .18rem 0 0; }
    .grafico-punto { align-items: center; display: flex; flex: 1 0 30px; flex-direction: column; height: 100%; justify-content: end; min-width: 30px; }
    .grafico-columnas { align-items: end; display: flex; gap: 2px; height: calc(100% - 22px); justify-content: center; width: 100%; }
    .leyenda-marca.ventas, .leyenda-marca.actual { background: var(--estadisticas-azul); }
    .leyenda-marca.facturacion { background: var(--estadisticas-verde); }
    .leyenda-marca.anterior { background: #8fa1b6; }
    .grafico-barra { background: var(--estadisticas-azul); border-radius: 4px 4px 0 0; min-height: 2px; width: min(14px, 42%); }
    .grafico-barra.facturacion { background: var(--estadisticas-verde); }
    .grafico-barra.anterior { background: #8fa1b6; }
    .grafico-etiqueta { color: #64748b; font-size: .58rem; line-height: 1; margin-top: .22rem; max-width: 50px; overflow: hidden; text-align: center; text-overflow: ellipsis; white-space: nowrap; }
    .distribucion-lista { display: grid; gap: .35rem; }
    .distribucion-fila { display: grid; gap: .14rem; }
    .distribucion-meta { display: flex; font-size: .68rem; gap: .35rem; justify-content: space-between; }
    .distribucion-pista { background: #e7eef8; border-radius: 999px; height: 5px; overflow: hidden; }
    .distribucion-barra { background: var(--estadisticas-azul); border-radius: inherit; height: 100%; }
    .estadistica-tabla { margin: 0; }
    .estadistica-tabla thead th { background: var(--estadisticas-azul-suave); border-bottom-color: var(--estadisticas-borde); color: var(--estadisticas-azul-oscuro); }
    .estadistica-tabla th { font-size: .62rem; text-transform: uppercase; }
    .estadistica-tabla th, .estadistica-tabla td { font-size: .72rem; padding: .28rem .36rem; vertical-align: middle; }
    .estadistica-tabla tbody td { border-color: #e8edf4; }
    .estadistica-tabla tbody tr:hover td { background: #f8fafe; }
    .estadistica-tabla td.text-end, .estadistica-tabla th.text-end { white-space: nowrap; }
    .estadistica-tabla-contenedor { max-width: 100%; }
    .texto-truncado { display: block; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .estadistica-vacio { align-items: center; color: #64748b; display: flex; justify-content: center; min-height: 64px; padding: .45rem; text-align: center; }
    td.estadistica-vacio { display: table-cell; min-height: 0; }
    .actividad-lista { display: grid; gap: .2rem; }
    .actividad-item { align-items: center; display: flex; font-size: .72rem; gap: .45rem; justify-content: space-between; }
    .actividad-vacio { color: #64748b; font-size: .72rem; }
    .stock-resumen, .cuentas-resumen { display: grid; gap: .35rem; grid-template-columns: repeat(5, minmax(0, 1fr)); margin-bottom: .45rem; }
    .stock-resumen.sin-tipos { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .mini-dato { background: var(--estadisticas-azul-suave); border: 1px solid #dfe8f5; border-radius: 7px; padding: .32rem .42rem; }
    .mini-dato.critico { background: var(--estadisticas-rojo-suave); border-color: #f3d4d4; }
    .mini-dato.alerta { background: var(--estadisticas-amarillo-suave); border-color: #f1e1b5; }
    .mini-dato.positivo { background: var(--estadisticas-verde-suave); border-color: #d4eadf; }
    .mini-dato span { color: #64748b; display: block; font-size: .61rem; line-height: 1.15; }
    .mini-dato strong { color: var(--estadisticas-azul-oscuro); display: block; font-size: .84rem; line-height: 1.2; margin-top: .08rem; }
    .mini-dato.critico strong { color: #b02a37; }
    .mini-dato.alerta strong { color: #8a6116; }
    .mini-dato.positivo strong { color: #1f684f; }
    @media (max-width: 1199px) { .estadisticas-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 991px) { .estadistica-seccion-doble, .estadistica-seccion-mitad { grid-template-columns: 1fr; } .stock-resumen, .cuentas-resumen { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 767px) { .estadisticas-filtros { align-items: stretch; flex-wrap: wrap; } .estadisticas-filtros .periodo { flex-basis: 100%; } .estadisticas-filtros .fecha { flex: 1 1 135px; } .estadisticas-filtros .acciones { margin-left: auto; } .estadisticas-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .stock-resumen, .cuentas-resumen, .stock-resumen.sin-tipos { grid-template-columns: repeat(2, minmax(0, 1fr)); } .texto-truncado { max-width: 150px; } }
</style>

<section class="estadisticas-screen">
    <form id="filtros-estadisticas" class="estadisticas-filtros" method="get" action="{{ route('estadisticas.index') }}">
        <label class="periodo">
            <span class="form-label d-block mb-1">Período</span>
            <select class="form-select form-select-sm" name="periodo" id="periodo-estadisticas">
                <option value="hoy" @selected($periodo->clave() === 'hoy')>Hoy</option>
                <option value="ayer" @selected($periodo->clave() === 'ayer')>Ayer</option>
                <option value="ultimos_7_dias" @selected($periodo->clave() === 'ultimos_7_dias')>Últimos 7 días</option>
                <option value="ultimos_30_dias" @selected($periodo->clave() === 'ultimos_30_dias')>Últimos 30 días</option>
                <option value="este_mes" @selected($periodo->clave() === 'este_mes')>Este mes</option>
                <option value="mes_anterior" @selected($periodo->clave() === 'mes_anterior')>Mes anterior</option>
                <option value="este_anio" @selected($periodo->clave() === 'este_anio')>Este año</option>
                <option value="personalizado" @selected($periodo->clave() === 'personalizado')>Personalizado</option>
            </select>
        </label>
        <label class="fecha" data-fecha-personalizada>
            <span class="form-label d-block mb-1">Desde</span>
            <input class="form-control form-control-sm" type="date" name="desde" value="{{ $periodo->desde() }}">
        </label>
        <label class="fecha" data-fecha-personalizada>
            <span class="form-label d-block mb-1">Hasta</span>
            <input class="form-control form-control-sm" type="date" name="hasta" value="{{ $periodo->hasta() }}">
        </label>
        <label class="ranking">
            <span class="form-label d-block mb-1">Ranking</span>
            <select class="form-select form-select-sm" name="top">
                @foreach ([5, 10, 20] as $opcionTop)
                    <option value="{{ $opcionTop }}" @selected($top === $opcionTop)>Top {{ $opcionTop }}</option>
                @endforeach
            </select>
        </label>
        <div class="acciones"><button class="btn btn-outline-secondary btn-sm" type="button" id="limpiar-estadisticas">Limpiar</button></div>
    </form>
    <div id="estado-estadisticas" class="estadisticas-estado small text-danger" role="status" aria-live="polite"></div>
    <div id="estadisticas-contenido" class="estadisticas-contenido">
        @include('estadisticas::panel')
    </div>
</section>
@endsection

@push('scripts')
<script>
    (() => {
        'use strict';

        const formulario = document.getElementById('filtros-estadisticas');
        const contenido = document.getElementById('estadisticas-contenido');
        const estado = document.getElementById('estado-estadisticas');
        const periodo = document.getElementById('periodo-estadisticas');
        let controlador = null;
        let secuencia = 0;

        const mostrarFechas = () => {
            const visibles = periodo?.value === 'personalizado';
            document.querySelectorAll('[data-fecha-personalizada]').forEach((campo) => {
                campo.hidden = !visibles;
            });
        };

        const urlActual = () => {
            const url = new URL(formulario.action, window.location.origin);
            const parametros = new URLSearchParams(new FormData(formulario));

            parametros.forEach((valor, clave) => {
                if (valor !== '') {
                    url.searchParams.set(clave, valor);
                }
            });

            if (periodo?.value !== 'personalizado') {
                url.searchParams.delete('desde');
                url.searchParams.delete('hasta');
            }

            return url;
        };

        const actualizar = async () => {
            const solicitud = ++secuencia;
            const url = urlActual();

            if (controlador !== null) {
                controlador.abort();
            }

            controlador = new AbortController();
            contenido.setAttribute('aria-busy', 'true');
            estado.textContent = '';

            try {
                const respuesta = await fetch(url.toString(), {
                    headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controlador.signal,
                });
                const html = await respuesta.text();

                if (!respuesta.ok) {
                    throw new Error(html || 'No fue posible actualizar las estadísticas.');
                }

                if (solicitud === secuencia) {
                    contenido.innerHTML = html;
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    estado.textContent = error.message || 'No fue posible actualizar las estadísticas.';
                }
            } finally {
                if (solicitud === secuencia) {
                    contenido.removeAttribute('aria-busy');
                }
            }
        };

        formulario?.addEventListener('change', (evento) => {
            if (evento.target === periodo) {
                mostrarFechas();
            }
            actualizar();
        });
        formulario?.addEventListener('submit', (evento) => evento.preventDefault());
        document.getElementById('limpiar-estadisticas')?.addEventListener('click', () => {
            formulario.reset();
            periodo.value = 'este_mes';
            mostrarFechas();
            actualizar();
        });
        mostrarFechas();
    })();
</script>
@endpush
