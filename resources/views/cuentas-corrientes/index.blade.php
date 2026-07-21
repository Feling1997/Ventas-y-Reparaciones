@extends('layouts.app')

@section('titulo', 'Cuentas Corrientes')

@section('contenido')
<div class="compact-screen cuentas-corrientes-screen">
    <div class="module-header">
        <div>
            <h1>Cuentas Corrientes</h1>
            <p class="text-muted mb-0">Saldos, vencimientos y pagos de clientes.</p>
        </div>
        <div class="module-toolbar">
            <button type="button" data-bs-toggle="modal" data-bs-target="#panelPagoCuenta">Registrar Pago</button>
            <button type="submit" form="form-cuentas-corrientes">Buscar</button>
        </div>
    </div>

    <section class="resumen">
        <div class="dato">Cuentas <strong id="resumen-cuentas">{{ $resumen['cuentas'] ?? 0 }}</strong></div>
        <div class="dato">Saldo <strong id="resumen-saldo">{{ $resumen['saldo'] ?? 0 }}</strong></div>
        <div class="dato">Vencidas <strong id="resumen-vencidas">{{ $resumen['vencidas'] ?? 0 }}</strong></div>
        <div class="dato">Próximas <strong id="resumen-proximas">{{ $resumen['proximas'] ?? 0 }}</strong></div>
    </section>

    <form class="filter-strip erp-card" id="form-cuentas-corrientes" method="get" action="{{ url('/cuentas-corrientes') }}">
        <label for="buscar-cuenta">Buscar
            <input id="buscar-cuenta" name="q" type="search" value="{{ $q }}" autocomplete="off" placeholder="Cliente o concepto">
        </label>
        <label for="buscar-cliente-cuenta">Cliente
            <input id="buscar-cliente-cuenta" type="search" autocomplete="off" placeholder="Buscar cliente">
            <ul id="sugerencias-clientes-cuenta"></ul>
        </label>
        <a class="btn btn-light-action btn-sm" href="{{ url('/cuentas-corrientes') }}">Limpiar</a>
    </form>

    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Concepto</th>
                    <th>Vencimiento</th>
                    <th>Monto</th>
                    <th>Pendiente</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cuotas as $cuota)
                    <tr>
                        <td>{{ $cuota['cliente_nombre'] ?? '' }}</td>
                        <td>{{ $cuota['concepto'] ?? '' }}</td>
                        <td>{{ $cuota['vencimiento'] ?? '' }}</td>
                        <td>{{ $cuota['monto'] ?? 0 }}</td>
                        <td>{{ $cuota['pendiente'] ?? 0 }}</td>
                        <td>{{ ($cuota['vencida'] ?? 0) ? 'Vencida' : 'Pendiente' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">No hay cuotas pendientes para mostrar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $cuotas->links() }}
</div>

<div class="modal fade erp-abm-modal" tabindex="-1" id="panelPagoCuenta" aria-labelledby="panelPagoCuentaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="panelPagoCuentaLabel">Registrar Pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
            <form id="form-pago-cuenta" class="erp-abm-form">
                <div class="erp-abm-form-grid">
                <label>ID cuenta
                    <input id="pago-id-cuenta" name="id_cuenta" type="number" min="1" required>
                </label>
                <label>Importe
                    <input id="pago-importe" name="importe" type="number" min="0.01" step="0.01" required>
                </label>
                <label>Forma de pago
                    <select name="forma_pago" id="pago-forma-pago">
                        <option value="EFECTIVO">Efectivo</option>
                        <option value="TARJETA">Tarjeta</option>
                        <option value="TRANSFERENCIA">Transferencia</option>
                        <option value="QR">QR</option>
                    </select>
                </label>
                <label id="pago-tipo-tarjeta-campo" hidden>Tipo de tarjeta
                    <select name="tipo_tarjeta" id="pago-tipo-tarjeta">
                        <option value="DEBITO">Debito</option>
                        <option value="CREDITO">Credito</option>
                    </select>
                </label>
                <label id="pago-cuotas-tarjeta-campo" hidden>Cuotas de tarjeta
                    <input name="cuotas_tarjeta" id="pago-cuotas-tarjeta" type="number" min="1" step="1" value="1">
                </label>
                <label>Observación
                    <input name="observacion" type="text">
                </label>
                </div>
                <div class="acciones">
                    <button type="submit">Guardar</button>
                    <button type="button" class="btn-light-action" data-bs-dismiss="modal">Cancelar</button>
                    <span id="estado-pago-cuenta"></span>
                </div>
            </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const buscarClienteCuenta = document.getElementById('buscar-cliente-cuenta');
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const sugerenciasClientesCuenta = document.getElementById('sugerencias-clientes-cuenta');
        const formPagoCuenta = document.getElementById('form-pago-cuenta');
        const estadoPagoCuenta = document.getElementById('estado-pago-cuenta');
        const formaPagoCuenta = document.getElementById('pago-forma-pago');
        const tipoTarjetaCuenta = document.getElementById('pago-tipo-tarjeta');
        const campoTipoTarjetaCuenta = document.getElementById('pago-tipo-tarjeta-campo');
        const campoCuotasTarjetaCuenta = document.getElementById('pago-cuotas-tarjeta-campo');
        let esperaClienteCuenta = null;

        const actualizarTarjetaCuenta = () => {
            const esTarjeta = formaPagoCuenta.value === 'TARJETA';
            campoTipoTarjetaCuenta.hidden = !esTarjeta;
            campoCuotasTarjetaCuenta.hidden = !esTarjeta || tipoTarjetaCuenta.value !== 'CREDITO';
        };

        const renderizarClientesCuenta = (clientes) => {
            sugerenciasClientesCuenta.innerHTML = '';

            clientes.forEach((cliente) => {
                const li = document.createElement('li');
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = `${cliente.nombre || ''} ${cliente.documento || ''} ${cliente.telefono || ''}`;
                boton.addEventListener('click', async () => {
                    const respuesta = await fetch(`{{ url('/cuentas-corrientes/saldo') }}?id=${cliente.id || 0}`);
                    const cuenta = await respuesta.json();
                    document.getElementById('pago-id-cuenta').value = cuenta.id || '';
                });
                li.appendChild(boton);
                sugerenciasClientesCuenta.appendChild(li);
            });
        };

        buscarClienteCuenta.addEventListener('input', () => {
            window.clearTimeout(esperaClienteCuenta);
            esperaClienteCuenta = window.setTimeout(async () => {
                const q = buscarClienteCuenta.value.trim();
                const respuesta = q === '' ? null : await fetch(`{{ url('/cuentas-corrientes/cliente') }}?q=${encodeURIComponent(q)}`);
                const datos = respuesta === null ? [] : await respuesta.json();
                renderizarClientesCuenta(datos);
            }, 300);
        });
        formaPagoCuenta.addEventListener('change', actualizarTarjetaCuenta);
        tipoTarjetaCuenta.addEventListener('change', actualizarTarjetaCuenta);
        actualizarTarjetaCuenta();
        formPagoCuenta.addEventListener('submit', async (event) => {
            event.preventDefault();
            const respuesta = await fetch('{{ url('/cuentas-corrientes/pago') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: new FormData(formPagoCuenta),
            });
            const payload = await respuesta.json();
            const mensaje = payload.mensaje || payload.error || (respuesta.ok ? 'Pago registrado.' : 'No se pudo registrar.');
            estadoPagoCuenta.textContent = mensaje;
            window.mostrarAlertaGlobal(mensaje, respuesta.ok ? 'exito' : 'error');

            if (respuesta.ok) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('panelPagoCuenta')).hide();
            }
        });
</script>
@endpush

