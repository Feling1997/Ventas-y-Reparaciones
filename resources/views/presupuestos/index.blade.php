@extends('layouts.app')

@section('titulo', 'Presupuestos')

@section('contenido')
<div class="compact-screen presupuestos-screen">
    <div class="module-header">
        <div>
            <h1>Presupuestos</h1>
            <p class="text-muted mb-0">Consulta y seguimiento de presupuestos comerciales.</p>
        </div>
        <div class="module-toolbar">
            <button type="submit" form="form-presupuestos">Buscar</button>
        </div>
    </div>

    <section class="resumen">
        <div class="dato">Presupuestos <strong>{{ method_exists($presupuestos, 'total') ? $presupuestos->total() : $presupuestos->count() }}</strong></div>
    </section>

    <form class="filter-strip erp-card" id="form-presupuestos" method="get" action="{{ url('/presupuestos') }}">
        <label for="buscar-presupuesto">ID
            <input id="buscar-presupuesto" name="q" type="search" value="{{ $q }}" autocomplete="off" placeholder="Buscar presupuesto">
        </label>
        <label for="buscar-cliente-presupuesto">Cliente
            <input id="buscar-cliente-presupuesto" type="search" autocomplete="off" placeholder="Buscar cliente">
            <ul id="sugerencias-clientes-presupuesto"></ul>
        </label>
        <label for="buscar-producto-presupuesto">Producto
            <input id="buscar-producto-presupuesto" type="search" autocomplete="off" placeholder="Buscar producto">
            <ul id="sugerencias-productos-presupuesto"></ul>
        </label>
        <a class="btn btn-light-action btn-sm" href="{{ url('/presupuestos') }}">Limpiar</a>
    </form>

    <div class="fill-panel table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Subtotal</th>
                    <th>Descuento</th>
                    <th>Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($presupuestos as $presupuesto)
                    <tr>
                        <td>{{ $presupuesto['id'] ?? '' }}</td>
                        <td>{{ $presupuesto['cliente'] ?? '' }}</td>
                        <td>{{ $presupuesto['fecha'] ?? '' }}</td>
                        <td>{{ $presupuesto['subtotal'] ?? 0 }}</td>
                        <td>{{ $presupuesto['descuento'] ?? 0 }}</td>
                        <td>{{ $presupuesto['total'] ?? 0 }}</td>
                        <td class="acciones">
                            <button class="btn btn-light-action btn-sm" type="button" data-comprobante-url="{{ route('presupuestos.ticket', ['id' => $presupuesto['id'] ?? 0]) }}" data-comprobante-titulo="Presupuesto #{{ $presupuesto['id'] ?? 0 }}">Ver detalle</button>
                            <button class="btn btn-light-action btn-sm" type="button" data-comprobante-url="{{ route('presupuestos.ticket', ['id' => $presupuesto['id'] ?? 0]) }}" data-comprobante-titulo="Presupuesto #{{ $presupuesto['id'] ?? 0 }}">Imprimir</button>
                            <a class="btn btn-light-action btn-sm" href="{{ url('/presupuestos/' . ($presupuesto['id'] ?? 0) . '/pdf') }}">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Busca un presupuesto por ID.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $presupuestos->links() }}
</div>

<x-comprobante-flotante />
@endsection

@push('scripts')
<script>
const cliente = document.getElementById('buscar-cliente-presupuesto');
        const producto = document.getElementById('buscar-producto-presupuesto');
        const listaClientes = document.getElementById('sugerencias-clientes-presupuesto');
        const listaProductos = document.getElementById('sugerencias-productos-presupuesto');
        let esperaCliente = null;
        let esperaProducto = null;

        const renderizar = (contenedor, items, etiqueta) => {
            contenedor.innerHTML = '';
            items.forEach((item) => {
                const li = document.createElement('li');
                li.textContent = etiqueta(item);
                contenedor.appendChild(li);
            });
        };

        cliente.addEventListener('input', () => {
            window.clearTimeout(esperaCliente);
            esperaCliente = window.setTimeout(async () => {
                const q = cliente.value.trim();
                const respuesta = q === '' ? null : await fetch(`{{ url('/presupuestos/clientes') }}?q=${encodeURIComponent(q)}`);
                const datos = respuesta === null ? [] : await respuesta.json();
                renderizar(listaClientes, datos, (item) => `${item.nombre || ''} ${item.documento || ''}`);
            }, 300);
        });

        producto.addEventListener('input', () => {
            window.clearTimeout(esperaProducto);
            esperaProducto = window.setTimeout(async () => {
                const q = producto.value.trim();
                const respuesta = q === '' ? null : await fetch(`{{ url('/presupuestos/productos') }}?q=${encodeURIComponent(q)}`);
                const datos = respuesta === null ? [] : await respuesta.json();
                renderizar(listaProductos, datos, (item) => `${item.cod_barras || ''} ${item.nombre || ''} ${item.precio || item.precio_final || 0}`);
            }, 300);
        });
</script>
@endpush

