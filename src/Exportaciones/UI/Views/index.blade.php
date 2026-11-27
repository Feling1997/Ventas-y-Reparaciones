@extends('core::layouts.app')

@section('titulo', 'Exportaciones')

@section('contenido')
<style>
    .reportes-screen {
        display: grid;
        gap: .7rem;
    }

    .reportes-filtros {
        align-items: end;
        display: grid;
        gap: .55rem;
        grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
        margin: 0;
    }

    .reportes-filtros label {
        margin: 0;
        min-width: 0;
    }

    .reportes-filtros input,
    .reportes-filtros select {
        width: 100%;
    }

    .reportes-filtros-acciones {
        flex: 0 0 auto;
        justify-self: end;
        white-space: nowrap;
    }

    .reportes-grid {
        display: grid;
        gap: .65rem;
        grid-template-columns: repeat(auto-fit, minmax(285px, 1fr));
    }

    .reportes-categoria {
        display: flex;
        flex-direction: column;
        min-height: 100%;
        padding: .75rem;
    }

    .reportes-categoria h2 {
        align-items: center;
        border-bottom: 1px solid var(--erp-border);
        display: flex;
        font-size: .94rem;
        gap: .45rem;
        margin: 0 0 .4rem;
        padding: 0 0 .55rem;
    }

    .reportes-lista {
        display: grid;
        gap: .25rem;
    }

    .reporte-item {
        align-items: center;
        border-bottom: 1px solid #eef1f5;
        display: flex;
        gap: .5rem;
        justify-content: space-between;
        min-height: 42px;
        padding: .35rem 0;
    }

    .reporte-item:last-child {
        border-bottom: 0;
    }

    .reporte-nombre {
        align-items: center;
        color: #334155;
        display: flex;
        font-size: .82rem;
        font-weight: 650;
        gap: .45rem;
        min-width: 0;
    }

    .reporte-acciones {
        display: inline-flex;
        flex: 0 0 auto;
        gap: .3rem;
        white-space: nowrap;
    }

    .reporte-acciones .btn {
        min-width: 0;
        padding-left: .55rem;
        padding-right: .55rem;
        width: auto;
    }

    @media (max-width: 575.98px) {
        .reportes-filtros {
            grid-template-columns: 1fr;
        }

        .reportes-filtros-acciones {
            justify-self: stretch;
        }

        .reportes-filtros-acciones .btn {
            width: 100%;
        }

        .reporte-item {
            align-items: flex-start;
            flex-direction: column;
        }

        .reporte-acciones {
            justify-content: flex-end;
            width: 100%;
        }
    }
</style>

<div class="compact-screen reportes-screen">
    <form class="erp-card reportes-filtros" id="filtros-reportes">
        <label for="reporte-desde">Fecha desde
            <input id="reporte-desde" name="desde" type="date" value="{{ date('Y-m-01') }}">
        </label>
        <label for="reporte-hasta">Fecha hasta
            <input id="reporte-hasta" name="hasta" type="date" value="{{ date('Y-m-d') }}">
        </label>
        <label for="reporte-cliente">Cliente
            <input id="reporte-cliente" name="cliente" type="search" placeholder="Todos los clientes" autocomplete="off">
        </label>
        <label for="reporte-producto">Producto
            <input id="reporte-producto" name="producto" type="search" placeholder="Todos los productos" autocomplete="off">
        </label>
        <label for="reporte-lista-precio">Lista de precios
            <select id="reporte-lista-precio" name="tipo_lista_precio">
                <option value="todas">Todas</option>
                <option value="publica">Pública</option>
                <option value="mayorista">Mayorista</option>
            </select>
        </label>
        <div class="reportes-filtros-acciones">
            <button class="btn btn-light-action btn-sm" id="limpiar-filtros-reportes" type="button">Limpiar</button>
        </div>
    </form>

    <div class="reportes-grid">
        @foreach ($catalogoReportes as $categoria)
            <section class="erp-card reportes-categoria">
                <h2><i class="bi {{ $categoria['icono'] }}"></i> {{ $categoria['titulo'] }}</h2>
                <div class="reportes-lista">
                    @foreach ($categoria['reportes'] as $reporte)
                        <div class="reporte-item">
                            <span class="reporte-nombre">
                                <i class="bi {{ $reporte['icono'] }}"></i>
                                {{ $reporte['titulo'] }}
                            </span>
                            <span class="reporte-acciones">
                                @if (($reporte['salida'] ?? '') === 'systel')
                                    <button
                                        class="btn btn-light-action btn-sm"
                                        type="button"
                                        data-reporte="{{ $reporte['id'] }}"
                                        data-salida="systel"
                                    >Exportar CSV</button>
                                @else
                                    <button
                                        class="btn btn-light-action btn-sm"
                                        type="button"
                                        data-reporte="{{ $reporte['id'] }}"
                                        data-salida="imprimir"
                                    >Imprimir</button>
                                    <button
                                        class="btn btn-light-action btn-sm"
                                        type="button"
                                        data-reporte="{{ $reporte['id'] }}"
                                        data-salida="excel"
                                    >Excel</button>
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>

