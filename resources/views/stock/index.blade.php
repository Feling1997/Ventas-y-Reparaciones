@extends('layouts.app')

@section('titulo', 'Stock')

@section('contenido')
<style>
    #panelStock .modal-dialog {
        max-width: 700px;
    }

    #panelStock .modal-content {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .28);
    }

    #panelStock .modal-header,
    #panelStock .modal-body {
        padding: .75rem .9rem;
    }

    #form-stock-edicion {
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

    .stock-screen .module-header {
        align-items: center;
        display: flex;
        gap: .75rem;
        justify-content: space-between;
    }

    .stock-screen .module-header .resumen{
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.6rem;
        width:100%;
    }

    .stock-screen .module-header .dato{
        width:100%;
        min-height:54px;
    }

    .stock-screen .module-toolbar {
        align-items: center;
        display: flex;
        flex: 0 0 auto;
        gap: .5rem;
    }

    .stock-screen .filter-strip {
        align-items: end;
        display: flex;
        gap: .5rem;
    }

    .stock-screen .filtros-campos {
        align-items: end;
        display: flex;
        flex: 1 1 auto;
        gap: .5rem;
        min-width: 0;
    }

    .stock-screen .filtros-campos > label {
        flex: 1 1 0;
        min-width: 0;
    }

    .stock-screen .filtros-acciones {
        flex: 0 0 auto;
        margin-left: auto;
    }

    .stock-screen .filtros-acciones button {
        min-width: 0;
        white-space: nowrap;
        width: auto;
    }

    .stock-screen th.acciones-columna,
    .stock-screen td.acciones {
        display: table-cell;
        text-align: right;
        vertical-align: middle;
        white-space: nowrap;
        width: 1%;
    }

    .stock-screen td.acciones {
        margin: 0;
    }

    .stock-screen .acciones-contenido {
        align-items: center;
        border: 0;
        display: inline-flex;
        gap: .4rem;
        justify-content: flex-end;
        margin: 0;
        white-space: nowrap;
    }

    #form-stock-edicion > .acciones {
        justify-content: flex-end;
        margin-bottom: 0;
    }

    #modalActualizarStock .modal-dialog {
        max-width: 420px;
    }

    #modalActualizarStock .actualizar-stock-resumen {
        background: var(--erp-bg);
        border: 1px solid var(--erp-border);
        border-radius: 8px;
        margin-bottom: .75rem;
        padding: .65rem .75rem;
    }

    #modalActualizarStock .actualizar-stock-resumen strong,
    #modalActualizarStock .actualizar-stock-resumen span {
        display: block;
    }

    #form-actualizar-stock {
        display: grid;
        gap: .65rem;
    }

    #form-actualizar-stock .modal-actions {
        align-items: center;
        display: flex;
        gap: .5rem;
        justify-content: flex-end;
    }

    #estado-actualizar-stock:empty {
        display: none;
    }

    .stock-cantidad-informacion {
        background: var(--erp-bg);
        border: 1px solid var(--erp-border);
        border-radius: 8px;
        display: grid;
        gap: .2rem;
        padding: .55rem .65rem;
    }

    .stock-cantidad-informacion strong {
        font-size: 1rem;
    }

    .stock-alert-summary {
        background: transparent;
        border: 0;
        color: inherit;
        display: block;
        padding: 0;
        text-align: left;
        width: 100%;
    }

    #modalAlertasStock .modal-dialog {
        max-width: 680px;
    }

    .stock-alertas-toolbar {
        align-items: center;
        display: flex;
        gap: .5rem;
        justify-content: space-between;
        margin-bottom: .65rem;
    }

    .stock-alertas-lista {
        display: grid;
        gap: .55rem;
        max-height: min(62vh, 560px);
        overflow-y: auto;
    }

    .stock-alerta-item {
        align-items: center;
        background: #fff;
        border: 1px solid var(--erp-border);
        border-left: 4px solid #94a3b8;
        border-radius: 8px;
        display: grid;
        gap: .65rem;
        grid-template-columns: minmax(0, 1fr) auto;
        padding: .65rem .75rem;
    }

    .stock-alerta-item-pendiente {
        background: #fff1f2;
        border-color: #f1aeb5;
        border-left-color: #dc3545;
    }

    .stock-alerta-datos {
        display: grid;
        gap: .18rem;
    }

    .stock-alerta-datos strong {
        align-items: center;
        display: flex;
        gap: .4rem;
    }

    .stock-alerta-meta {
        color: #64748b;
        display: flex;
        flex-wrap: wrap;
        gap: .3rem .75rem;
    }

    .stock-alerta-estado {
        font-weight: 700;
    }

    .stock-alerta-item-pendiente .stock-alerta-estado {
        color: #b42318;
    }

    .stock-alertas-vacio {
        color: #64748b;
        margin: 0;
        padding: 1.5rem;
        text-align: center;
    }

    @media (max-width: 680px) {
        .producto-form-grid {
            grid-template-columns: 1fr;
        }

        .stock-screen .module-header {
            align-items: stretch;
            flex-wrap: wrap;
        }

        .stock-screen .module-header .resumen {
            flex-wrap: wrap;
        }

        .stock-screen .module-header .dato {
            flex: 1 1 132px;
        }

        .stock-screen .filter-strip,
        .stock-screen .filtros-campos {
            flex-wrap: wrap;
        }

        .stock-screen .filtros-campos > label {
            flex: 1 1 150px;
        }
    }
