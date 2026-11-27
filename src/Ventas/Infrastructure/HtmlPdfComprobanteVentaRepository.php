<?php

declare(strict_types=1);

namespace Ventas\Ventas\Infrastructure;

use Dompdf\Dompdf;
use Throwable;
use Ventas\Configuracion\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Core\Domain\Servicios\PresentacionVisual;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\ConfiguracionVentaRepository;
use Ventas\Ventas\Domain\Repositorios\ComprobanteVentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class HtmlPdfComprobanteVentaRepository implements ComprobanteVentaRepository
{
    public function __construct(
        private readonly ConfiguracionVentaRepository $configuracionVentaRepository,
        private readonly FormatoImpresionComprobante $formatoImpresionComprobante,
        private readonly FormateadorMoneda $formateadorMoneda,
        private readonly CalculadoraImportesVenta $calculadoraImportes
    ) {}

    public function renderizarTicket(array $venta, array $items, bool $paraPdf, bool $autoPrint): string
    {
        $contexto = ContextoMonetario::desdeDatosPersistidos($venta);
        $monedaCodigo = htmlspecialchars($contexto->codigo());
        $fecha = htmlspecialchars((string) $venta['fecha']);
        $cliente = htmlspecialchars((string) $venta['cliente_nombre']);
        $clienteDoc = htmlspecialchars(PresentacionVisual::documento(
            (string) ($venta['tipo_documento'] ?? ''),
            (string) ($venta['cliente_documento'] ?? '')
        ));
        $total = htmlspecialchars($this->formatearImporte($venta['total'] ?? '0', $contexto));
        $planPagoRaw = (string) ($venta['plan_pago'] ?? 'CONTADO');
        $formaPago = htmlspecialchars((string) ($venta['forma_pago_nombre'] ?? ''));
        $tipoTarjeta = htmlspecialchars((string) ($venta['tipo_tarjeta'] ?? ''));
        $cuotasTarjeta = (int) ($venta['cuotas_tarjeta'] ?? 0);
        $tipoComprobante = (int) ($venta['tipo_comprobante'] ?? 98);
        $tipoInfo = $this->tipoComprobante($tipoComprobante);
        $tituloDocumento = htmlspecialchars($tipoComprobante === 97 ? 'Comprobante de venta' : (string) $tipoInfo['texto']);
        $config = $this->configuracionVentaRepository->configuracionFiscal();
        $empresa = is_array($config['empresa'] ?? null) ? $config['empresa'] : [];
        $pieTicket = nl2br(htmlspecialchars((string) ($empresa['texto_pie_ticket'] ?? '')));
        $medidas = $this->medidasImpresionTicket();
        $encabezadoHtml = view('core::components.encabezado-comercio-ventas', [
            'configuracion' => $empresa,
            'medidas' => $medidas,
        ])->render();
        $ticketFuenteConfigurada = (string) ($empresa['ticket_fuente'] ?? 'Arial');
        $ticketFuenteRaw = in_array($ticketFuenteConfigurada, ['Arial', 'Verdana', 'Courier New', 'Tahoma'], true)
            ? $ticketFuenteConfigurada
            : 'Arial';
        $ticketFuente = $ticketFuenteRaw === 'Courier New' ? "'Courier New'" : htmlspecialchars($ticketFuenteRaw);
        $ticketTamano = max(10, min(18, (int) ($empresa['ticket_tamano_fuente'] ?? 12)));
        $filasHtml = '';
        $subtotalBruto = $this->calculadoraImportes->redondear('0', $contexto->decimales());
        $descuentoTotal = $this->calculadoraImportes->redondear('0', $contexto->decimales());

        foreach ($items as $item) {
            $producto = htmlspecialchars((string) $item['producto_nombre']);
            $cantidadRaw = (float) ($item['cantidad'] ?? 0);
            $cantidad = htmlspecialchars(PresentacionVisual::decimal((string) $item['cantidad']));
            $precioUnitarioRaw = (string) ($item['precio_unit'] ?? '0');
            $precioUnitario = htmlspecialchars($this->formatearImporte($precioUnitarioRaw, $contexto));
            $descuentoRaw = (float) ($item['descuento'] ?? 0);
            $subtotalItemRaw = (string) ($item['subtotal'] ?? '0');
            $brutoItem = $this->calculadoraImportes->multiplicar(
                (string) $cantidadRaw,
                $precioUnitarioRaw,
                $contexto->decimales()
            );
            $subtotalBruto = $this->calculadoraImportes->sumar($subtotalBruto, $brutoItem, $contexto->decimales());
            $descuentoItemMonto = $this->calculadoraImportes->sumar($brutoItem, '-'.$subtotalItemRaw, $contexto->decimales());
            $descuentoTotal = $this->calculadoraImportes->sumar($descuentoTotal, $descuentoItemMonto, $contexto->decimales());
            $descuentoTexto = (abs($descuentoRaw - round($descuentoRaw)) < 0.00001)
                ? (string) ((int) round($descuentoRaw))
                : rtrim(rtrim(number_format($descuentoRaw, 2, '.', ''), '0'), '.');
            $descuento = htmlspecialchars(PresentacionVisual::decimal($descuentoTexto));
            $subtotal = htmlspecialchars($this->formatearImporte($subtotalItemRaw, $contexto));
            $detalleDescuento = $descuentoRaw > 0 ? " · Desc. $descuento%" : '';
            $filasHtml .= "<div class='item-row'><div class='item-desc'><strong>$producto</strong><span class='item-detail'>$cantidad x <span class='money'>$precioUnitario</span>$detalleDescuento</span></div><div class='item-price'>$subtotal</div></div>";
        }

        $subtotalBrutoHtml = htmlspecialchars($this->formatearImporte($subtotalBruto, $contexto));
        $descuentoTotalHtml = htmlspecialchars($this->formatearImporte($descuentoTotal, $contexto));
        $importeInteresRaw = (string) ($venta['importe_interes'] ?? '0');
        $importeInteresHtml = htmlspecialchars($this->formatearImporte($importeInteresRaw, $contexto));

        $accionesHtml = $paraPdf ? '' : "<div class='actions'><button type='button' onclick='window.print()'>Imprimir</button><button type='button' onclick='window.close()'>Cerrar</button></div>";
        $autoPrintHtml = (! $paraPdf && $autoPrint) ? "<script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 250); });</script>" : '';
        $formaPagoHtml = $planPagoRaw === 'CUENTA_CORRIENTE' || $formaPago === ''
            ? ''
            : "<div class='data-row'><span>Forma de pago</span><strong>$formaPago</strong></div>";
        $pagoImporteHtml = $planPagoRaw === 'CUENTA_CORRIENTE'
            ? ''
            : "<div class='data-row money-row'><span>Importe pagado</span><strong>".htmlspecialchars($this->formatearImporte($venta['pago_importe'] ?? '0', $contexto)).'</strong></div>';
        $pagoSaldoHtml = $planPagoRaw === 'CUENTA_CORRIENTE'
            ? ''
            : "<div class='data-row money-row'><span>Saldo</span><strong>".htmlspecialchars($this->formatearImporte($venta['pago_saldo'] ?? '0', $contexto)).'</strong></div>';
        $tarjetaHtml = $tipoTarjeta === ''
            ? ''
            : "<div class='data-row'><span>Tarjeta</span><strong>$tipoTarjeta".($cuotasTarjeta > 0 ? " - $cuotasTarjeta cuota(s)" : '').'</strong></div>';
        $clienteDocHtml = $clienteDoc === '' ? '' : "<div class='data-row'><span>Documento</span><strong>$clienteDoc</strong></div>";
        $marcaHtml = $encabezadoHtml;
        $interesResumenHtml = $this->calculadoraImportes->comparar($importeInteresRaw, '0') === 1
            ? "<div class='summary-row'><span>Interés</span><strong>$importeInteresHtml</strong></div>"
            : '';
        $financiacionHtml = '';

        if ($planPagoRaw === 'CUENTA_CORRIENTE') {
            $importeOriginal = htmlspecialchars($this->formatearImporte($venta['importe_financiado'] ?? '0', $contexto));
            $fechaInicio = htmlspecialchars((string) ($venta['fecha_inicio'] ?? ''));
            $tipoInteresRaw = (string) ($venta['tipo_interes'] ?? 'TOTAL');
            $tipoInteres = $tipoInteresRaw === 'MENSUAL' ? 'Mensual' : 'Total';
            $porcentajeInteresRaw = (float) ($venta['porcentaje_interes'] ?? 0);
            $porcentajeInteresTexto = rtrim(rtrim(number_format($porcentajeInteresRaw, 2, '.', ''), '0'), '.');
            $porcentajeInteres = htmlspecialchars($porcentajeInteresTexto);
            $modalidad = (string) ($venta['modalidad_vencimiento'] ?? 'INTERVALO');
            $intervaloCantidad = (int) ($venta['intervalo_cantidad'] ?? 1);
            $intervaloUnidadRaw = strtoupper((string) ($venta['intervalo_unidad'] ?? 'MESES'));
            $unidadesIntervalo = [
                'DIAS' => ['día', 'días'],
                'SEMANAS' => ['semana', 'semanas'],
                'MESES' => ['mes', 'meses'],
            ];
            $unidadIntervalo = $unidadesIntervalo[$intervaloUnidadRaw] ?? $unidadesIntervalo['MESES'];
            $intervaloUnidad = htmlspecialchars($intervaloCantidad === 1 ? $unidadIntervalo[0] : $unidadIntervalo[1]);
            $diaFijo = (int) ($venta['dia_fijo'] ?? 0);
            $periodicidad = $modalidad === 'DIA_FIJO'
                ? 'Día fijo '.$diaFijo
                : 'Cada '.$intervaloCantidad.' '.$intervaloUnidad;
            $cuotasHtml = '';

            foreach ((array) ($venta['cuotas_financiacion'] ?? []) as $cuota) {
                $numeroCuota = (int) ($cuota['numero'] ?? 0);
                $fechaCuota = htmlspecialchars((string) ($cuota['vencimiento'] ?? ''));
                $montoCuota = htmlspecialchars($this->formatearImporte($cuota['monto'] ?? '0', $contexto));
                $cuotasHtml .= "<div class='installment-row'><span>Cuota $numeroCuota · $fechaCuota</span><strong>$montoCuota</strong></div>";
            }

            $financiacionHtml = "<section class='financing'>"
                ."<div class='section-title'>Financiación</div>"
                ."<div class='data-row money-row'><span>Capital</span><strong>$importeOriginal</strong></div>"
                ."<div class='data-row'><span>Condición</span><strong>$tipoInteres $porcentajeInteres%</strong></div>"
                ."<div class='data-row'><span>Primer vencimiento</span><strong>$fechaInicio</strong></div>"
                ."<div class='data-row'><span>Periodicidad</span><strong>$periodicidad</strong></div>"
                .$cuotasHtml
                .'</section>';
        }

        $pageSize = (string) $medidas['page_size'];
        $pageMargin = (string) $medidas['page_margin'];
        $ticketWidth = (string) $medidas['ticket_width'];
        $ticketPadding = (string) $medidas['ticket_padding'];
        $bodyWidth = (string) $medidas['body_width'];
        $actionsWidth = (string) $medidas['actions_width'];
        $pieHtml = $pieTicket !== '' ? "<footer class='footer'>$pieTicket</footer>" : '';
        $html = "<!doctype html>
<html lang='es'>
<head>
  <meta charset='utf-8'>
  <meta name='viewport' content='width=device-width, initial-scale=1'>
  <title>$tituloDocumento</title>
  <style>
    @page { size: $pageSize; margin: $pageMargin; }
    * { box-sizing: border-box; }
    html, body { background: #fff; margin: 0; padding: 0; }
    body { color: #000; font-family: $ticketFuente, Arial, sans-serif; font-size: {$ticketTamano}px; line-height: 1.3; }
    .ticket { width: $ticketWidth; max-width: 100%; padding: $ticketPadding; margin: 0 auto; }
    .center { text-align: center; }
    .logo-wrap { background: #fff; line-height: 0; margin: 0 0 5px; padding: 0; }
    .logo { display: block; width: auto; max-width: 100%; max-height: 90px; object-fit: contain; margin: 0 auto; background: #fff; }
    .commerce { text-align: center; }
    .brand { font-size: 1.18em; font-weight: 800; line-height: 1.1; margin-bottom: 3px; overflow-wrap: anywhere; }
    .commerce-data { font-size: .82em; line-height: 1.25; overflow-wrap: anywhere; }
    .divider { border-top: 1px dashed #000; margin: 7px 0; }
    .section-title { font-size: .9em; font-weight: 800; letter-spacing: .02em; margin-bottom: 4px; text-transform: uppercase; }
    .data-row, .summary-row, .installment-row { display: flex; gap: 5px; justify-content: space-between; width: 100%; }
    .data-row { font-size: .86em; padding: 1px 0; }
    .data-row span, .summary-row span, .installment-row span { min-width: 0; overflow-wrap: anywhere; }
    .data-row strong, .summary-row strong, .installment-row strong { text-align: right; }
    .summary-row strong, .installment-row strong { white-space: nowrap; }
    .money, .money-row strong { white-space: nowrap; }
    .customer .data-row strong { max-width: 68%; overflow-wrap: anywhere; }
    .items { margin-top: 7px; }
    .item-row { border-bottom: 1px dotted #999; display: flex; gap: 5px; justify-content: space-between; padding: 4px 0; }
    .item-desc { flex: 1 1 auto; min-width: 0; overflow-wrap: anywhere; }
    .item-desc strong { display: block; font-size: .9em; }
    .item-detail { color: #333; display: block; font-size: .78em; margin-top: 1px; }
    .item-price { flex: 0 0 auto; font-size: .88em; font-weight: 700; text-align: right; white-space: nowrap; }
    .summary { margin-top: 6px; }
    .summary-row { font-size: .88em; padding: 1px 0; }
    .summary-row.total { border-top: 2px solid #000; font-size: 1.08em; font-weight: 800; margin-top: 4px; padding-top: 5px; }
    .financing { border-top: 1px dashed #000; margin-top: 8px; padding-top: 7px; }
    .installment-row { border-top: 1px dotted #aaa; font-size: .78em; margin-top: 3px; padding-top: 3px; }
    .footer { border-top: 1px dashed #000; font-size: .82em; margin-top: 9px; padding-top: 7px; text-align: center; }
    .actions { width: $actionsWidth; max-width: 100%; padding: 6px; display: flex; gap: 6px; margin: 0 auto 6px; }
    button, .actions a { border: 0; border-radius: 6px; padding: 6px 8px; background: #0e7490; color: white; font-weight: 600; cursor: pointer; font-size: 9px; text-decoration: none; display: inline-flex; align-items: center; }
    @media print { .actions { display: none; } body { width: $bodyWidth; } .ticket { margin: 0 auto; } }
  </style>
</head>
<body>
  $accionesHtml
  <main class='ticket'>
    $marcaHtml
    <div class='divider'></div>
    <section class='customer'>
      <div class='data-row'><span>Fecha</span><strong>$fecha</strong></div>
      <div class='data-row'><span>Moneda</span><strong>$monedaCodigo</strong></div>
      <div class='data-row'><span>Cliente</span><strong>$cliente</strong></div>
      $clienteDocHtml
      $formaPagoHtml
      $pagoImporteHtml
      $pagoSaldoHtml
      $tarjetaHtml
    </section>
    <section class='items'>
      <div class='section-title'>Productos</div>
      $filasHtml
    </section>
    <section class='summary'>
      <div class='summary-row'><span>Subtotal</span><strong>$subtotalBrutoHtml</strong></div>
      <div class='summary-row'><span>Descuento</span><strong>$descuentoTotalHtml</strong></div>
      $interesResumenHtml
      <div class='summary-row total'><span>Total</span><strong>$total</strong></div>
    </section>
    $financiacionHtml
    $pieHtml
  </main>
  $autoPrintHtml
</body>
</html>";

        return $html;
    }

    public function generarPdf(array $venta, array $items, int $tipoComprobante): bool
    {
        $ok = false;

        try {
            $html = $this->renderizarTicket($venta, $items, true, false);
            $dompdf = new Dompdf;
            $dompdf->loadHtml($html, 'UTF-8');
            $formatoImpresion = $this->formatoImpresionTicket();
            $dompdf->setPaper($this->formatoImpresionComprobante->papelPdf($formatoImpresion), 'portrait');

            $dompdf->render();
            $carpeta = $this->raizProyecto().DIRECTORY_SEPARATOR.'almacenamiento'.DIRECTORY_SEPARATOR.'pdf';

            if (! is_dir($carpeta)) {
                @mkdir($carpeta, 0777, true);
            }

            $archivo = $carpeta.DIRECTORY_SEPARATOR.'venta_'.(int) ($venta['id'] ?? 0).'.pdf';
            $ok = (bool) @file_put_contents($archivo, $dompdf->output());
        } catch (Throwable) {
            $ok = false;
        }

        return $ok;
    }

    public function obtenerArchivoPdf(int $idVenta): array
    {
        $resultado = [
            'ok' => false,
            'nombre' => 'venta_'.$idVenta.'.pdf',
            'contenido' => '',
            'tamano' => 0,
            'archivo' => '',
        ];
        $archivo = $this->raizProyecto().DIRECTORY_SEPARATOR.'almacenamiento'.DIRECTORY_SEPARATOR.'pdf'.DIRECTORY_SEPARATOR.'venta_'.$idVenta.'.pdf';

        if ($idVenta > 0 && is_file($archivo)) {
            $contenido = @file_get_contents($archivo);

            if (is_string($contenido)) {
                $resultado = [
                    'ok' => true,
                    'nombre' => 'venta_'.$idVenta.'.pdf',
                    'contenido' => $contenido,
                    'tamano' => strlen($contenido),
                    'archivo' => $archivo,
                ];
            }
        }

        return $resultado;
    }

    private function tipoComprobante(int $codigo): array
    {
        $tipos = [
            97 => ['letra' => 'X', 'texto' => 'Ticket', 'fiscal' => false],
            98 => ['letra' => 'X', 'texto' => 'Factura X', 'fiscal' => false],
            1 => ['letra' => 'A', 'texto' => 'Factura A', 'fiscal' => true],
            6 => ['letra' => 'B', 'texto' => 'Factura B', 'fiscal' => true],
            11 => ['letra' => 'C', 'texto' => 'Factura C', 'fiscal' => true],
            19 => ['letra' => 'E', 'texto' => 'Factura E', 'fiscal' => true],
            3 => ['letra' => 'A', 'texto' => 'Nota de credito A', 'fiscal' => true],
            8 => ['letra' => 'B', 'texto' => 'Nota de credito B', 'fiscal' => true],
            13 => ['letra' => 'C', 'texto' => 'Nota de credito C', 'fiscal' => true],
            21 => ['letra' => 'E', 'texto' => 'Nota de credito E', 'fiscal' => true],
            2 => ['letra' => 'A', 'texto' => 'Nota de debito A', 'fiscal' => true],
            7 => ['letra' => 'B', 'texto' => 'Nota de debito B', 'fiscal' => true],
            12 => ['letra' => 'C', 'texto' => 'Nota de debito C', 'fiscal' => true],
            20 => ['letra' => 'E', 'texto' => 'Nota de debito E', 'fiscal' => true],
            99 => ['letra' => 'X', 'texto' => 'Presupuesto', 'fiscal' => false],
        ];
        $tipo = $tipos[$codigo] ?? $tipos[98];
        $tipo['codigo'] = array_key_exists($codigo, $tipos) ? $codigo : 98;

        return $tipo;
    }

    private function formatoImpresionTicket(): string
    {
        $config = $this->configuracionVentaRepository->configuracionFiscal();
        $empresa = is_array($config['empresa'] ?? null) ? $config['empresa'] : [];
        $formato = $this->formatoImpresionComprobante->normalizar(
            (string) ($empresa['formato_impresion_ticket'] ?? '80')
        );

        return $formato;
    }

    private function medidasImpresionTicket(): array
    {
        $medidas = $this->formatoImpresionComprobante->medidas($this->formatoImpresionTicket());

        return $medidas;
    }

    private function formatearImporte(mixed $valor, ContextoMonetario $contexto): string
    {
        $importe = $this->formateadorMoneda->formatearContexto((string) $valor, $contexto);

        return $importe;
    }

    private function raizProyecto(): string
    {
        $raiz = dirname(__DIR__, 3);

        return $raiz;
    }
}
