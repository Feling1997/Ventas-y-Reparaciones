@extends('core::layouts.app')

@section('titulo', 'Productos')

@section('contenido')
<style>
    .producto-stock-tipo {
        border: 0;
        display: grid;
        gap: .4rem;
        margin: .35rem 0;
        padding: 0;
    }

    .producto-stock-tipo legend {
        float: none;
        font-size: .78rem;
        font-weight: 700;
        margin: 0;
        width: auto;
    }

    .stock-type-grid {
        display: grid;
        gap: .5rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .stock-type-option {
        align-items: center;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        cursor: pointer;
        display: flex;
        gap: .45rem;
        margin: 0;
        min-height: 42px;
        padding: .55rem .6rem;
        transition: background 150ms ease, border-color 150ms ease, box-shadow 150ms ease;
    }

    .stock-type-option input {
        flex: 0 0 auto;
        height: 14px;
        margin: 0;
        width: 14px;
    }

    .stock-type-option span {
        font-size: .84rem;
        font-weight: 600;
        line-height: 1.1;
    }

    .stock-type-option.active {
        background: #eff6ff;
        border-color: #0d6efd;
        box-shadow: 0 0 0 2px rgba(13, 110, 253, .08);
    }

    .producto-stock-panel {
        border: 1px solid rgba(13, 110, 253, .16);
        border-radius: 10px;
        display: grid;
        gap: .5rem;
        margin: .35rem 0;
        max-height: 260px;
        opacity: 1;
        overflow: hidden;
        padding: .65rem .75rem;
        transition: max-height 160ms ease, opacity 160ms ease, padding 160ms ease, margin 160ms ease;
    }

    .producto-stock-aviso {
        background: #f8fafc;
        color: #475569;
        font-size: .84rem;
    }

    #panelProducto .modal-dialog {
        max-width: 700px;
    }

    #panelProducto .modal-content {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .28);
    }

    #panelProducto .modal-header,
    #panelProducto .modal-body {
        padding: .75rem .9rem;
    }

    #form-producto {
        display: grid;
        gap: .65rem;
    }

    .producto-form-grid {
        display: grid;
        gap: .6rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .producto-form-full {
        grid-column: 1 / -1;
    }

    .stock-search-wrap {
        position: relative;
    }

    .stock-search-results {
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .12);
        display: grid;
        gap: .15rem;
        left: 0;
        margin: .25rem 0 0;
        max-height: 180px;
        overflow: auto;
        padding: .25rem;
        position: absolute;
        right: 0;
        top: 100%;
        z-index: 1080;
    }

    .stock-search-results[hidden] {
        display: none !important;
    }

    .stock-search-option {
        background: transparent;
        border: 0;
        border-radius: 8px;
        color: #111827;
        display: flex;
        justify-content: space-between;
        min-height: 32px;
        padding: .35rem .45rem;
        text-align: left;
        width: 100%;
    }

    .stock-search-option:hover,
    .stock-search-option.active {
        background: #eff6ff;
    }

    .stock-search-option.active {
        outline: 1px solid rgba(13, 110, 253, .35);
    }

    .stock-search-meta {
        color: #6b7280;
        font-size: .76rem;
    }

    @media (max-width: 680px) {
        .producto-form-grid {
            grid-template-columns: 1fr;
        }
    }
    .campo-codigo-error {
        border-color: #ef4444 !important;
        box-shadow: 0 0 0 .16rem rgba(239, 68, 68, .16) !important;
    }
    .lista-precio-item{
        margin-bottom:16px;
    }
    .lista-precio-contenido{
        display:grid;
        grid-template-columns:130px 1fr;
        gap:8px 12px;
        align-items:center;
    }
    .lista-precio-titulo{
        margin-bottom:8px;
    }
    .precio-lista {
        min-width: 150px;
        text-align: center;
    }
    .precio-lista-valor {
        color: #111827;
        font-size: .92rem;
        font-weight: 400;
        line-height: 1.2;
    }
    .precio-lista-valor.sin-precio {
        color: #9ca3af;
        font-size: .78rem;
        font-weight: 400;
    }
    .filtro-lista-precio {
        min-width: 180px;
    }
    #lista-global {
        min-width: 180px;
        width: 100%;
    }

    #panelProducto #listas-precios-producto {
        display: grid;
        gap: .5rem;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #panelProducto .lista-precio-item {
        margin-bottom: 0;
    }

    #panelProducto hr {
        margin: .15rem 0;
    }

    #panelProducto h5 {
        font-size: .9rem;
        margin: 0;
    }

    #form-producto > .acciones {
        justify-content: flex-end;
        margin-bottom: 0;
    }

    .productos-screen .filter-strip {
        align-items: end;
        display: flex;
        gap: .5rem;
    }

    .productos-screen .filtros-campos {
        align-items: end;
        display: flex;
        flex: 1 1 auto;
        gap: .5rem;
        min-width: 0;
    }

    .productos-screen .filtros-campos > label,
    .productos-screen .filtros-campos > .filtro-lista-precio {
        flex: 1 1 0;
        min-width: 0;
    }

    .productos-screen .filtros-campos #lista-global {
        min-width: 0;
    }

    .productos-screen .filtros-acciones {
        flex: 0 0 auto;
        margin-left: auto;
    }

    .productos-screen .filtros-acciones button {
        min-width: 0;
        white-space: nowrap;
        width: auto;
    }

    .productos-screen th.acciones-columna,
    .productos-screen td.acciones {
        display: table-cell;
        text-align: right;
        vertical-align: middle;
        white-space: nowrap;
        width: 1%;
    }

    .productos-screen td.acciones {
        margin: 0;
    }

    .productos-screen .acciones-contenido {
        align-items: center;
        border: 0;
        display: inline-flex;
        gap: .4rem;
        justify-content: flex-end;
        margin: 0;
        white-space: nowrap;
    }

    @media (max-width: 900px) {
        .productos-screen .filter-strip,
        .productos-screen .filtros-campos {
            flex-wrap: wrap;
        }

        .productos-screen .filtros-campos > label,
        .productos-screen .filtros-campos > .filtro-lista-precio {
            flex: 1 1 150px;
        }
    }

    @media (max-width: 680px) {
        #panelProducto #listas-precios-producto {
            grid-template-columns: 1fr;
        }
    }
