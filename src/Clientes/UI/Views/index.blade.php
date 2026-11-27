@extends('core::layouts.app')

@section('titulo', 'Clientes comerciales')

@section('contenido')
<style>
    .clientes-screen .filter-strip {
        align-items: end;
        display: flex;
        gap: .5rem;
    }

    .clientes-screen .filtros-campos {
        align-items: end;
        display: flex;
        flex: 1 1 auto;
        gap: .5rem;
        min-width: 0;
    }

    .clientes-screen .filtros-campos > label {
        flex: 1 1 0;
        min-width: 0;
    }

    .clientes-screen .filtros-acciones {
        flex: 0 0 auto;
        margin-left: auto;
    }

    .clientes-screen .filtros-acciones button {
        min-width: 0;
        white-space: nowrap;
        width: auto;
    }

    .clientes-screen th.acciones-columna,
    .clientes-screen td.acciones {
        display: table-cell;
        text-align: right;
        vertical-align: middle;
        white-space: nowrap;
        width: 1%;
    }

    .clientes-screen td.acciones {
        margin: 0;
    }

    .clientes-screen .acciones-contenido {
        align-items: center;
        border: 0;
        display: inline-flex;
        gap: .4rem;
        justify-content: flex-end;
        margin: 0;
        white-space: nowrap;
    }

    #form-cliente > .acciones {
        justify-content: flex-end;
        margin-bottom: 0;
    }

    @media (max-width: 680px) {
        .clientes-screen .filter-strip,
        .clientes-screen .filtros-campos {
            flex-wrap: wrap;
        }

        .clientes-screen .filtros-campos > label {
            flex: 1 1 160px;
        }
    }
</style>
<div class="compact-screen clientes-screen">

    <section class="resumen">
        <div class="dato">Total <strong id="clientes-total">0</strong></div>
        <div class="dato">Activos <strong id="clientes-activos">0</strong></div>
        <div class="dato">Inactivos <strong id="clientes-inactivos">0</strong></div>
    </section>

    <form class="filter-strip erp-card" id="filtros-clientes" method="get" action="{{ route('clientes.index') }}">
        <input name="sort" type="hidden" value="{{ $sort }}">
        <input name="direction" type="hidden" value="{{ $direction }}">
        <div class="filtros-campos">
        <label for="buscar-cliente">Buscar
            <input id="buscar-cliente" name="q" type="search" value="{{ $q }}" data-orden-filtro autocomplete="off" placeholder="Nombre, documento, teléfono o email">
        </label>
        <label for="estado-cliente">Estado
            <select id="estado-cliente" name="estado" data-orden-filtro>
                <option value="">Todos</option>
                <option value="1" @selected($estado === '1')>Activos</option>
                <option value="0" @selected($estado === '0')>Inactivos</option>
            </select>
        </label>
        </div>
        <div class="filtros-acciones">
            <button type="button" id="limpiar-clientes">Limpiar</button>
        </div>
    </form>

    <div id="listado-clientes">
    @fragment('listado')
    <script id="datos-clientes-listado" type="application/json">@json($clientesIniciales)</script>
    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    <x-tabla-encabezado-ordenable campo="cliente" etiqueta="Cliente" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="documento" etiqueta="Documento" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="contacto" etiqueta="Contacto" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="ubicacion" etiqueta="Ubicación" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="lista" etiqueta="Lista" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="condicion" etiqueta="Condición" :sort="$sort" :direction="$direction" />
                    <x-tabla-encabezado-ordenable campo="estado" etiqueta="Estado" :sort="$sort" :direction="$direction" />
                    <th class="acciones-columna">Acciones</th>
                </tr>
            </thead>
            <tbody id="resultados-clientes"></tbody>
        </table>
    </div>
    @endfragment
    </div>
</div>