<x-impresion-directa />
@endsection

@push('scripts')
<script>
(() => {
    'use strict';

    const formulario = document.getElementById('filtros-reportes');
    const limpiar = document.getElementById('limpiar-filtros-reportes');
    const botones = document.querySelectorAll('[data-reporte][data-salida]');
    const baseReportes = @json(url('/exportaciones/reportes'));
    const urlBalanzaSystel = @json(route('exportaciones.balanza-systel'));
    let impresionEnCurso = false;

    const construirUrl = (reporte, salida) => {
        const parametros = new URLSearchParams(new FormData(formulario));

        if (salida === 'excel') {
            parametros.set('salida', 'excel');
        }

        return `${baseReportes}/${encodeURIComponent(reporte)}?${parametros.toString()}`;
    };

    const descargarBalanzaSystel = async (boton) => {
        boton.disabled = true;

        try {
            const respuesta = await fetch(urlBalanzaSystel, {
                headers: { Accept: 'text/csv' },
                credentials: 'same-origin',
            });

            if (! respuesta.ok) {
                throw new Error('No fue posible generar el archivo para la balanza.');
            }

            const archivo = await respuesta.blob();
            const disposicion = respuesta.headers.get('Content-Disposition') || '';
            const coincidencia = disposicion.match(/filename="?([^"]+)"?/i);
            const nombre = coincidencia?.[1] || 'balanza_systel.csv';
            const urlArchivo = URL.createObjectURL(archivo);
            const enlace = document.createElement('a');
            enlace.href = urlArchivo;
            enlace.download = nombre;
            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();
            URL.revokeObjectURL(urlArchivo);

            const exportados = respuesta.headers.get('X-Productos-Exportados') || '0';
            const excluidos = respuesta.headers.get('X-Productos-Excluidos') || '0';
            window.mostrarAlertaGlobal(
                `Exportados: ${exportados}. Excluidos: ${excluidos} por PLU o precio no compatible.`,
                'informacion'
            );
        } catch (error) {
            window.mostrarAlertaGlobal(
                error instanceof Error ? error.message : 'No fue posible generar el archivo para la balanza.',
                'error'
            );
        } finally {
            boton.disabled = false;
        }
    };

    botones.forEach((boton) => {
        boton.addEventListener('click', async () => {
            const salida = boton.dataset.salida || 'imprimir';
            const url = construirUrl(boton.dataset.reporte || '', salida);

            if (salida === 'excel') {
                window.location.assign(url);
            } else if (salida === 'systel') {
                await descargarBalanzaSystel(boton);
            } else if (! impresionEnCurso) {
                impresionEnCurso = true;
                boton.disabled = true;
                await window.imprimirComprobanteDirecto(url);
                boton.disabled = false;
                impresionEnCurso = false;
            }
        });
    });

    limpiar.addEventListener('click', () => {
        formulario.reset();
        document.getElementById('reporte-desde').value = @json(date('Y-m-01'));
        document.getElementById('reporte-hasta').value = @json(date('Y-m-d'));
    });
})();
</script>
@endpush