</style>
<div class="compact-screen stock-screen">
<div class="module-header">
    <section class="resumen mb-0">
        <div class="dato">Items <strong>{{ method_exists($stocks, 'total') ? $stocks->total() : $stocks->count() }}</strong></div>
        <div class="dato">
            <button class="stock-alert-summary" id="abrir-alertas-stock" type="button">
                Alertas <strong id="alertas-total">{{ $resumenAlertas['total'] ?? 0 }}</strong>
            </button>
        </div>
        <div class="dato">Pendientes <strong id="alertas-pendientes">{{ $resumenAlertas['pendientes'] ?? 0 }}</strong></div>
        <div class="dato">Activos <strong id="stock-activos">{{ $resumenAlertas['activos'] ?? 0 }}</strong></div>
    </section>
</div>

        <form class="filter-strip erp-card" id="form-stock" method="get" action="{{ url('/stock') }}">
            <input class="d-none" name="sort" type="hidden" value="{{ $sort }}" hidden>
            <input class="d-none" name="direction" type="hidden" value="{{ $direction }}" hidden>
            <div class="filtros-campos">
            <label for="buscar-stock">Buscar
                <input id="buscar-stock" name="q" type="search" value="{{ $q }}" autocomplete="off">
            </label>
            <label for="tipo-stock-filtro">Tipo
                <select id="tipo-stock-filtro">
                    <option value="">Todos</option>
                    <option value="general">General</option>
                    <option value="propio">Unico</option>
                </select>
            </label>
            <label for="activo-stock">Activo
                <select id="activo-stock" name="activo">
                    <option value="">Todos</option>
                    <option value="1" @selected(($activo ?? '') === '1')>Activos</option>
                    <option value="0" @selected(($activo ?? '') === '0')>Inactivos</option>
                </select>
            </label>
            </div>
            <div class="filtros-acciones">
                <button type="button" id="limpiar-stock">Limpiar</button>
            </div>
        </form>

        <ul id="sugerencias-stock" hidden></ul>

        <div class="fill-panel">
        <table>
            <thead>
                <tr>
                    <x-tabla-encabezado-ordenable campo="id" etiqueta="ID" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="nombre" etiqueta="Nombre" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="unidad" etiqueta="Unidad" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="costo" etiqueta="Costo" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="cantidad" etiqueta="Stock actual" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="minimo" etiqueta="Stock minimo" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="activo" etiqueta="Activo" :sort="$sort" :direction="$direction" />
                    <th class="acciones-columna">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stocks as $stock)
                    <tr>
                        <td>{{ $stock->id() }}</td>
                        <td>{{ $stock->nombre() }}</td>
                        <td>{{ $stock->unidad() }}</td>
                        <td>$ {{ number_format((float) ($costosStock[$stock->id()] ?? $stock->precioCosto()), 2, ',', '.') }}</td>
                        <td>{{ $stock->cantidad() }}</td>
                        <td>{{ $stock->stockMinimo() }}</td>
                        <td>
                            <input
                                class="erp-switch-control"
                                type="checkbox"
                                role="switch"
                                data-activo-stock="{{ $stock->id() }}"
                                aria-label="Cambiar estado de {{ $stock->nombre() }}"
                                @checked($stock->activo())
                            >
                        </td>
                        <td class="acciones">
                            <div class="acciones-contenido">
                                <button type="button" data-editar-stock="{{ $stock->id() }}">Editar</button>
                                <button type="button" data-actualizar-stock="{{ $stock->id() }}">Actualizar Stock</button>
                                @if (($stockPuedeEliminar[$stock->id()] ?? false) === true)
                                    <button type="button" data-eliminar-stock="{{ $stock->id() }}">Eliminar</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">Busca por nombre o ID de stock.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        {{ $stocks->links() }}

        <section hidden>
            <h2>Faltantes</h2>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Actual</th>
                        <th>Minimo</th>
                        <th>Sugerido</th>
                    </tr>
                </thead>
                <tbody id="tabla-faltantes-stock"></tbody>
            </table>
        </section>