<div class="modal fade erp-abm-modal" tabindex="-1" id="panelCliente" aria-labelledby="panelClienteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="panelClienteLabel">Nuevo Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
        <form id="form-cliente" class="erp-abm-form">
            <input id="cliente-id" type="hidden">
            <input id="cliente-activo-form" name="activo" type="hidden" value="1">
            <div class="erp-abm-form-grid">
                <input name="nombre" id="cliente-nombre" type="hidden">
                <input name="apellido" id="cliente-apellido" type="hidden">
                <input name="celular" id="cliente-celular" type="hidden">
                <input name="condicion_comercial" id="cliente-condicion-comercial" type="hidden" value="Contado">
                <label>Nombre completo (*) <input name="nombre_completo" id="cliente-nombre-completo" required></label>
                <label>Razón social (opcional) <input name="razon_social" id="cliente-razon-social"></label>
                <label>Tipo de documento (*)
                    <select name="tipo_documento" id="cliente-tipo-documento" required>
                        <option value="DNI">DNI</option>
                        <option value="CUIT">CUIT</option>
                    </select>
                </label>
                <label>Número de documento (*) <input name="numero_documento" id="cliente-numero-documento" required></label>
                <label>Teléfono (opcional) <input name="telefono" id="cliente-telefono"></label>
                <label>Email (opcional) <input name="email" id="cliente-email" type="email"></label>
                <label class="erp-abm-form-full">Dirección (opcional) <input name="direccion" id="cliente-direccion"></label>
                <label>Ciudad (opcional) <input name="ciudad" id="cliente-ciudad"></label>
                <label>Provincia (opcional) <input name="provincia" id="cliente-provincia"></label>
                <label>Código postal (opcional) <input name="codigo_postal" id="cliente-codigo-postal"></label>
                <label>Lista de precios (opcional)
                    <select name="id_lista_precio" id="cliente-lista-precio">
                        <option value="">Seleccionar</option>
                        @foreach ($listasPrecios as $lista)
                            <option value="{{ $lista['id'] }}">{{ $lista['nombre'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label hidden>Condición IVA
                    <select name="condicion_iva" id="cliente-condicion-iva">
                        <option value="Consumidor Final">Consumidor Final</option>
                        <option value="Responsable Inscripto">Responsable Inscripto</option>
                        <option value="Monotributista">Monotributista</option>
                        <option value="Exento">Exento</option>
                    </select>
                </label>
                <label hidden>Límite de crédito <input name="limite_credito" id="cliente-limite-credito" type="number" min="0" step="0.01" value="0"></label>
                <label class="erp-abm-form-full">Observaciones (opcional) <textarea name="observaciones" id="cliente-observaciones" rows="2"></textarea></label>
            </div>
            <div class="acciones">
                <button type="submit" id="guardar-cliente">Guardar</button>
                <button type="button" class="btn-light-action" id="limpiar-form-cliente">Cancelar</button>
                <span id="estado-guardar-cliente" role="status"></span>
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
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const tabla = document.getElementById('resultados-clientes');
    const buscador = document.getElementById('buscar-cliente');
    const filtroEstado = document.getElementById('estado-cliente');
    const formulario = document.getElementById('form-cliente');
    const panel = document.getElementById('panelCliente');
    const estadoGuardado = document.getElementById('estado-guardar-cliente');
    const clientesIniciales = @json($clientesIniciales);
    let clientes = clientesIniciales;
    let listadoAjaxClientes = null;

    const texto = (valor) => document.createTextNode(valor ?? '');

    const celda = (valor) => {
        const elemento = document.createElement('td');
        elemento.append(texto(valor));

        return elemento;
    };

    const renderizar = () => {
        const estado = filtroEstado.value;
        const visibles = clientes.filter((cliente) => estado === '' || String(cliente.activo ? 1 : 0) === estado);
        tabla.replaceChildren();

        visibles.forEach((cliente) => {
            const fila = document.createElement('tr');
            const nombre = document.createElement('td');
            const nombrePrincipal = document.createElement('strong');
            nombrePrincipal.append(texto(cliente.nombre_completo || cliente.razon_social || ''));
            nombre.append(nombrePrincipal);

            if (cliente.es_sistema) {
                const marca = document.createElement('div');
                marca.className = 'text-primary small';
                marca.append(texto('Cliente del sistema'));
                nombre.append(marca);
            }

            fila.append(nombre);
            fila.append(celda(window.sistemaPresentacionVisual.documento(cliente.tipo_documento, cliente.numero_documento)));
            fila.append(celda([cliente.telefono, cliente.celular].filter(Boolean).join(' · ')));
            fila.append(celda([cliente.direccion, cliente.ciudad, cliente.provincia].filter(Boolean).join(', ')));
            fila.append(celda(cliente.lista_precio || 'Sin asignar'));
            fila.append(celda(cliente.condicion_comercial || ''));

            const estado = document.createElement('td');
            const switchActivo = document.createElement('input');
            switchActivo.className = 'erp-switch-control';
            switchActivo.type = 'checkbox';
            switchActivo.role = 'switch';
            switchActivo.checked = cliente.activo === true;
            switchActivo.disabled = cliente.es_sistema === true;
            switchActivo.dataset.activoCliente = String(cliente.id);
            switchActivo.setAttribute('aria-label', `Cambiar estado de ${cliente.nombre_completo || cliente.razon_social || 'cliente'}`);
            estado.append(switchActivo);
            fila.append(estado);

            const acciones = document.createElement('td');
            acciones.className = 'acciones';
            const accionesContenido = document.createElement('div');
            accionesContenido.className = 'acciones-contenido';

            if (!cliente.es_sistema) {
                const editar = document.createElement('button');
                editar.type = 'button';
                editar.dataset.editarCliente = String(cliente.id);
                editar.append(texto('Editar'));
                accionesContenido.append(editar);

                if (cliente.puede_eliminar === true) {
                    const eliminar = document.createElement('button');
                    eliminar.type = 'button';
                    eliminar.className = 'btn-light-action';
                    eliminar.dataset.eliminarCliente = String(cliente.id);
                    eliminar.append(texto('Eliminar'));
                    accionesContenido.append(eliminar);
                }
            }

            acciones.append(accionesContenido);
            fila.append(acciones);
            tabla.append(fila);
        });

        document.getElementById('clientes-total').textContent = String(clientes.length);
        document.getElementById('clientes-activos').textContent = String(clientes.filter((cliente) => cliente.activo).length);
        document.getElementById('clientes-inactivos').textContent = String(clientes.filter((cliente) => !cliente.activo).length);
    };

    const limpiarFormulario = () => {
        formulario.reset();
        document.getElementById('cliente-id').value = '';
        document.getElementById('cliente-limite-credito').value = '0';
        document.getElementById('cliente-activo-form').value = '1';
        document.getElementById('panelClienteLabel').textContent = 'Nuevo Cliente';
        estadoGuardado.textContent = '';
    };

    const abrirNuevoCliente = () => {
        limpiarFormulario();
        bootstrap.Modal.getOrCreateInstance(panel).show();
    };

    const cargarFormulario = (cliente) => {
        const campos = {
            'cliente-id': cliente.id,
            'cliente-nombre-completo': cliente.nombre_completo,
            'cliente-nombre': cliente.nombre,
            'cliente-apellido': cliente.apellido,
            'cliente-razon-social': cliente.razon_social,
            'cliente-tipo-documento': cliente.tipo_documento,
            'cliente-numero-documento': cliente.numero_documento,
            'cliente-telefono': cliente.telefono,
            'cliente-celular': cliente.celular,
            'cliente-email': cliente.email,
            'cliente-direccion': cliente.direccion,
            'cliente-ciudad': cliente.ciudad,
            'cliente-provincia': cliente.provincia,
            'cliente-codigo-postal': cliente.codigo_postal,
            'cliente-lista-precio': cliente.id_lista_precio,
            'cliente-condicion-comercial': cliente.condicion_comercial,
            'cliente-condicion-iva': cliente.condicion_iva,
            'cliente-limite-credito': cliente.limite_credito,
            'cliente-observaciones': cliente.observaciones,
        };

        Object.entries(campos).forEach(([id, valor]) => {
            document.getElementById(id).value = valor ?? '';
        });
        document.getElementById('cliente-activo-form').value = cliente.activo === true ? '1' : '0';
        document.getElementById('panelClienteLabel').textContent = 'Editar Cliente';
        estadoGuardado.textContent = '';
    };

    listadoAjaxClientes = window.crearListadoAjax({
        formulario: '#filtros-clientes',
        contenedor: '#listado-clientes',
        limpiar: '#limpiar-clientes',
        filtrosInmediatos: 'select',
        filtrosConDemora: 'input[type="search"]',
        selectores: ['thead', '#datos-clientes-listado'],
        despuesActualizar: (documento) => {
            const datos = documento.getElementById('datos-clientes-listado');
            clientes = datos !== null ? JSON.parse(datos.textContent || '[]') : [];
            renderizar();
        },
    });
    document.getElementById('limpiar-form-cliente').addEventListener('click', () => {
        limpiarFormulario();
        bootstrap.Modal.getOrCreateInstance(panel).hide();
    });
    document.querySelectorAll('a[href$="/clientes#nuevo"]').forEach((enlace) => {
        enlace.addEventListener('click', (evento) => {
            evento.preventDefault();
            window.history.replaceState(null, '', '#nuevo');
            abrirNuevoCliente();
        });
    });
    panel.addEventListener('hidden.bs.modal', () => {
        if (window.location.hash === '#nuevo') {
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
        }
    });

    tabla.addEventListener('change', async (evento) => {
        const control = evento.target.closest('[data-activo-cliente]');

        if (control) {
            const cliente = clientes.find((item) => String(item.id) === control.dataset.activoCliente);
            const activoAnterior = cliente?.activo === true;
            control.disabled = true;

            if (cliente) {
                const datos = new FormData();
                const campos = {
                    nombre: cliente.nombre,
                    apellido: cliente.apellido,
                    razon_social: cliente.razon_social,
                    tipo_documento: cliente.tipo_documento,
                    numero_documento: cliente.numero_documento,
                    telefono: cliente.telefono,
                    celular: cliente.celular,
                    email: cliente.email,
                    direccion: cliente.direccion,
                    ciudad: cliente.ciudad,
                    provincia: cliente.provincia,
                    codigo_postal: cliente.codigo_postal,
                    id_lista_precio: cliente.id_lista_precio,
                    condicion_comercial: cliente.condicion_comercial,
                    condicion_iva: cliente.condicion_iva,
                    limite_credito: cliente.limite_credito,
                    observaciones: cliente.observaciones,
                };

                Object.entries(campos).forEach(([nombre, valor]) => {
                    datos.set(nombre, valor ?? '');
                });
                datos.set('activo', control.checked ? '1' : '0');
                datos.set('_method', 'PUT');

                const respuesta = await window.operacionesERP.solicitar(`{{ url('/clientes') }}/${cliente.id}`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: datos,
                });
                const payload = await respuesta.json();
                const mensaje = payload.mensaje || (respuesta.ok ? 'Cliente actualizado.' : 'No se pudo actualizar.');

                if (respuesta.ok) {
                    cliente.activo = control.checked;
                    renderizar();
                } else {
                    control.checked = activoAnterior;
                    control.disabled = false;
                }

                window.mostrarAlertaGlobal(mensaje, respuesta.ok ? 'exito' : 'error');
            }
        }
    });

    tabla.addEventListener('click', async (evento) => {
        const editar = evento.target.closest('[data-editar-cliente]');
        const eliminar = evento.target.closest('[data-eliminar-cliente]');

        if (editar) {
            const cliente = clientes.find((item) => String(item.id) === editar.dataset.editarCliente);

            if (cliente) {
                cargarFormulario(cliente);
                bootstrap.Modal.getOrCreateInstance(panel).show();
            }
        }

        if (eliminar && window.confirm('¿Eliminar este cliente comercial?')) {
            const respuesta = await window.operacionesERP.solicitar(`{{ url('/clientes') }}/${eliminar.dataset.eliminarCliente}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            });
            const payload = await respuesta.json();
            window.mostrarAlertaGlobal(
                payload.mensaje || (respuesta.ok ? 'Cliente eliminado.' : 'No se pudo eliminar.'),
                respuesta.ok ? 'exito' : 'error'
            );

            if (respuesta.ok) {
                await buscar();
            }
        }
    });

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const id = document.getElementById('cliente-id').value;
        const datos = new FormData(formulario);
        const nombreCompleto = String(datos.get('nombre_completo') ?? '').trim().replace(/\s+/g, ' ');
        const nombreOriginal = `${datos.get('nombre') ?? ''} ${datos.get('apellido') ?? ''}`.trim().replace(/\s+/g, ' ');

        if (nombreCompleto !== nombreOriginal) {
            const partesNombre = nombreCompleto.split(' ').filter(Boolean);
            const apellido = partesNombre.length > 1 ? partesNombre.pop() : '';
            datos.set('nombre', partesNombre.join(' '));
            datos.set('apellido', apellido);
        }

        datos.delete('nombre_completo');

        if (id !== '') {
            datos.append('_method', 'PUT');
        }

        const respuesta = await window.operacionesERP.solicitar(id === '' ? '{{ route('clientes.store') }}' : `{{ url('/clientes') }}/${id}`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: datos,
        });
        const payload = await respuesta.json();
        const mensaje = payload.mensaje || (respuesta.ok ? 'Cliente guardado.' : 'No se pudo guardar.');
        window.mostrarAlertaGlobal(mensaje, respuesta.ok ? 'exito' : 'error');

        if (respuesta.ok) {
            await buscar();
            bootstrap.Modal.getOrCreateInstance(panel).hide();
        }
    });

    renderizar();

    if (window.location.hash === '#nuevo') {
        abrirNuevoCliente();
    }

})();
</script>
@endpush