</style>
<div class="compact-screen productos-screen">

        <section class="resumen">
            <div class="dato">Productos <strong>{{ method_exists($productos, 'total') ? $productos->total() : $productos->count() }}</strong></div>
            <div class="dato">Sin stock <strong id="productos-sin-stock">0</strong></div>
            <div class="dato">Con alertas <strong id="productos-con-alertas">0</strong></div>
            <div class="dato">Inactivos <strong id="productos-inactivos">0</strong></div>
        </section>

        <form class="filter-strip erp-card" id="form-productos" method="get" action="{{ url('/productos') }}">
            <input class="d-none" name="sort" type="hidden" value="{{ $sort }}" hidden>
            <input class="d-none" name="direction" type="hidden" value="{{ $direction }}" hidden>
            <div class="filtros-campos">
            <label for="buscar-producto">Buscar
                <input id="buscar-producto" name="q" type="search" value="{{ $q }}" autocomplete="off">
            </label>
            <label for="codigo-producto">Codigo
                <input id="codigo-producto" name="codigo" type="search" value="{{ $codigo ?? '' }}" autocomplete="off">
            </label>
            <label for="stock-producto">Stock
                <select id="stock-producto" name="stock">
                    <option value="" {{ ($stockFiltro ?? '') === '' ? 'selected' : '' }}>Todos</option>
                    <option value="sin_stock" {{ ($stockFiltro ?? '') === 'sin_stock' ? 'selected' : '' }}>Sin stock</option>
                    <option value="con_stock" {{ ($stockFiltro ?? '') === 'con_stock' ? 'selected' : '' }}>Con stock</option>
                </select>
            </label>
            <label for="activo-producto">Activo
                <select id="activo-producto" name="activo">
                    <option value="">Todos</option>
                    <option value="1" {{ ($activoFiltro ?? '') === '1' ? 'selected' : '' }}>Activos</option>
                    <option value="0" {{ ($activoFiltro ?? '') === '0' ? 'selected' : '' }}>Inactivos</option>
                </select>
            </label>
            @if ($listasPreciosHabilitadas)
            <div class="col-md-2 filtro-lista-precio">
                <label class="form-label">Lista</label>
                <select
                    id="lista-global"
                    class="form-select">
                    @foreach($listasPrecios as $lista)
                        <option
                            value="{{ $lista['id'] }}" {{ $loop->first ? 'selected' : '' }}> {{ $lista['nombre'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            </div>
            <div class="filtros-acciones">
                <button type="button" id="limpiar-productos">Limpiar</button>
            </div>
        </form>

        <div id="listado-productos">
        @fragment('listado')
        <div class="fill-panel">
        <table>
            <thead>
                <tr>
                    <x-tabla-encabezado-ordenable campo="id" etiqueta="ID" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="codigo" etiqueta="Codigo" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="nombre" etiqueta="Nombre" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="costo_principal" etiqueta="Costo" :sort="$sort" :direction="$direction" />
                    @if ($listasPreciosHabilitadas)
                        <x-tabla-encabezado-ordenable campo="precios" etiqueta="Precios" :sort="$sort" :direction="$direction" />
                    @endif
                    <x-tabla-encabezado-ordenable campo="stock" etiqueta="Stock" :sort="$sort" :direction="$direction" />
                    @if ($stockGeneralHabilitado)
                        <x-tabla-encabezado-ordenable campo="tipo" etiqueta="Tipo" :sort="$sort" :direction="$direction" />
                    @endif
                    <x-tabla-encabezado-ordenable campo="activo" etiqueta="Activo" :sort="$sort" :direction="$direction" />
                    <th class="acciones-columna">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($productos as $producto)
                    <tr>
                        <td>{{ $producto['id'] ?? '' }}</td>
                        <td>{{ $producto['cod_barras'] ?? '' }}</td>
                        <td>{{ $producto['nombre'] ?? '' }}</td>
                        <td>{{ $producto['costo_principal_formateado'] ?? '' }}</td>
                        @if ($listasPreciosHabilitadas)
                            <td class="precio-lista" data-listas='@json($producto["listas_producto"])'>
                                <div class="precio-lista-valor sin-precio">SIN PRECIO</div>
                            </td>
                        @endif
                        <td>
                            {{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimal((string) ($producto['stock_cantidad'] ?? 0)) }}
                            {{ \Ventas\Core\Domain\Servicios\PresentacionVisual::unidad($producto['stock_unidad'] ?? '') }}
                        </td>
                        @if ($stockGeneralHabilitado)
                            <td>
                                <x-badge-tipo-stock :asociado="($producto['tipo_stock_etiqueta'] ?? '') === 'Asociado'" />
                            </td>
                        @endif
                        <td>
                            <input
                                class="erp-switch-control"
                                type="checkbox"
                                role="switch"
                                data-activo-producto="{{ $producto['id'] ?? 0 }}"
                                aria-label="Cambiar estado de {{ $producto['nombre'] ?? 'producto' }}"
                                @checked((bool) ($producto['activo'] ?? true))
                            >
                        </td>
                        <td class="acciones">
                            <div class="acciones-contenido">
                                <button type="button" data-editar-producto="{{ $producto['id'] ?? 0 }}">Editar</button>
                                @if (($producto['puede_eliminar'] ?? false) === true)
                                    <button type="button" class="btn-light-action" data-eliminar-producto="{{ $producto['id'] ?? 0 }}">Eliminar</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 7 + ($stockGeneralHabilitado ? 1 : 0) + ($listasPreciosHabilitadas ? 1 : 0) }}">Busca por codigo o nombre.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div data-paginacion>
            {{ $productos->links() }}
        </div>
        @endfragment
        </div>
</div>

<div class="modal fade" tabindex="-1" id="panelProducto" aria-labelledby="panelProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="panelProductoLabel">Nuevo Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
        <form id="form-producto">
            <input id="producto-id" type="hidden">
            <input id="producto-costo-principal" name="precio_costo_principal" type="hidden">
            <input id="producto-precio" name="precio" type="hidden">
            <input id="producto-activo-form" name="activo" type="hidden" value="1">

            <div class="producto-form-grid">
                <label>Codigo de barras <input id="producto-codigo" name="codigo_barras" type="text" required autocomplete="off"><span id="error-producto-codigo" class="form-error-inline" aria-live="polite"></span></label>
                <label>Descripcion <input id="producto-nombre" name="nombre" type="text" required autocomplete="off"></label>
                <label id="grupo-costo-producto">Costo <input id="producto-costo" name="precio_costo" type="number" min="0.001" step="0.001" required></label>
                <label id="grupo-moneda-producto">Moneda
                    <select id="producto-moneda" name="moneda_costo" required>
                        @foreach (($configuracionMonedas['monedas'] ?? []) as $moneda)
                            <option
                                value="{{ $moneda['codigo'] }}"
                                @selected(($moneda['es_base'] ?? false) === true)
                            >
                                {{ $moneda['codigo'] }} - {{ $moneda['nombre'] }} ({{ $moneda['simbolo'] }})
                            </option>
                        @endforeach
                    </select>
                </label>

                @if ($stockGeneralHabilitado)
                    <fieldset class="producto-stock-tipo producto-form-full" aria-label="Tipo de stock">
                        <legend>Tipo de stock</legend>
                        <div class="stock-type-grid">
                            <label class="stock-type-option active" data-stock-type-option="general"><input type="radio" name="tipo_stock_producto" value="general" required checked><span>Stock General</span></label>
                            <label class="stock-type-option" data-stock-type-option="unico"><input type="radio" name="tipo_stock_producto" value="unico" required><span>Stock Unico</span></label>
                        </div>
                    </fieldset>
                @else
                    <input name="tipo_stock_producto" type="hidden" value="unico">
                @endif
            </div>

            @if ($stockGeneralHabilitado)
                <div id="producto-stock-panel" class="producto-stock-panel">
                    <div id="bloque-stock-general" class="producto-form-grid">
                        <div class="stock-search-wrap producto-form-full">
                            <label for="buscarStockGeneral">Stock asociado</label>
                            <input
                                type="text"
                                id="buscarStockGeneral"
                                name="buscar_stock_general"
                                autocomplete="off"
                                placeholder="Buscar stock general..."
                                class="form-control"
                            >
                            <input id="id_stock" name="id_stock" type="hidden">
                            <div id="producto-stock-resultados" class="stock-search-results" hidden></div>
                            <small id="costo-stock-informativo" class="text-muted">Costo del producto: {{ $configuracionMonedas['cero_formateado'] ?? '' }}</small>
                        </div>
                        <label id="grupo-factor">Factor conversion <input id="producto-factor" name="factor_conversion" type="number" min="0.0001" step="0.0001" value="1"></label>
                    </div>
                    <div id="bloque-stock-unico" class="producto-stock-aviso" style="display:none;">
                        <div>Se creara automaticamente un stock exclusivo para este producto.</div>
                        <small id="costo-stock-unico" class="text-muted">Costo: {{ $configuracionMonedas['cero_formateado'] ?? '' }}</small>
                    </div>
                </div>
            @else
                <input id="id_stock" name="id_stock" type="hidden">
                <input id="producto-factor" name="factor_conversion" type="hidden" value="1">
            @endif
            @if ($listasPreciosHabilitadas)
                <hr>
                <h5>Listas de precios</h5>
                <div id="listas-precios-producto"></div>
            @else
                <div id="listas-precios-producto" hidden></div>
            @endif

            <div class="acciones">
                <button type="submit">Guardar</button>
                <button type="button" class="btn-light-action" id="limpiar-form-producto">Cancelar</button>
                <span id="estado-producto"></span>
            </div>
        </form>
            </div>
        </div>
    </div>
</div>
<x-listado-ajax />
@endsection

@push('scripts')
<script>
        const configuracionMonedas = @json($configuracionMonedas);
        const monedasDisponibles = Array.isArray(configuracionMonedas.monedas)
            ? configuracionMonedas.monedas
            : [];
        const codigoMonedaPrincipal = String(configuracionMonedas.moneda_principal || '');
        const simboloMonedaPrincipal = String(configuracionMonedas.simbolo_principal || '');
        const decimalesMonedaPrincipal = Number(configuracionMonedas.decimales_principal ?? 2);
        const separadorDecimalPrincipal = String(configuracionMonedas.separador_decimal_principal || ',');
        const separadorMilesPrincipal = String(configuracionMonedas.separador_miles_principal || '.');
        const posicionSimboloPrincipal = String(configuracionMonedas.posicion_simbolo_principal || 'antes');
        const listasPreciosDisponibles = @json($listasPrecios ?? []);
        const stockGeneralHabilitado = @json($stockGeneralHabilitado);
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const tablaProductos = document.querySelector('.productos-screen tbody');
        const formProducto = document.getElementById('form-producto');
        const estadoProducto = document.getElementById('estado-producto');
        const errorCodigoProducto = document.getElementById('error-producto-codigo');
        let listadoAjaxProductos = null;
        const numero = (valor, defecto = 0) => {
            const n = Number.parseFloat(String(valor ?? '').replace(',', '.'));
            return Number.isFinite(n) ? n : defecto;
        };
        const moneda = document.getElementById('producto-moneda');
        const grupoCostoProducto = document.getElementById('grupo-costo-producto');
        const grupoMonedaProducto = document.getElementById('grupo-moneda-producto');
        const costo = document.getElementById('producto-costo');
        const costoPrincipal = document.getElementById('producto-costo-principal');
        const precio = document.getElementById('producto-precio');
        const factor = document.getElementById('producto-factor');
        const stockSelect = document.getElementById('id_stock');
        const stockBuscar = document.getElementById('buscarStockGeneral');
        const stockResultados = document.getElementById('producto-stock-resultados');
        const bloqueStockGeneral = document.getElementById('bloque-stock-general');
        const bloqueStockUnico = document.getElementById('bloque-stock-unico');
        const radiosTipoStock = document.querySelectorAll('input[name="tipo_stock_producto"]');
        const opcionesTipoStock = document.querySelectorAll('[data-stock-type-option]');
        const grupoFactor =document.getElementById('grupo-factor');
        const costoStockUnico = document.getElementById('costo-stock-unico');
        let stocksGeneralesCargados = false;
        let stocksGeneralesActuales = [];
        let indiceStockActivo = -1;

        const tipoStockSeleccionado = () => {
            const radio = document.querySelector('input[name="tipo_stock_producto"]:checked');
            const tipo = stockGeneralHabilitado && radio !== null
                ? String(radio.value).trim().toLowerCase()
                : 'unico';

            return tipo;
        };

        const monedaConfigurada = (codigo) => monedasDisponibles.find(
            (item) => String(item.codigo || '') === String(codigo || '')
        );

        const convertirAPrincipal = (importe, codigo) => {
            const seleccionada = monedaConfigurada(codigo);
            const conversion = Math.max(0, numero(seleccionada?.valor_conversion, 0));
            const convertido = Math.max(0, numero(importe)) * conversion;

            return convertido;
        };

        const formatearMonedaPrincipal = (importe) => {
            const valor = Math.max(0, numero(importe));
            const partes = valor.toFixed(decimalesMonedaPrincipal).split('.');
            const entero = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, separadorMilesPrincipal);
            const decimal = decimalesMonedaPrincipal > 0
                ? `${separadorDecimalPrincipal}${partes[1]}`
                : '';
            const numeroFormateado = `${entero}${decimal}`;
            const resultado = posicionSimboloPrincipal === 'despues'
                ? `${numeroFormateado} ${simboloMonedaPrincipal}`.trim()
                : `${simboloMonedaPrincipal} ${numeroFormateado}`.trim();

            return resultado;
        };

        const seleccionarStockGeneral = (stock) => {
            const descripcion = document.getElementById('producto-nombre');
            const costoStock = stock.costo_origen ?? stock.precio_costo ?? '';
            stockSelect.value = stock.id || '';
            stockBuscar.value = stock.nombre || '';
            descripcion.value = stock.nombre || '';
            costo.value = costoStock;
            moneda.value = stock.moneda_costo || codigoMonedaPrincipal;
            stockResultados.innerHTML = '';
            stockResultados.hidden = true;
            indiceStockActivo = -1;
            recalcularPrecio();
            descripcion.focus();
            descripcion.setSelectionRange(descripcion.value.length, descripcion.value.length);
        };

        const actualizarStockActivo = () => {
            if (stockResultados !== null) {
                stockResultados.querySelectorAll('.stock-search-option').forEach((opcion, indice) => {
                    opcion.classList.toggle('active', indice === indiceStockActivo);
                });
            }
        };

        const actualizarTipoStock = async (tipoForzado = '') => {
            const tipo = stockGeneralHabilitado && typeof tipoForzado === 'string' && tipoForzado !== ''
                ? tipoForzado.toLowerCase()
                : tipoStockSeleccionado();
            const esGeneral = tipo === 'general';

            if (stockGeneralHabilitado) {
                bloqueStockGeneral.style.display = esGeneral ? 'grid' : 'none';
                bloqueStockUnico.style.display = esGeneral ? 'none' : 'grid';
                opcionesTipoStock.forEach((opcion) =>
                    opcion.classList.toggle('active', opcion.dataset.stockTypeOption === tipo)
                );
                stockSelect.disabled = !esGeneral;
                stockBuscar.disabled = !esGeneral;
                grupoCostoProducto.style.display = esGeneral ? 'none' : '';
                grupoMonedaProducto.style.display = esGeneral ? 'none' : '';
                costo.readOnly = esGeneral;
                moneda.style.pointerEvents = esGeneral ? 'none' : '';
                moneda.tabIndex = esGeneral ? -1 : 0;
                grupoFactor.style.display = esGeneral ? '' : 'none';
                factor.disabled = !esGeneral;

                if (esGeneral) {
                    if (stockBuscar.value.trim() !== '') {
                        await cargarStocksGenerales(stockBuscar.value.trim());
                    }
                    window.setTimeout(() => {
                        stockBuscar.focus();
                    }, 60);
                } else {
                    stockSelect.value = '';
                    stockBuscar.value = '';
                    stocksGeneralesActuales = [];
                    indiceStockActivo = -1;
                    stockResultados.innerHTML = '';
                    stockResultados.hidden = true;
                    factor.value = '1';
                }
            } else {
                stockSelect.value = '';
                factor.value = '1';
                grupoCostoProducto.style.display = '';
                grupoMonedaProducto.style.display = '';
                costo.readOnly = false;
                moneda.style.pointerEvents = '';
                moneda.tabIndex = 0;
            }
            recalcularPrecio();
            recalcularPreciosListas();
        };

        const cargarStocksGenerales = async (texto = '') => {
            const busqueda = texto.trim();
            const respuesta = await fetch(`{{ url('/stock/autocompletar') }}?q=${encodeURIComponent(busqueda)}`);
            const stocks = await respuesta.json();
            const generales = Array.isArray(stocks) ? stocks.filter((stock) => String(stock.tipo_stock || stock.stock_tipo_stock || 'GENERAL').toUpperCase() === 'GENERAL') : [];
            stocksGeneralesActuales = generales;
            indiceStockActivo = generales.length > 0 ? 0 : -1;
            stockResultados.innerHTML = '';

            generales.forEach((stock, indice) => {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'stock-search-option';
                boton.dataset.stockIndex = String(indice);
                boton.innerHTML = `<span>${stock.nombre || 'Stock'}</span><span class="stock-search-meta">${window.sistemaPresentacionVisual.decimal(stock.cantidad || 0)} ${window.sistemaPresentacionVisual.unidad(stock.unidad)}</span>`;
                boton.addEventListener('click', () => seleccionarStockGeneral(stock));
                stockResultados.appendChild(boton);
            });
            actualizarStockActivo();

            if (generales.length === 0) {
                stockResultados.innerHTML = '<div class="stock-search-meta px-2 py-1">Sin stocks generales.</div>';
            }

            stockResultados.hidden = false;
            stocksGeneralesCargados = true;
        };

        const validarProductoSimple = () => {
            const tipo = tipoStockSeleccionado();
            let mensaje = '';

            if (document.getElementById('producto-codigo').value.trim() === '') {
                mensaje = 'El codigo es obligatorio.';
            } else if (document.getElementById('producto-nombre').value.trim() === '') {
                mensaje = 'La descripcion es obligatoria.';
            } else if (numero(costo.value) <= 0) {
                mensaje = 'El costo debe ser mayor que cero.';
            } else if (monedaConfigurada(moneda.value) === undefined) {
                mensaje = 'La moneda es obligatoria.';
            } else if (!['general', 'unico'].includes(tipo)) {
                mensaje = 'Seleccione el tipo de stock.';
            } else if (tipo === 'general' && stockSelect.value === '') {
                mensaje = 'Seleccione un stock general.';
            } else if (tipo === 'general' && numero(factor.value) <= 0) {
                mensaje = 'El factor debe ser mayor que cero.';
            }

            return mensaje;
        };

        const recalcularPrecio = () => {
            const valorCosto = Math.max(0, numero(costo.value));
            const costoConvertido = convertirAPrincipal(valorCosto, moneda.value);
            const tipo = tipoStockSeleccionado();
            const valorFactor = tipo === 'general' ? Math.max(0.0001, numero(factor.value, 1)) : 1;
            const costoProducto = costoConvertido * valorFactor;
            if (costoStockUnico !== null) {
                costoStockUnico.textContent = `Costo: ${formatearMonedaPrincipal(costoProducto)}`;
            }
            if (tipo === 'general') {
                const costoStockInformativo = document.getElementById('costo-stock-informativo');

                if (costoStockInformativo !== null) {
                    costoStockInformativo.textContent = `Costo del producto: ${formatearMonedaPrincipal(costoProducto)}`;
                }
            }
            costoPrincipal.value = costoProducto.toFixed(3);
        };

        const precioListaCalculado = (porcentaje) => {
            const valorCosto = Math.max(0, numero(costo.value));
            const tipo = tipoStockSeleccionado();
            const valorFactor = tipo === 'general' ? Math.max(0.0001, numero(factor.value, 1)) : 1;
            const costoConvertido = convertirAPrincipal(valorCosto, moneda.value);
            const costoProducto = costoConvertido * valorFactor;
            const precioLista = costoProducto * (1 + (porcentaje / 100));

            return formatearMonedaPrincipal(precioLista);
        };

        const recalcularPrecioLista = (fila) => {
            const porcentaje = fila.querySelector('.porcentaje-lista');
            const precioLista = fila.querySelector('.precio-lista');

            if (porcentaje === null) {
                precioLista.value = precioListaCalculado(0);
            } else {
                const valorPorcentaje = porcentaje.value.trim();

                if (valorPorcentaje === '') {
                    precioLista.value = 'SIN PRECIO EN ESTA LISTA';
                } else {
                    precioLista.value = precioListaCalculado(numero(valorPorcentaje));
                }
            }
        };

        const recalcularPreciosListas = () => {
            document.querySelectorAll('.lista-precio-item').forEach((fila) => {
                recalcularPrecioLista(fila);
            });
        };

        const renderizarListasPrecios = (precios = []) => {
            const contenedor = document.getElementById('listas-precios-producto');
            const preciosPorLista = {};
            contenedor.innerHTML = '';

            precios.forEach((precioLista) => {
                preciosPorLista[Number(precioLista.id)] = precioLista;
            });

            listasPreciosDisponibles.forEach((lista) => {
                const datosPrecio = preciosPorLista[Number(lista.id)] || {};
                const porcentaje = datosPrecio.porcentaje ?? '';
                const tienePorcentaje = porcentaje !== '' && porcentaje !== null;
                const precioTexto = tienePorcentaje
                    ? formatearMonedaPrincipal(numero(datosPrecio.precio))
                    : 'SIN PRECIO';
                const fila = document.createElement('div');
                fila.className = 'lista-precio-item';
                fila.innerHTML = `
                    <div class="lista-precio-titulo">
                        <strong>${lista.nombre}</strong>
                    </div>
                    <div class="lista-precio-contenido">
                        <label>Ganancia (%)</label>
                        <input
                            type="number"
                            class="form-control porcentaje-lista"
                            data-lista="${lista.id}"
                            name="listas[${lista.id}][porcentaje]"
                            value="${window.sistemaPresentacionVisual.decimalEntrada(porcentaje)}"
                            min="-100"
                            step="any"
                        >
                        <label>Precio</label>
                        <input
                            type="text"
                            class="form-control precio-lista"
                            readonly
                            value="${precioTexto}"
                        >
                    </div>
                    <hr>
                `;
                contenedor.appendChild(fila);
                const porcentajeInput = fila.querySelector('.porcentaje-lista');
                if (porcentajeInput !== null) {
                    porcentajeInput.addEventListener('input', () => {
                        recalcularPrecioLista(fila);
                    });
                }
            });
        };

        const actualizarPreciosListaGlobal = () => {
            const selectorLista = document.getElementById('lista-global');
            const idLista = selectorLista ? selectorLista.value : '';
            const nombreLista = selectorLista && selectorLista.selectedOptions.length > 0 ? selectorLista.selectedOptions[0].textContent.trim() : '';

            tablaProductos.querySelectorAll('td.precio-lista').forEach((celda) => {
                const listas = JSON.parse(celda.dataset.listas || '[]');
                const precio = celda.querySelector('.precio-lista-valor');
                const lista = listas.find((item) => String(item.id ?? item.id_lista ?? '') === idLista)
                    || listas.find((item) => String(item.nombre ?? '').trim() === nombreLista);
                const precioTexto = lista ? String(lista.precio ?? '').trim() : '';
                const valor = lista ? Number(lista.precio_numero ?? lista.valor ?? 0) : 0;
                const tienePrecioTexto = precioTexto !== '' && !precioTexto.toUpperCase().includes('SIN PRECIO');

                if (valor > 0) {
                    precio.textContent = formatearMonedaPrincipal(valor);
                    precio.classList.remove('sin-precio');
                } else if (tienePrecioTexto) {
                    precio.textContent = precioTexto;
                    precio.classList.remove('sin-precio');
                } else {
                    precio.textContent = 'SIN PRECIO';
                    precio.classList.add('sin-precio');
                }
            });
        };

        const refrescarProductos = async () => {
            if (listadoAjaxProductos !== null) {
                await listadoAjaxProductos.actualizar();
            }
        };

        const limpiarErroresProducto = () => {
            estadoProducto.textContent = '';
            errorCodigoProducto.textContent = '';
            errorCodigoProducto.classList.remove('is-visible');
            document.getElementById('producto-codigo').classList.remove('campo-codigo-error');
        };

        const limpiarProducto = () => {
            formProducto.reset();
            document.getElementById('producto-id').value = '';
            document.getElementById('producto-factor').value = '1';
            document.getElementById('producto-moneda').value = codigoMonedaPrincipal;
            document.getElementById('producto-activo-form').value = '1';

            if (stockGeneralHabilitado) {
                document.querySelector('input[name="tipo_stock_producto"][value="general"]').checked = true;
            }
            document.getElementById('panelProductoLabel').textContent = 'Nuevo Producto';
            limpiarErroresProducto();
            actualizarTipoStock(stockGeneralHabilitado ? 'general' : 'unico');
            renderizarListasPrecios([]);
            recalcularPrecio();
            recalcularPreciosListas();
        };

        const abrirProducto = async (item, mostrarModal = true) => {
            const id = Number(item.id || 0);
            let producto = item;

            if (id > 0) {
                const respuesta = await fetch(`{{ url('/productos') }}/${id}`);
                const payload = await respuesta.json();
                producto = payload.producto || item;
            }

            document.getElementById('producto-id').value = producto.id || '';
            document.getElementById('panelProductoLabel').textContent = id > 0 ? 'Editar Producto' : 'Nuevo Producto';
            document.getElementById('producto-codigo').value = producto.codigo_barras || producto.cod_barras || '';
            document.getElementById('producto-nombre').value = producto.nombre || '';
            document.getElementById('producto-costo').value = window.sistemaPresentacionVisual.decimalEntrada(
                producto.precio_costo || producto.stock_costo_origen || producto.stock_precio_costo || 0
            );
            document.getElementById('producto-moneda').value = producto.moneda_costo || producto.stock_moneda_costo || codigoMonedaPrincipal;
            document.getElementById('producto-costo-principal').value = window.sistemaPresentacionVisual.decimalEntrada(
                producto.precio_costo_principal || producto.stock_precio_costo || 0
            );
            document.getElementById('producto-precio').value = window.sistemaPresentacionVisual.decimalEntrada(
                producto.precio || producto.precio_final || 0
            );
            const tipoStockPersistido = (producto.stock_tipo_stock || producto.tipo_stock || '') === 'propio'
                ? 'unico'
                : (producto.id_stock ? 'general' : 'unico');
            const tipoStock = stockGeneralHabilitado ? tipoStockPersistido : 'unico';

            if (stockGeneralHabilitado) {
                document.querySelector(`input[name="tipo_stock_producto"][value="${tipoStock}"]`).checked = true;
            }
            await actualizarTipoStock(tipoStock);
            document.getElementById('id_stock').value = tipoStock === 'general' ? (producto.id_stock || '') : '';

            if (stockBuscar !== null) {
                stockBuscar.value = tipoStock === 'general' ? (producto.stock_nombre || '') : '';
            }
            document.getElementById('producto-factor').value = stockGeneralHabilitado
                ? window.sistemaPresentacionVisual.decimalEntrada(producto.factor_conversion || 1)
                : '1';
            document.getElementById('producto-activo-form').value = producto.activo === true
                || Number(producto.activo) === 1 ? '1' : '0';
            recalcularPrecio();
            renderizarListasPrecios(producto.listas_precios || []);
            recalcularPreciosListas();

            if (mostrarModal) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('panelProducto')).show();
            }

            return producto;
        };

        const selectorListaGlobal = document.getElementById('lista-global');
        if (selectorListaGlobal !== null) {
            selectorListaGlobal.addEventListener('change', actualizarPreciosListaGlobal);
        }
        document.getElementById('producto-codigo').addEventListener('input', () => {
            errorCodigoProducto.textContent = '';
            errorCodigoProducto.classList.remove('is-visible');
            document.getElementById('producto-codigo').classList.remove('campo-codigo-error');
        });
        document.getElementById('limpiar-form-producto').addEventListener('click', () => {
            limpiarProducto();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('panelProducto')).hide();
        });
        radiosTipoStock.forEach((radio) => {
            radio.addEventListener('change', () => {
                actualizarTipoStock(radio.value);
            });
        });
        document.getElementById('panelProducto').addEventListener('shown.bs.modal', actualizarTipoStock);
        let esperaStockProducto = null;
        if (stockGeneralHabilitado) {
            stockBuscar.addEventListener('input', () => {
                stockSelect.value = '';
                window.clearTimeout(esperaStockProducto);
                esperaStockProducto = window.setTimeout(() => cargarStocksGenerales(stockBuscar.value.trim()), 120);
            });
            stockBuscar.addEventListener('focus', () => {
                cargarStocksGenerales(stockBuscar.value.trim());
            });
            stockBuscar.addEventListener('keydown', (event) => {
                const hayResultados = !stockResultados.hidden && stocksGeneralesActuales.length > 0;

                if (hayResultados && event.key === 'ArrowDown') {
                    event.preventDefault();
                    indiceStockActivo = Math.min(indiceStockActivo + 1, stocksGeneralesActuales.length - 1);
                    actualizarStockActivo();
                }

                if (hayResultados && event.key === 'ArrowUp') {
                    event.preventDefault();
                    indiceStockActivo = Math.max(indiceStockActivo - 1, 0);
                    actualizarStockActivo();
                }

                if (hayResultados && event.key === 'Enter' && indiceStockActivo >= 0) {
                    event.preventDefault();
                    seleccionarStockGeneral(stocksGeneralesActuales[indiceStockActivo]);
                }

                if (event.key === 'Escape') {
                    stockResultados.hidden = true;
                }
            });
            document.addEventListener('click', (event) => {
                if (!event.target.closest('.stock-search-wrap')) {
                    stockResultados.hidden = true;
                }
            });
        }
        [costo, moneda, factor].forEach((elemento) => {
            elemento.addEventListener('input', () => {
                recalcularPrecio();
                recalcularPreciosListas();
            });
            elemento.addEventListener('change', () => {
                recalcularPrecio();
                recalcularPreciosListas();
            });
        });
        const botonNuevoProducto = document.querySelector('[data-bs-target="#panelProducto"]');
        if (botonNuevoProducto !== null) {
            botonNuevoProducto.addEventListener('click', () => {
                abrirNuevoProducto();
            });
        }
        document.addEventListener('click', (event) => {
            const enlaceNuevo = event.target.closest('a[href$="#nuevo"]');

            if (enlaceNuevo && enlaceNuevo.href.includes('/productos')) {
                event.preventDefault();
                window.history.replaceState(null, '', enlaceNuevo.href);
                abrirNuevoProducto();
            }
        });
        const abrirNuevoProducto = () => {
            limpiarProducto();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('panelProducto')).show();
        };

        const abrirNuevoProductoDesdeHash = () => {
            if (window.location.hash === '#nuevo') {
                abrirNuevoProducto();
            }
        };

        abrirNuevoProductoDesdeHash();
        window.addEventListener('hashchange', abrirNuevoProductoDesdeHash);

        const datosProductoFormulario = () => {
            const datos = new FormData(formProducto);
            const tipoProducto = tipoStockSeleccionado();
            datos.set('tipo_stock_producto', tipoProducto);

            if (!stockGeneralHabilitado) {
                datos.set('id_stock', '');
                datos.set('factor_conversion', '1');
            }

            return datos;
        };

        tablaProductos.addEventListener('change', async (event) => {
            const control = event.target.closest('[data-activo-producto]');

            if (control) {
                const id = Number(control.dataset.activoProducto || 0);
                const activoAnterior = ! control.checked;
                control.disabled = true;

                try {
                    const datos = new FormData();
                    datos.set('activo', control.checked ? '1' : '0');
                    datos.set('_method', 'PATCH');
                    const respuesta = await window.operacionesERP.solicitar(`{{ url('/productos') }}/${id}/activo`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: datos,
                    });
                    const payload = await respuesta.json();
                    const mensaje = payload.mensaje || (respuesta.ok ? 'Producto actualizado.' : 'No se pudo actualizar.');

                    if (respuesta.ok) {
                        control.disabled = false;
                        inactivos.textContent = String(
                            document.querySelectorAll('[data-activo-producto]:not(:checked)').length
                        );
                    } else {
                        control.checked = activoAnterior;
                        control.disabled = false;
                    }

                    window.mostrarAlertaGlobal(mensaje, respuesta.ok ? 'exito' : 'error');
                } catch (error) {
                    control.checked = activoAnterior;
                    control.disabled = false;
                    window.mostrarAlertaGlobal('No se pudo actualizar el producto.', 'error');
                }
            }
        });

        tablaProductos.addEventListener('click', async (event) => {
            const boton = event.target.closest('[data-editar-producto]');
            const eliminar = event.target.closest('[data-eliminar-producto]');

            if (boton) {
                await abrirProducto({ id: boton.dataset.editarProducto });
            }

            if (eliminar && window.confirm('¿Eliminar este producto?')) {
                const respuesta = await window.operacionesERP.solicitar(`{{ url('/productos') }}/${eliminar.dataset.eliminarProducto}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                });
                const payload = await respuesta.json();
                window.mostrarAlertaGlobal(
                    payload.mensaje || (respuesta.ok ? 'Producto eliminado.' : 'No se pudo eliminar.'),
                    respuesta.ok ? 'exito' : 'error'
                );

                if (respuesta.ok) {
                    await refrescarProductos();
                }
            }
        });

        const mostrarErrorProducto = (mensaje, forzarCodigo = false) => {
            const esCodigo = forzarCodigo || /c(o|ó)digo|cod_barras|codigo_barras/i.test(mensaje);
            const texto = esCodigo ? `⚠ ${mensaje}` : mensaje;

            if (esCodigo) {
                errorCodigoProducto.textContent = texto;
                errorCodigoProducto.classList.add('is-visible');
                document.getElementById('producto-codigo').classList.add('campo-codigo-error');
            } else {
                window.mostrarAlertaGlobal(mensaje, 'error');
            }
        };

        const mensajeErrorProducto = (payload) => {
            const obtenerPrimerMensaje = (valor) => {
                let mensaje = '';

                if (typeof valor === 'string') {
                    mensaje = valor;
                } else if (Array.isArray(valor)) {
                    mensaje = valor.flat().find((item) => typeof item === 'string' && item.trim() !== '') || '';
                } else if (valor && typeof valor === 'object') {
                    mensaje = Object.values(valor).flat().find((item) => typeof item === 'string' && item.trim() !== '') || '';
                }

                return mensaje;
            };
            const fuentes = [payload?.mensaje, payload?.message, payload?.errors, payload?.errores, payload?.error];
            let mensaje = '';

            for (const fuente of fuentes) {
                if (mensaje === '') {
                    mensaje = obtenerPrimerMensaje(fuente);
                }
            }

            if (/c(o|ó)digo|cod_barras|codigo_barras/i.test(mensaje) && /duplic|existe|uso|unique|integrity/i.test(mensaje)) {
                mensaje = 'El código de barras ya está en uso.';
            }

            if (mensaje === '') {
                mensaje = 'No se pudo guardar el producto.';
            }

            return mensaje;
        };

        formProducto.addEventListener('submit', async (event) => {
            event.preventDefault();
            const id = document.getElementById('producto-id').value;
            const errorValidacion = validarProductoSimple();
            const botonGuardar = formProducto.querySelector('button[type="submit"]');
            recalcularPrecio();
            estadoProducto.textContent = '';

            if (errorValidacion !== '') {
                mostrarErrorProducto(errorValidacion);
                return;
            }

            botonGuardar.disabled = true;

            try {
                const datos = datosProductoFormulario();
                const url = id === '' ? '{{ url('/productos') }}' : `{{ url('/productos') }}/${id}`;

                if (id !== '') {
                    datos.append('_method', 'PUT');
                }

                const respuesta = await window.operacionesERP.solicitar(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: datos,
                });
                let payload = {};

                try {
                    payload = await respuesta.json();
                } catch (errorJson) {
                    payload = {};
                }

                const falloLogico = payload?.success === false || payload?.ok === false;

                const huboError = !respuesta.ok || falloLogico;

                if (huboError) {

                    const mensaje = mensajeErrorProducto(payload);

                    const esDuplicado =
                        respuesta.status === 409
                        || respuesta.status === 422
                        || /duplic|existe|uso|unique|integrity/i.test(JSON.stringify(payload));

                    mostrarErrorProducto(
                        esDuplicado ? 'El código de barras ya está en uso.' : mensaje,
                        esDuplicado
                    );

                } else {



                    bootstrap.Modal.getOrCreateInstance(
                        document.getElementById('panelProducto')
                    ).hide();

                    try {
                        await refrescarProductos();
                    } catch (errorRefresco) {
                        window.location.reload();
                    }

                }
            } catch (error) {
                mostrarErrorProducto('No se pudo guardar el producto.');
            } finally {
                botonGuardar.disabled = false;
            }
        });
    listadoAjaxProductos = window.crearListadoAjax({
        formulario: '#form-productos',
        contenedor: '#listado-productos',
        limpiar: '#limpiar-productos',
        filtrosInmediatos: 'select:not(#lista-global)',
        filtrosConDemora: 'input[type="search"]',
        despuesActualizar: actualizarPreciosListaGlobal,
    });
    actualizarPreciosListaGlobal();
</script>
@endpush
