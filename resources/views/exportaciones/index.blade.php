@extends('layouts.app')

@section('titulo', 'Exportaciones e Importaciones')

@section('contenido')
<style>
    .io-screen {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .io-header {
        align-items: center;
        display: flex;
        justify-content: space-between;
        gap: 1rem;
    }
    .io-title {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
    }
    .io-subtitle {
        color: #6b7280;
        font-size: .86rem;
        margin: .15rem 0 0;
    }
    .io-grid {
        display: grid;
        gap: 1rem;
        grid-template-columns: minmax(0, 1fr);
    }
    .io-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .06);
        padding: 1rem;
    }
    .io-card-title {
        align-items: center;
        display: flex;
        gap: .55rem;
        margin: 0 0 .9rem;
        font-size: 1rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .io-section-grid {
        display: grid;
        gap: .85rem;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    }
    .io-group {
        border: 1px solid #edf0f4;
        border-radius: 9px;
        padding: .8rem;
    }
    .io-group-title {
        align-items: center;
        color: #111827;
        display: flex;
        gap: .45rem;
        font-size: .83rem;
        font-weight: 700;
        margin: 0 0 .6rem;
        text-transform: uppercase;
    }
    .io-action-list {
        display: grid;
        gap: .45rem;
    }
    .io-action {
        align-items: center;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        color: #111827;
        display: flex;
        gap: .5rem;
        justify-content: space-between;
        min-height: 38px;
        padding: .48rem .62rem;
        text-align: left;
        transition: background .15s ease, border-color .15s ease, color .15s ease;
        width: 100%;
    }
    .io-action[data-job]:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #0d6efd;
    }
    .io-action:disabled {
        color: #9ca3af;
        cursor: not-allowed;
    }
    .io-action-text {
        align-items: center;
        display: flex;
        gap: .45rem;
    }
    .io-chip {
        background: #f3f4f6;
        border-radius: 999px;
        color: #6b7280;
        font-size: .68rem;
        padding: .12rem .45rem;
        white-space: nowrap;
    }
    .io-options {
        display: flex;
        flex-wrap: wrap;
        gap: .45rem;
        margin-bottom: .75rem;
    }
    .io-option {
        align-items: center;
        border: 1px solid #d1d5db;
        border-radius: 999px;
        display: inline-flex;
        gap: .35rem;
        padding: .28rem .58rem;
        font-size: .8rem;
    }
    .io-history {
        margin: 0;
    }
    .io-history th,
    .io-history td {
        font-size: .82rem;
        padding: .48rem .55rem;
        vertical-align: middle;
    }
    @media (min-width: 1200px) {
        .io-grid {
            grid-template-columns: minmax(0, 1.45fr) minmax(340px, .7fr);
        }
        .io-history-card {
            grid-column: 1 / -1;
        }
    }
</style>

@php
    $listasExportacion = $listasPrecios ?? [];
@endphp

