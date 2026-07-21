@extends('layouts.app')

@section('titulo', 'Clientes comerciales')

@section('contenido')
<div class="compact-screen clientes-screen">
    <div class="module-header">
        <div>
            <h1>Clientes comerciales</h1>
            <p class="text-muted mb-0">Dominio comercial independiente de contactos de Reparaciones.</p>
        </div>
        <div class="module-toolbar">
            <button type="button" data-bs-toggle="modal" data-bs-target="#panelCliente" id="nuevo-cliente">Nuevo Cliente</button>
            <a class="btn btn-light-action btn-sm" href="{{ url('/exportaciones') }}">Exportar</a>
        </div>
    </div>

    <section class="resumen">
        <div class="dato">Total <strong id="clientes-total">0</strong></div>
        <div class="dato">Activos <strong id="clientes-activos">0</strong></div>
        <div class="dato">Inactivos <strong id="clientes-inactivos">0</strong></div>
    </section>

    <section class="filter-strip erp-card">
        <label for="buscar-cliente">Buscar
            <input id="buscar-cliente" type="search" autocomplete="off" placeholder="Nombre, documento, teléfono o email">
        </label>
        <label for="estado-cliente">Estado
            <select id="estado-cliente">
                <option value="">Todos</option>
                <option value="1">Activos</option>
                <option value="0">Inactivos</option>
            </select>
        </label>
        <button type="button" id="limpiar-clientes">Limpiar</button>
    </section>

    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Documento</th>
                    <th>Contacto</th>
                    <th>Ubicación</th>
                    <th>Lista</th>
                    <th>Condición</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="resultados-clientes"></tbody>
        </table>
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
            <div class="erp-abm-form-grid">
                <label>Nombre <input name="nombre" id="cliente-nombre" required></label>
                <label>Apellido <input name="apellido" id="cliente-apellido" required></label>
                <label class="erp-abm-form-full">Razón social (opcional) <input name="razon_social" id="cliente-razon-social"></label>
                <label>Tipo de documento
                    <select name="tipo_documento" id="cliente-tipo-documento" required>
                        <option value="DNI">DNI</option>
                        <option value="CUIT">CUIT</option>
                    </select>
                </label>
                <label>Número de documento <input name="numero_documento" id="cliente-numero-documento" required></label>
                <label>Teléfono <input name="telefono" id="cliente-telefono"></label>
                <label>Celular <input name="celular" id="cliente-celular"></label>
                <label class="erp-abm-form-full">Email <input name="email" id="cliente-email" type="email"></label>
                <label class="erp-abm-form-full">Dirección <input name="direccion" id="cliente-direccion"></label>
                <label>Ciudad <input name="ciudad" id="cliente-ciudad"></label>
                <label>Provincia <input name="provincia" id="cliente-provincia"></label>
                <label>Código postal <input name="codigo_postal" id="cliente-codigo-postal"></label>
                <label>Lista de precios
                    <select name="id_lista_precio" id="cliente-lista-precio">
                        <option value="">Seleccionar</option>
                        @foreach ($listasPrecios as $lista)
                            <option value="{{ $lista['id'] }}">{{ $lista['nombre'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Condición comercial
                    <select name="condicion_comercial" id="cliente-condicion-comercial">
                        <option value="Contado">Contado</option>
                        <option value="Cuenta Corriente">Cuenta Corriente</option>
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
                <label>Estado
                    <select name="activo" id="cliente-activo">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </label>
                <label class="erp-abm-form-full">Observaciones <textarea name="observaciones" id="cliente-observaciones" rows="3"></textarea></label>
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
    let temporizador = null;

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
            fila.append(celda([cliente.tipo_documento, cliente.numero_documento].filter(Boolean).join(' ')));
            fila.append(celda([cliente.telefono, cliente.celular, cliente.email].filter(Boolean).join(' · ')));
            fila.append(celda([cliente.direccion, cliente.ciudad, cliente.provincia].filter(Boolean).join(', ')));
            fila.append(celda(cliente.lista_precio || 'Sin asignar'));
            fila.append(celda(cliente.condicion_comercial || ''));

            fila.append(celda(cliente.activo ? 'Si' : 'No'));

            const acciones = document.createElement('td');
            acciones.className = 'acciones';

            if (!cliente.es_sistema) {
                const editar = document.createElement('button');
                editar.type = 'button';
                editar.dataset.editarCliente = String(cliente.id);
                editar.append(texto('Editar'));
                const eliminar = document.createElement('button');
                eliminar.type = 'button';
                eliminar.className = 'btn-light-action';
                eliminar.dataset.eliminarCliente = String(cliente.id);
                eliminar.append(texto('Eliminar'));
                acciones.append(editar, eliminar);
            }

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
        document.getElementById('panelClienteLabel').textContent = 'Nuevo Cliente';
        estadoGuardado.textContent = '';
    };

    const cargarFormulario = (cliente) => {
        const campos = {
            'cliente-id': cliente.id,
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
            'cliente-activo': cliente.activo ? 1 : 0,
            'cliente-observaciones': cliente.observaciones,
        };

        Object.entries(campos).forEach(([id, valor]) => {
            document.getElementById(id).value = valor ?? '';
        });
        document.getElementById('panelClienteLabel').textContent = 'Editar Cliente';
        estadoGuardado.textContent = '';
    };

    const buscar = async () => {
        const respuesta = await fetch(`{{ route('clientes.buscar') }}?q=${encodeURIComponent(buscador.value.trim())}`, {
            headers: { 'Accept': 'application/json' },
        });
        const payload = await respuesta.json();
        clientes = respuesta.ok ? payload.data : [];
        renderizar();
    };

    buscador.addEventListener('input', () => {
        window.clearTimeout(temporizador);
        temporizador = window.setTimeout(buscar, 250);
    });
    filtroEstado.addEventListener('change', renderizar);
    document.getElementById('limpiar-clientes').addEventListener('click', () => {
        buscador.value = '';
        filtroEstado.value = '';
        clientes = clientesIniciales;
        renderizar();
    });
    document.getElementById('nuevo-cliente').addEventListener('click', limpiarFormulario);
    document.getElementById('limpiar-form-cliente').addEventListener('click', () => {
        limpiarFormulario();
        bootstrap.Modal.getOrCreateInstance(panel).hide();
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
            const respuesta = await fetch(`{{ url('/clientes') }}/${eliminar.dataset.eliminarCliente}`, {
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

        if (id !== '') {
            datos.append('_method', 'PUT');
        }

        const respuesta = await fetch(id === '' ? '{{ route('clientes.store') }}' : `{{ url('/clientes') }}/${id}`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: datos,
        });
        const payload = await respuesta.json();
        const mensaje = payload.mensaje || (respuesta.ok ? 'Cliente guardado.' : 'No se pudo guardar.');
        estadoGuardado.textContent = mensaje;
        window.mostrarAlertaGlobal(mensaje, respuesta.ok ? 'exito' : 'error');

        if (respuesta.ok) {
            await buscar();
            bootstrap.Modal.getOrCreateInstance(panel).hide();
        }
    });

    renderizar();

})();
</script>
@endpush