</div>

<div class="modal fade" tabindex="-1" id="panelStock" aria-labelledby="panelStockLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="panelStockLabel">Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
        <form id="form-stock-edicion">
            <input id="stock-id" type="hidden">
            <input id="stock-activo-form" name="activo" type="hidden" value="1">
            <div class="producto-form-grid">
                <label>Nombre <input id="stock-nombre" name="nombre" type="text" required></label>
                <label>Unidad
                    <select id="stock-unidad" name="unidad">
                        <option value="unidad">Unidad</option>
                        <option value="kg">Kg</option>
                        <option value="gramo">Gramo</option>
                        <option value="litro">Litro</option>
                        <option value="mililitro">Mililitro</option>
                        <option value="metro">Metro</option>
                        <option value="centimetro">Centimetro</option>
                        <option value="milimetro">Milimetro</option>
                        <option value="caja">Caja</option>
                        <option value="bolsa">Bolsa</option>
                        <option value="paquete">Paquete</option>
                        <option value="rollo">Rollo</option>
                        <option value="botella">Botella</option>
                        <option value="lata">Lata</option>
                    </select>
                </label>
                <label id="campo-stock-cantidad">Cantidad inicial <input id="stock-cantidad" name="cantidad" type="number" step="0.001" min="0" value="0" required></label>
                <div class="stock-cantidad-informacion" id="stock-cantidad-informacion" hidden>
                    <span>Cantidad actual</span>
                    <strong id="stock-cantidad-actual">0</strong>
                </div>
                <label>Precio costo <input id="stock-precio-costo" name="precio_costo" type="number" step="0.01" value="0"></label>
                <label>Moneda
                    <select id="stock-moneda" name="moneda_costo" required>
                        @foreach ($monedasStock as $moneda)
                            <option value="{{ $moneda['codigo'] }}" @selected($moneda['codigo'] === 'ARS')>
                                {{ $moneda['codigo'] }} - {{ $moneda['nombre'] }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Stock mínimo <input id="stock-minimo" name="stock_minimo" type="number" step="0.001" value="0"></label>
                <label>Stock máximo <input id="stock-maximo" name="stock_maximo" type="number" step="0.001" value="0"></label>
                <input id="stock-tipo" name="tipo_stock" type="hidden" value="general">
            </div>
            <div class="acciones">
                <button type="submit">Guardar</button>
                <button type="button" class="btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                <span id="estado-stock"></span>
            </div>
        </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalAlertasStock" aria-labelledby="modalAlertasStockLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAlertasStockLabel">Alertas de Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="stock-alertas-toolbar">
                    <span id="estado-alertas-stock" class="text-muted"></span>
                    <button type="button" id="marcar-todas-alertas-stock">Marcar todas como leídas</button>
                </div>
                <div class="stock-alertas-lista" id="lista-alertas-stock"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="modalActualizarStock" aria-labelledby="modalActualizarStockLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalActualizarStockLabel">Actualizar Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="actualizar-stock-resumen">
                    <span>Producto</span>
                    <strong id="actualizar-stock-nombre"></strong>
                    <span>Stock actual</span>
                    <strong id="actualizar-stock-actual"></strong>
                </div>
                <form id="form-actualizar-stock">
                    <input id="actualizar-stock-id" type="hidden">
                    <input id="actualizar-stock-cantidad-actual" type="hidden">
                    <label>Cantidad recibida / ajuste
                        <input id="actualizar-stock-cantidad" name="cantidad" type="number" step="0.001" required>
                        <small class="text-muted">Usá un valor positivo para sumar y uno negativo para restar.</small>
                    </label>
                    <label>Observación (opcional)
                        <textarea id="actualizar-stock-motivo" name="motivo" rows="2"></textarea>
                    </label>
                    <span id="estado-actualizar-stock" role="alert"></span>
                    <div class="modal-actions">
                        <button type="button" class="btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" tabindex="-1" id="confirmacionEstadoStock" aria-labelledby="confirmacionEstadoStockLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmacionEstadoStockLabel">Confirmar cambio de estado</h5>
            </div>
            <div class="modal-body">
                <p id="mensaje-confirmacion-estado-stock" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-light-action" id="cancelar-estado-stock">Cancelar</button>
                <button type="button" id="aceptar-estado-stock">Aceptar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const campoStock = document.getElementById('buscar-stock');
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const sugerenciasStock = document.getElementById('sugerencias-stock');
        const alertasTotal = document.getElementById('alertas-total');
        const alertasPendientes = document.getElementById('alertas-pendientes');
        const stockActivos = document.getElementById('stock-activos');
        const listaAlertas = document.getElementById('lista-alertas-stock');
        const estadoAlertasStock = document.getElementById('estado-alertas-stock');
        const marcarTodasAlertasStock = document.getElementById('marcar-todas-alertas-stock');
        const modalAlertasStock = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAlertasStock'));
        const tablaFaltantes = document.getElementById('tabla-faltantes-stock');
        const tablaStock = document.querySelector('.stock-screen tbody');
        const formStock = document.getElementById('form-stock-edicion');
        const formActualizarStock = document.getElementById('form-actualizar-stock');
        const filtroTipoStock = document.getElementById('tipo-stock-filtro');
        const estadoStock = document.getElementById('estado-stock');
        const estadoActualizarStock = document.getElementById('estado-actualizar-stock');
        let esperaStock = null;
        let ultimosStocks = [];
        let stockEditado = null;
        let secuenciaAlertasStock = 0;

        const confirmarEstadoStock = (mensaje, textoCancelar, textoAceptar) => {
            const elementoModal = document.getElementById('confirmacionEstadoStock');
            const modal = bootstrap.Modal.getOrCreateInstance(elementoModal);
            const cancelar = document.getElementById('cancelar-estado-stock');
            const aceptar = document.getElementById('aceptar-estado-stock');
            document.getElementById('mensaje-confirmacion-estado-stock').textContent = mensaje;
            cancelar.textContent = textoCancelar;
            aceptar.textContent = textoAceptar;

            return new Promise((resolve) => {
                const cerrarModal = () => {
                    modal.hide();
                    window.setTimeout(() => modal.hide(), 200);
                };
                const resolverCancelar = () => {
                    aceptar.removeEventListener('click', resolverAceptar);
                    cerrarModal();
                    resolve(false);
                };
                const resolverAceptar = () => {
                    cancelar.removeEventListener('click', resolverCancelar);
                    cerrarModal();
                    resolve(true);
                };
                cancelar.addEventListener('click', resolverCancelar, { once: true });
                aceptar.addEventListener('click', resolverAceptar, { once: true });
                modal.show();
            });
        };

        const filtrarTipoStock = (items) => {
            const tipo = filtroTipoStock.value;
            return tipo === '' ? items : items.filter((item) => (item.tipo_stock || 'general') === tipo);
        };

        const renderizarSugerencias = (items) => {
            ultimosStocks = items;
            const visibles = filtrarTipoStock(items);
            sugerenciasStock.innerHTML = '';
            renderizarTablaStock(visibles);

            visibles.forEach((item) => {
                const li = document.createElement('li');
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = `${item.nombre || ''} - stock ${item.cantidad || 0} - minimo ${item.minimo || 0}`;
                boton.addEventListener('click', () => abrirStock(item));
                li.appendChild(boton);
                sugerenciasStock.appendChild(li);
            });
        };

        const renderizarTablaStock = (items) => {
            tablaStock.innerHTML = '';

            if (items.length === 0) {
                tablaStock.innerHTML = '<tr><td colspan="8">Sin stock para mostrar.</td></tr>';
                return;
            }

            items.forEach((item) => {
                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${item.id || ''}</td>
                    <td>${item.nombre || ''}</td>
                    <td>${item.unidad || ''}</td>
                    <td>$ ${Number(item.costo_pesos || item.precio_costo || 0).toFixed(2)}</td>
                    <td>${item.cantidad || 0}</td>
                    <td>${item.minimo || 0}</td>
                    <td>
                        <input
                            class="erp-switch-control"
                            type="checkbox"
                            role="switch"
                            data-activo-stock="${item.id || 0}"
                            aria-label="Cambiar estado de ${item.nombre || 'stock'}"
                            ${item.activo === false ? '' : 'checked'}
                        >
                    </td>
                    <td class="acciones">
                        <div class="acciones-contenido">
                            <button type="button" data-editar-stock="${item.id || 0}">Editar</button>
                            <button type="button" data-actualizar-stock="${item.id || 0}">Actualizar Stock</button>
                            ${item.puede_eliminar === true ? `<button type="button" data-eliminar-stock="${item.id || 0}">Eliminar</button>` : ''}
                        </div>
                    </td>
                `;
                tablaStock.appendChild(fila);
            });
        };

        const refrescarStock = async () => {
            const q = campoStock.value.trim();
            const respuesta = await fetch(`{{ url('/stock/buscar') }}?q=${encodeURIComponent(q)}`);
            const payload = await respuesta.json();
            renderizarSugerencias(payload.data || []);
        };

        const limpiarStockForm = () => {
            formStock.reset();
            stockEditado = null;
            document.getElementById('stock-id').value = '';
            document.getElementById('stock-unidad').value = 'unidad';
            document.getElementById('stock-cantidad').value = '0';
            document.getElementById('stock-cantidad').disabled = false;
            document.getElementById('campo-stock-cantidad').hidden = false;
            document.getElementById('stock-cantidad-informacion').hidden = true;
            document.getElementById('stock-cantidad-actual').textContent = '0';
            document.getElementById('stock-tipo').value = 'general';
            document.getElementById('stock-moneda').value = 'ARS';
            document.getElementById('stock-activo-form').value = '1';
            estadoStock.textContent = '';
        };

        const cargarStockForm = (stock) => {
            stockEditado = {
                id: Number(stock.id || 0),
                nombre: String(stock.nombre || ''),
                tipo: String(stock.tipo_stock || 'general'),
                productosAsociados: Number(stock.productos_asociados || 0),
                activo: stock.activo !== false,
            };
            document.getElementById('stock-id').value = stock.id || '';
            document.getElementById('stock-nombre').value = stock.nombre || '';
            document.getElementById('stock-unidad').value = stock.unidad || 'unidad';
            document.getElementById('stock-cantidad').value = stock.cantidad ?? 0;
            document.getElementById('stock-cantidad').disabled = true;
            document.getElementById('campo-stock-cantidad').hidden = true;
            document.getElementById('stock-cantidad-informacion').hidden = false;
            document.getElementById('stock-cantidad-actual').textContent =
                `${stock.cantidad ?? 0} ${stock.unidad || ''}`;
            document.getElementById('stock-precio-costo').value = stock.precio_costo ?? 0;
            document.getElementById('stock-minimo').value = stock.minimo ?? 0;
            document.getElementById('stock-maximo').value = stock.maximo ?? 0;
            document.getElementById('stock-tipo').value = 'general';
            document.getElementById('stock-moneda').value = stock.moneda_costo || 'ARS';
            document.getElementById('stock-activo-form').value = stock.activo !== false ? '1' : '0';
        };

        const abrirStock = async (stock) => {
            let datos = stock;

            if (stock.id) {
                const respuesta = await fetch(`{{ url('/stock') }}/${stock.id}`);
                const payload = await respuesta.json();
                datos = payload.stock || stock;
            }

            cargarStockForm(datos);
            document.getElementById('panelStockLabel').textContent = 'Editar Stock';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('panelStock')).show();
        };

        const abrirActualizarStock = async (id) => {
            const respuesta = await fetch(`{{ url('/stock') }}/${id}`);
            const payload = await respuesta.json();
            const stock = payload.stock;

            if (respuesta.ok && stock !== null) {
                document.getElementById('actualizar-stock-id').value = stock.id || '';
                document.getElementById('actualizar-stock-cantidad-actual').value = stock.cantidad ?? 0;
                document.getElementById('actualizar-stock-nombre').textContent = stock.nombre || '';
                document.getElementById('actualizar-stock-actual').textContent =
                    `${stock.cantidad ?? 0} ${stock.unidad || ''}`;
                document.getElementById('actualizar-stock-cantidad').value = '';
                document.getElementById('actualizar-stock-motivo').value = '';
                estadoActualizarStock.textContent = '';
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalActualizarStock')).show();
            } else {
                window.mostrarAlertaGlobal('No se pudo cargar el stock.', 'error');
            }
        };

        const fechaRelativa = (valor) => {
            const fecha = new Date(String(valor || '').replace(' ', 'T'));
            const diferenciaSegundos = Number.isNaN(fecha.getTime())
                ? null
                : Math.max(0, Math.floor((Date.now() - fecha.getTime()) / 1000));
            let texto = 'Sin fecha';

            if (diferenciaSegundos !== null && diferenciaSegundos < 60) {
                texto = 'Hace menos de un minuto';
            } else if (diferenciaSegundos !== null && diferenciaSegundos < 3600) {
                const minutos = Math.max(1, Math.floor(diferenciaSegundos / 60));
                texto = `Hace ${minutos} ${minutos === 1 ? 'minuto' : 'minutos'}`;
            } else if (diferenciaSegundos !== null && diferenciaSegundos < 86400) {
                const horas = Math.max(1, Math.floor(diferenciaSegundos / 3600));
                texto = `Hace ${horas} ${horas === 1 ? 'hora' : 'horas'}`;
            } else if (diferenciaSegundos !== null) {
                const dias = Math.max(1, Math.floor(diferenciaSegundos / 86400));
                texto = `Hace ${dias} ${dias === 1 ? 'día' : 'días'}`;
            }

            return texto;
        };

        const marcarAlertaLeida = async (idProducto) => {
            estadoAlertasStock.textContent = 'Actualizando alerta…';
            const respuesta = await fetch(`{{ url('/stock/alertas') }}/${idProducto}/leida`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
            });
            const payload = await respuesta.json();
            estadoAlertasStock.textContent = payload.mensaje || '';

            if (respuesta.ok) {
                await refrescarAlertasYFaltantes();
            } else {
                window.mostrarAlertaGlobal(payload.mensaje || 'No se pudo actualizar la alerta.', 'error');
            }
        };

        const renderizarAlertas = (payload) => {
            const resumen = payload.resumen || {};
            const pendientes = Number(resumen.pendientes || 0);
            alertasTotal.textContent = Number(resumen.total || 0);
            alertasPendientes.textContent = pendientes;
            stockActivos.textContent = Number(resumen.activos || 0);
            marcarTodasAlertasStock.disabled = pendientes === 0;
            listaAlertas.innerHTML = '';
            window.dispatchEvent(new CustomEvent('stock:alertas-actualizadas', {
                detail: { pendientes },
            }));

            if ((payload.data || []).length === 0) {
                const vacio = document.createElement('p');
                vacio.className = 'stock-alertas-vacio';
                vacio.textContent = 'No hay alertas de stock.';
                listaAlertas.appendChild(vacio);
            }

            (payload.data || []).forEach((item) => {
                const alerta = document.createElement('article');
                const datos = document.createElement('div');
                const titulo = document.createElement('strong');
                const icono = document.createElement('i');
                const cantidades = document.createElement('span');
                const metadatos = document.createElement('div');
                const fecha = document.createElement('span');
                const estado = document.createElement('span');
                const pendiente = item.pendiente === true;
                alerta.className = `stock-alerta-item${pendiente ? ' stock-alerta-item-pendiente' : ''}`;
                datos.className = 'stock-alerta-datos';
                icono.className = pendiente ? 'bi bi-exclamation-triangle-fill' : 'bi bi-check-circle';
                icono.setAttribute('aria-hidden', 'true');
                titulo.append(icono, document.createTextNode(item.producto || item.nombre || 'Producto'));
                cantidades.textContent = `Actual: ${item.cantidad ?? 0} ${item.unidad || ''} · Mínimo: ${item.minimo ?? 0} ${item.unidad || ''}`;
                metadatos.className = 'stock-alerta-meta';
                fecha.textContent = fechaRelativa(item.fecha);
                estado.className = 'stock-alerta-estado';
                estado.textContent = pendiente ? 'Pendiente' : 'Leída';
                metadatos.append(fecha, estado);
                datos.append(titulo, cantidades, metadatos);
                alerta.appendChild(datos);

                if (pendiente) {
                    const marcar = document.createElement('button');
                    marcar.type = 'button';
                    marcar.textContent = 'Marcar como leída';
                    marcar.addEventListener('click', () => marcarAlertaLeida(Number(item.id_producto || 0)));
                    alerta.appendChild(marcar);
                }

                listaAlertas.appendChild(alerta);
            });
        };

        const renderizarFaltantes = (payload) => {
            tablaFaltantes.innerHTML = '';

            (payload.data || []).forEach((item) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td>${item.nombre || ''}</td><td>${item.cantidad || 0}</td><td>${item.minimo || 0}</td><td>${item.cantidad_sugerida || 0}</td>`;
                tablaFaltantes.appendChild(tr);
            });
        };

        const refrescarAlertasYFaltantes = async () => {
            const secuenciaActual = ++secuenciaAlertasStock;
            const [respuestaAlertas, respuestaFaltantes] = await Promise.all([
                fetch('{{ url('/stock/alertas') }}'),
                fetch('{{ url('/stock/faltantes') }}'),
            ]);
            const [payloadAlertas, payloadFaltantes] = await Promise.all([
                respuestaAlertas.json(),
                respuestaFaltantes.json(),
            ]);

            if (secuenciaActual === secuenciaAlertasStock) {
                renderizarAlertas(payloadAlertas);
                renderizarFaltantes(payloadFaltantes);
            }
        };

        const abrirAlertasStock = async () => {
            estadoAlertasStock.textContent = '';
            await refrescarAlertasYFaltantes();
            modalAlertasStock.show();
        };

        campoStock.addEventListener('input', () => {
            window.clearTimeout(esperaStock);
            esperaStock = window.setTimeout(async () => {
                const q = campoStock.value.trim();
                if (q === '') {
                    await refrescarStock();
                } else {
                    const respuesta = await fetch(`{{ url('/stock/autocompletar') }}?q=${encodeURIComponent(q)}`);
                    const datos = await respuesta.json();
                    renderizarSugerencias(datos);
                }
            }, 300);
        });
        document.getElementById('limpiar-stock').addEventListener('click', async () => {
            campoStock.value = '';
            filtroTipoStock.value = '';
            await refrescarStock();
        });
        filtroTipoStock.addEventListener('change', () => renderizarSugerencias(ultimosStocks));
        document.getElementById('abrir-alertas-stock').addEventListener('click', abrirAlertasStock);
        marcarTodasAlertasStock.addEventListener('click', async () => {
            estadoAlertasStock.textContent = 'Actualizando alertas…';
            const respuesta = await fetch('{{ route('stock.alertas.leidas') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
            });
            const payload = await respuesta.json();
            estadoAlertasStock.textContent = payload.mensaje || '';

            if (respuesta.ok) {
                await refrescarAlertasYFaltantes();
            } else {
                window.mostrarAlertaGlobal(payload.mensaje || 'No se pudieron actualizar las alertas.', 'error');
            }
        });

        const abrirNuevoStock = () => {
            limpiarStockForm();
            document.getElementById('panelStockLabel').textContent = 'Nuevo Stock';
            bootstrap.Modal.getOrCreateInstance(
                document.getElementById('panelStock')
            ).show();
        };
        window.addEventListener('stock:nuevo', abrirNuevoStock);

        tablaStock.addEventListener('change', async (event) => {
            const control = event.target.closest('[data-activo-stock]');

            if (control) {
                const id = Number(control.dataset.activoStock || 0);
                const activoAnterior = ! control.checked;
                const restaurarControl = () => {
                    control.checked = activoAnterior;
                    control.disabled = false;
                    window.setTimeout(() => {
                        control.checked = activoAnterior;
                    }, 250);
                };
                control.disabled = true;

                try {
                    const respuestaStock = await fetch(`{{ url('/stock') }}/${id}`);
                    const payloadStock = await respuestaStock.json();
                    const stock = payloadStock.stock;
                    let continuar = respuestaStock.ok && stock !== null;
                    let activarProductosAsociados = false;
                    const tieneProductos = stock?.tipo_stock === 'general'
                        && Number(stock.productos_asociados || 0) > 0;

                    if (continuar && tieneProductos && ! control.checked) {
                        continuar = await confirmarEstadoStock(
                            'El Stock General posee productos asociados. Todos los productos asociados también serán desactivados. ¿Desea continuar?',
                            'Cancelar',
                            'Aceptar'
                        );
                    } else if (continuar && tieneProductos && control.checked) {
                        activarProductosAsociados = await confirmarEstadoStock(
                            'El Stock General posee productos asociados. ¿Desea activar también todos los productos asociados?',
                            'No',
                            'Sí'
                        );
                    }

                    if (continuar) {
                        const datos = new FormData();
                        datos.set('nombre', stock.nombre || '');
                        datos.set('unidad', stock.unidad || 'unidad');
                        datos.set('cantidad', stock.cantidad || 0);
                        datos.set('precio_costo', stock.precio_costo || 0);
                        datos.set('stock_minimo', stock.minimo || 0);
                        datos.set('stock_maximo', stock.maximo || 0);
                        datos.set('moneda_costo', stock.moneda_costo || 'ARS');
                        datos.set('costo_origen', stock.costo_origen || stock.precio_costo || 0);
                        datos.set('activo', control.checked ? '1' : '0');
                        datos.set('activar_productos_asociados', activarProductosAsociados ? '1' : '0');
                        datos.set('_method', 'PUT');
                        const respuesta = await fetch(`{{ url('/stock') }}/${id}`, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: datos,
                        });
                        const payload = await respuesta.json();
                        const mensaje = payload.mensaje || (respuesta.ok ? 'Stock actualizado.' : 'No se pudo actualizar.');
                        estadoStock.textContent = mensaje;
                        window.mostrarAlertaGlobal(mensaje, respuesta.ok ? 'exito' : 'error');

                        if (respuesta.ok) {
                            try {
                                await refrescarStock();
                                await refrescarAlertasYFaltantes();
                            } catch (errorRefresco) {
                                window.location.reload();
                            }
                        } else {
                            restaurarControl();
                        }
                    } else {
                        restaurarControl();
                    }
                } catch (error) {
                    restaurarControl();
                    window.mostrarAlertaGlobal('No se pudo actualizar el stock.', 'error');
                }
            }
        });

        tablaStock.addEventListener('click', async (event) => {
            const editar = event.target.closest('[data-editar-stock]');
            const actualizar = event.target.closest('[data-actualizar-stock]');
            const eliminar = event.target.closest('[data-eliminar-stock]');

            if (editar) {
                await abrirStock({ id: editar.dataset.editarStock });
            }

            if (actualizar) {
                await abrirActualizarStock(actualizar.dataset.actualizarStock);
            }

            if (eliminar) {
                const confirmado = window.confirm('Eliminar este item de stock?');

                if (confirmado) {
                    const respuesta = await fetch(`{{ url('/stock') }}/${eliminar.dataset.eliminarStock}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                    });
                    const payload = await respuesta.json();
                    estadoStock.textContent = payload.mensaje || '';
                    await refrescarStock();
                }
            }
        });
        formStock.addEventListener('submit', async (event) => {
            event.preventDefault();
            const id = document.getElementById('stock-id').value;
            const nombreNuevo = document.getElementById('stock-nombre').value.trim();
            const activoNuevo = document.getElementById('stock-activo-form').value === '1';
            const cambiaNombreGeneral = id !== ''
                && stockEditado !== null
                && stockEditado.tipo === 'general'
                && nombreNuevo !== stockEditado.nombre.trim();

            if (cambiaNombreGeneral) {
                const cantidad = stockEditado.productosAsociados;
                const confirmado = window.confirm(
                    `El cambio de nombre actualizará ${cantidad} producto(s) asociado(s). ¿Desea continuar?`
                );

                if (!confirmado) {
                    return;
                }
            }

            const datos = new FormData(formStock);
            let activarProductosAsociados = false;
            const cambiaEstadoConProductos = id !== ''
                && stockEditado !== null
                && stockEditado.tipo === 'general'
                && stockEditado.productosAsociados > 0
                && stockEditado.activo !== activoNuevo;

            if (cambiaEstadoConProductos && !activoNuevo) {
                const confirmado = await confirmarEstadoStock(
                    'El Stock General posee productos asociados. Todos los productos asociados también serán desactivados. ¿Desea continuar?',
                    'Cancelar',
                    'Aceptar'
                );

                if (!confirmado) {
                    return;
                }
            } else if (cambiaEstadoConProductos && activoNuevo) {
                activarProductosAsociados = await confirmarEstadoStock(
                    'El Stock General posee productos asociados. ¿Desea activar también todos los productos asociados?',
                    'No',
                    'Sí'
                );
            }

            datos.set('activo', activoNuevo ? '1' : '0');
            datos.set('activar_productos_asociados', activarProductosAsociados ? '1' : '0');
            const url = id === '' ? '{{ url('/stock') }}' : `{{ url('/stock') }}/${id}`;

            if (id !== '') {
                datos.append('_method', 'PUT');
            }

            const respuesta = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: datos,
            });
            const payload = await respuesta.json();
            estadoStock.textContent = payload.mensaje || '';

            if (respuesta.ok) {
                await refrescarStock();
                await refrescarAlertasYFaltantes();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('panelStock')).hide();
            }
        });
        formActualizarStock.addEventListener('submit', async (event) => {
            event.preventDefault();
            const id = document.getElementById('actualizar-stock-id').value;
            const cantidadActual = Number(document.getElementById('actualizar-stock-cantidad-actual').value);
            const ajuste = Number(document.getElementById('actualizar-stock-cantidad').value);
            const cantidadResultante = cantidadActual + ajuste;
            const datos = new FormData(formActualizarStock);

            estadoActualizarStock.textContent = '';

            if (!Number.isFinite(ajuste) || ajuste === 0) {
                estadoActualizarStock.textContent = 'Ingresá una cantidad de ajuste distinta de cero.';
            } else if (cantidadResultante < 0) {
                estadoActualizarStock.textContent = 'El stock no puede quedar negativo.';
            } else if (id !== '') {
                datos.set('cantidad', String(ajuste));
                datos.set('_method', 'PATCH');
                const respuesta = await fetch(`{{ url('/stock') }}/${id}/sumar`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-HTTP-Method-Override': 'PATCH',
                    },
                    body: datos,
                });
                const payload = await respuesta.json();
                const mensaje = payload.mensaje || (respuesta.ok
                    ? 'Stock actualizado correctamente.'
                    : 'No se pudo actualizar el stock.');

                if (respuesta.ok) {
                    await refrescarStock();
                    await refrescarAlertasYFaltantes();
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalActualizarStock')).hide();
                    estadoStock.textContent = mensaje;
                    window.mostrarAlertaGlobal(mensaje, 'exito');
                } else {
                    estadoActualizarStock.textContent = mensaje;
                }
            }
        });

        refrescarAlertasYFaltantes();
        if (window.location.hash === '#alertas') {
            abrirAlertasStock();
        }
        window.addEventListener('hashchange', () => {
            if (window.location.hash === '#alertas') {
                abrirAlertasStock();
            }
        });
</script>
@endpush