<div class="io-screen">
    <div class="io-header">
        <div>
            <h1 class="io-title">Importación y Exportación</h1>
            <p class="io-subtitle">Centro único para mover información del ERP sin duplicar procesos por módulo.</p>
        </div>
    </div>

    <div class="io-grid">
        <section class="io-card">
            <h2 class="io-card-title"><i class="bi bi-box-arrow-up-right"></i> Exportar información</h2>

            <div class="io-group mb-3">
                <h3 class="io-group-title"><i class="bi bi-tags"></i> Lista de precios</h3>
                <div class="io-options">
                    @foreach ($listasExportacion as $listaPrecio)
                        <label class="io-option">
                            <input type="radio" name="id_lista_precio_exportacion" value="{{ $listaPrecio['id'] }}" {{ $loop->first ? 'checked' : '' }}>
                            {{ $listaPrecio['nombre'] }}
                        </label>
                    @endforeach
                    <label class="io-option">
                        <input type="radio" name="id_lista_precio_exportacion" value="0" {{ count($listasExportacion) === 0 ? 'checked' : '' }}>
                        Todas
                    </label>
                </div>
            </div>

            <div class="io-section-grid">
                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-box-seam"></i> Productos</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-filetype-pdf"></i> Catálogo comercial PDF</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-filetype-pdf"></i> Lista de precios PDF</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-file-earmark-spreadsheet"></i> Lista de precios Excel</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-filetype-csv"></i> Lista de precios CSV</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-upc-scan"></i> Lista para balanza</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-list-check"></i> Productos completos</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-dash-circle"></i> Productos sin stock</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-check-circle"></i> Productos con stock</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-eye-slash"></i> Productos inactivos</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-currency-dollar"></i> Productos sin precio</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-boxes"></i> Stock</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/stock') }}"><span class="io-action-text"><i class="bi bi-archive"></i> Stock completo</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/stock') }}"><span class="io-action-text"><i class="bi bi-cash-stack"></i> Stock valorizado</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/stock') }}"><span class="io-action-text"><i class="bi bi-clipboard-check"></i> Inventario</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/stock') }}"><span class="io-action-text"><i class="bi bi-exclamation-triangle"></i> Productos faltantes</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/stock') }}"><span class="io-action-text"><i class="bi bi-arrow-down-circle"></i> Stock mínimo</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/stock') }}"><span class="io-action-text"><i class="bi bi-arrow-left-right"></i> Movimientos de stock</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-people"></i> Clientes</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/clientes') }}"><span class="io-action-text"><i class="bi bi-person-lines-fill"></i> Clientes</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/clientes') }}"><span class="io-action-text"><i class="bi bi-wallet2"></i> Clientes con deuda</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/clientes') }}"><span class="io-action-text"><i class="bi bi-bag-x"></i> Clientes sin compras</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/clientes') }}"><span class="io-action-text"><i class="bi bi-people-fill"></i> Todos los clientes</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-cart-check"></i> Ventas</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/ventas') }}"><span class="io-action-text"><i class="bi bi-calendar-range"></i> Ventas por período</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/ventas') }}"><span class="io-action-text"><i class="bi bi-person-badge"></i> Ventas por vendedor</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/ventas') }}"><span class="io-action-text"><i class="bi bi-graph-up-arrow"></i> Productos más vendidos</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/ventas') }}"><span class="io-action-text"><i class="bi bi-graph-down-arrow"></i> Productos menos vendidos</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-bar-chart"></i> Reportes</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-speedometer2"></i> Estado general</span><span class="io-chip">Preparado</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-calendar-month"></i> Resumen mensual</span><span class="io-chip">Preparado</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-calendar3"></i> Resumen anual</span><span class="io-chip">Preparado</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-plug"></i> Integraciones</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-upc"></i> Exportar para balanza</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/exportaciones/productos') }}"><span class="io-action-text"><i class="bi bi-filetype-csv"></i> Exportación CSV genérica</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-upc-scan"></i> Balanza Kretz</span><span class="io-chip">Preparado</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-upc-scan"></i> Balanza Systel</span><span class="io-chip">Preparado</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-upc-scan"></i> Balanza Toledo</span><span class="io-chip">Preparado</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-shop"></i> Mercado Libre</span><span class="io-chip">Preparado</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-cloud"></i> Tienda Nube</span><span class="io-chip">Preparado</span></button>
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-wordpress"></i> WooCommerce</span><span class="io-chip">Preparado</span></button>
                    </div>
                </div>
            </div>
        </section>

        <section class="io-card">
            <h2 class="io-card-title"><i class="bi bi-box-arrow-in-down"></i> Importar información</h2>
            <div class="io-section-grid">
                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-box-seam"></i> Productos</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/productos') }}"><span class="io-action-text"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/productos') }}"><span class="io-action-text"><i class="bi bi-filetype-csv"></i> CSV</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-tags"></i> Listas de precios</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/productos') }}"><span class="io-action-text"><i class="bi bi-arrow-repeat"></i> Actualizar lista existente</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/productos') }}"><span class="io-action-text"><i class="bi bi-plus-circle"></i> Crear nueva lista</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-boxes"></i> Stock</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/stock') }}"><span class="io-action-text"><i class="bi bi-clipboard-data"></i> Inventario</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/stock') }}"><span class="io-action-text"><i class="bi bi-sliders"></i> Ajustes masivos</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-people"></i> Clientes</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/clientes') }}"><span class="io-action-text"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</span></button>
                        <button type="button" class="io-action" data-job="{{ url('/importaciones/clientes') }}"><span class="io-action-text"><i class="bi bi-filetype-csv"></i> CSV</span></button>
                    </div>
                </div>

                <div class="io-group">
                    <h3 class="io-group-title"><i class="bi bi-truck"></i> Compras</h3>
                    <div class="io-action-list">
                        <button type="button" class="io-action" disabled><span class="io-action-text"><i class="bi bi-building"></i> Importación desde proveedores</span><span class="io-chip">Preparado</span></button>
                    </div>
                </div>
            </div>
        </section>

        <section class="io-card io-history-card">
            <h2 class="io-card-title"><i class="bi bi-clock-history"></i> Historial</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle io-history">
                    <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Tipo</th>
                        <th>Formato</th>
                        <th>Estado</th>
                        <th>Archivo generado</th>
                    </tr>
                    </thead>
                    <tbody id="jobs">
                    <tr class="text-muted">
                        <td colspan="6">Sin operaciones recientes.</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
const token = document.querySelector('meta[name="csrf-token"]').content;
const cuerpo = document.getElementById('jobs');
const timers = new Map();

function renderJob(job) {
    let row = document.getElementById(`job-${job.id}`);
    if (!row) {
        const vacio = cuerpo.querySelector('tr.text-muted');
        if (vacio) {
            vacio.remove();
        }

        row = document.createElement('tr');
        row.id = `job-${job.id}`;
        cuerpo.prepend(row);
    }

    row.innerHTML = `
        <td>${new Date().toLocaleString('es-AR')}</td>
        <td>Actual</td>
        <td>${job.id}</td>
        <td>Job</td>
        <td class="estado">${job.estado} · ${job.porcentaje}% · ${job.mensaje}</td>
        <td>${job.archivo ?? ''}</td>
    `;
}

function consultarJob(id) {
    fetch(`{{ url('/jobs') }}/${id}`)
        .then(response => response.json())
        .then(job => {
            renderJob(job);

            if (job.estado === 'completado' || job.estado === 'error') {
                clearInterval(timers.get(id));
                timers.delete(id);
            }
        });
}

function iniciarJob(url) {
    const listaSeleccionada = document.querySelector('input[name="id_lista_precio_exportacion"]:checked');
    const body = new FormData();
    body.append('id_lista_precio', listaSeleccionada ? listaSeleccionada.value : '0');

    fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json',
        },
        body,
    })
        .then(response => response.json())
        .then(job => {
            renderJob(job);
            consultarJob(job.id);
            timers.set(job.id, setInterval(() => consultarJob(job.id), 1000));
        });
}

document.querySelectorAll('[data-job]').forEach(button => {
    button.addEventListener('click', () => iniciarJob(button.dataset.job));
});
</script>
@endpush

