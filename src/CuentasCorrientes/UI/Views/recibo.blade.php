<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo Nº {{ (int) ($recibo['id'] ?? 0) }}</title>
    <style>
        @page { size: {{ $medidas['page_size'] ?? '80mm auto' }}; margin: {{ $medidas['page_margin'] ?? '0' }}; }
        * { box-sizing: border-box; }
        html, body { background: #fff; margin: 0; padding: 0; }
        body { color: #111; font-family: Arial, sans-serif; font-size: 12px; line-height: 1.3; }
        .recibo { margin: 0 auto; max-width: 100%; padding: {{ $medidas['ticket_padding'] ?? '3mm' }}; width: {{ $medidas['ticket_width'] ?? '80mm' }}; }
        .separador { border-top: 1px dashed #111; margin: 7px 0; }
        .recibo-titulo { align-items: baseline; display: flex; gap: 8px; justify-content: space-between; }
        .recibo-titulo h1 { font-size: 1.05em; margin: 0; text-transform: uppercase; }
        .recibo-fila { display: flex; gap: 8px; justify-content: space-between; padding: 2px 0; }
        .recibo-fila span { min-width: 0; overflow-wrap: anywhere; }
        .recibo-fila strong { max-width: 68%; overflow-wrap: anywhere; text-align: right; }
        .recibo-importe { white-space: nowrap; }
        .recibo-total { border-top: 2px solid #111; font-size: 1.08em; font-weight: 800; margin-top: 7px; padding-top: 6px; }
        .recibo-anulado { border: 2px solid #b4232d; color: #b4232d; font-weight: 800; margin: 7px 0; padding: 5px; text-align: center; }
        .recibo-pie { border-top: 1px dashed #111; font-size: .82em; margin-top: 9px; padding-top: 7px; text-align: center; }
        @media print { body { width: {{ $medidas['body_width'] ?? 'auto' }}; } }
    </style>
    @if (! empty($imprimir) && $existe)
        {{-- Documento imprimible: única excepción permitida a «sin JavaScript» (DEC-2026-11-30-04). --}}
        <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 250); });</script>
    @endif
</head>
<body>
@if ($existe)
    <main class="recibo">
        <x-encabezado-comercio-ventas :configuracion="$empresa" :medidas="$medidas" />
        <div class="separador"></div>
        <div class="recibo-titulo">
            <h1>Recibo de pago</h1>
            <strong>N.º {{ (int) $recibo['id'] }}</strong>
        </div>
        <div class="separador"></div>
        @if (($recibo['estado'] ?? 'VIGENTE') === 'ANULADO')
            <div class="recibo-anulado">RECIBO ANULADO</div>
            <div class="recibo-fila"><span>Anulado el</span><strong>{{ $recibo['anulado_en'] ?? '' }}</strong></div>
            <div class="recibo-fila"><span>Motivo</span><strong>{{ $recibo['motivo_anulacion'] ?? '' }}</strong></div>
            @if (trim((string) ($recibo['usuario_anulacion_nombre'] ?? '')) !== '')
                <div class="recibo-fila"><span>Usuario</span><strong>{{ $recibo['usuario_anulacion_nombre'] }}</strong></div>
            @endif
            <div class="separador"></div>
        @endif
        <div class="recibo-fila"><span>Fecha</span><strong>{{ $recibo['fecha'] ?? '' }}</strong></div>
        <div class="recibo-fila"><span>Cliente</span><strong>{{ $recibo['cliente_nombre'] ?? '' }}</strong></div>
        @if ((int) ($recibo['id_venta'] ?? 0) > 0)
            <div class="recibo-fila"><span>Venta relacionada</span><strong>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::identificador((int) $recibo['id_venta']) }}</strong></div>
        @endif
        <div class="recibo-fila"><span>Forma de pago</span><strong>{{ $recibo['forma_pago_nombre'] ?? $recibo['forma_pago'] ?? '' }}</strong></div>
        @if (trim((string) ($recibo['cliente_documento'] ?? '')) !== '')
            <div class="recibo-fila"><span>Documento</span><strong>{{ \Ventas\Core\Domain\Servicios\PresentacionVisual::documento($recibo['cliente_tipo_documento'] ?? '', $recibo['cliente_documento']) }}</strong></div>
        @endif
        <div class="recibo-fila"><span>Usuario</span><strong>{{ $recibo['usuario_nombre'] ?? 'Sistema' }}</strong></div>
        <div class="recibo-fila"><span>Observación</span><strong>{{ $recibo['observacion'] ? \Ventas\Core\Domain\Servicios\PresentacionVisual::referenciasComerciales($recibo['observacion']) : 'Sin observación' }}</strong></div>
        @if ((int) ($recibo['id_pago'] ?? 0) > 0)
            <div class="recibo-fila">
                <span>Importe aplicado</span>
                <strong class="recibo-importe">{{ $recibo['monto_aplicado_formateado'] ?? '' }}</strong>
            </div>
            <div class="recibo-fila">
                <span>Saldo anterior</span>
                <strong class="recibo-importe">{{ $recibo['saldo_anterior_formateado'] ?? '' }}</strong>
            </div>
            <div class="recibo-fila">
                <span>Saldo posterior</span>
                <strong class="recibo-importe">{{ $recibo['saldo_nuevo_formateado'] ?? '' }}</strong>
            </div>
        @endif
        @if (bccomp((string) ($recibo['saldo_favor_generado'] ?? '0'), '0', 30) === 1)
            <div class="recibo-fila">
                <span>Saldo a favor generado</span>
                <strong class="recibo-importe">{{ $recibo['saldo_favor_generado_formateado'] ?? '' }}</strong>
            </div>
        @endif
        <div class="recibo-fila recibo-total">
            <span>Importe recibido</span>
            <strong class="recibo-importe">{{ $recibo['monto_formateado'] ?? '' }}</strong>
        </div>
        @if (trim((string) ($empresa['texto_pie_ticket'] ?? '')) !== '')
            <footer class="recibo-pie">{!! nl2br(e((string) $empresa['texto_pie_ticket'])) !!}</footer>
        @endif
    </main>
@else
    <main class="recibo">No se encontró el recibo solicitado.</main>
@endif
</body>
</html>
