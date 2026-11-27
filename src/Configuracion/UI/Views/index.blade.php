@extends('core::layouts.app')

@section('titulo', 'Configuracion')

@section('contenido')
<div class="compact-screen configuracion-screen">
    <div class="module-header">
        <div>
            <h1>Configuracion</h1>
            <p class="text-muted mb-0"> Configuración financiera del módulo de ventas.</p>
        </div>
    </div>

    <form id="form-configuracion-financiacion" class="content-panel erp-card">
        <div class="module-header mb-2">
            <div>
                <h2 class="h5 mb-1">Financiacion de ventas</h2>
                <p class="text-muted mb-0">Valores predeterminados para nuevas cuentas corrientes.</p>
            </div>
        </div>
        <div class="d-flex align-items-center justify-content-between gap-3 border rounded p-2 mb-2">
            <div>
                <label class="form-label fw-semibold mb-0" for="stock-general-habilitado">Stock general</label>
                <div class="small text-muted">
                    Permite compartir un mismo stock entre varios productos mediante factores de conversión.
                </div>
            </div>
            <input
                class="erp-switch-control flex-shrink-0"
                id="stock-general-habilitado"
                name="stock_general_habilitado"
                type="checkbox"
                role="switch"
                value="1"
                data-valor-guardado="{{ ($configuracion['stock_general_habilitado'] ?? '1') === '1' ? '1' : '0' }}"
                @checked(($configuracion['stock_general_habilitado'] ?? '1') === '1')
            >
        </div>
        <div class="row g-2">
            <div class="col-md-3">
                <label class="form-label" for="ventas-interes">Interes predeterminado (%)</label>
                <input class="form-control" name="ventas_interes_predeterminado" id="ventas-interes" type="number" min="0" step="0.01" value="{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::decimalEntrada((string) ($configuracion['ventas_interes_predeterminado'] ?? 0)) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="ventas-tipo-interes">Tipo de interes</label>
                <select class="form-select" name="ventas_tipo_interes_predeterminado" id="ventas-tipo-interes">
                    <option value="TOTAL" @selected(($configuracion['ventas_tipo_interes_predeterminado'] ?? 'TOTAL') === 'TOTAL')>Total</option>
                    <option value="MENSUAL" @selected(($configuracion['ventas_tipo_interes_predeterminado'] ?? 'TOTAL') === 'MENSUAL')>Mensual</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="ventas-cuotas-maximas">Cantidad maxima de cuotas</label>
                <input class="form-control" name="ventas_cuotas_maximas" id="ventas-cuotas-maximas" type="number" min="1" step="1" value="{{ $configuracion['ventas_cuotas_maximas'] ?? 12 }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="ventas-aviso-dias">Avisar antes del vencimiento</label>
                <select class="form-select" name="ventas_aviso_vencimiento_dias" id="ventas-aviso-dias">
                    @foreach ([0, 1, 3, 7, 15, 30] as $diasAviso)
                        <option value="{{ $diasAviso }}" @selected((int) ($configuracion['ventas_aviso_vencimiento_dias'] ?? 3) === $diasAviso)>{{ $diasAviso === 0 ? 'El mismo dia' : $diasAviso.' dias antes' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 d-flex align-items-center justify-content-end gap-2">
                <span id="estado-configuracion-financiacion" class="text-muted"></span>
                <button class="btn btn-primary" type="submit">Guardar</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const formConfiguracionFinanciacion = document.getElementById('form-configuracion-financiacion');
const estadoConfiguracionFinanciacion = document.getElementById('estado-configuracion-financiacion');
const controlStockGeneral = document.getElementById('stock-general-habilitado');
const tokenConfiguracion = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

formConfiguracionFinanciacion.addEventListener('submit', async (event) => {
    event.preventDefault();
    const datos = new FormData(formConfiguracionFinanciacion);
    const respuesta = await window.operacionesERP.solicitar('{{ url('/configuracion') }}', {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': tokenConfiguracion,
        },
        body: datos,
    });
    const payload = await respuesta.json();

    if (respuesta.ok) {
        controlStockGeneral.dataset.valorGuardado = controlStockGeneral.checked ? '1' : '0';
    } else {
        controlStockGeneral.checked = controlStockGeneral.dataset.valorGuardado === '1';
    }
});
</script>
@endpush
