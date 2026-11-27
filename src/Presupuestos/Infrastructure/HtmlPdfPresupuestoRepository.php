<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Infrastructure;

use Dompdf\Dompdf;
use Throwable;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Configuracion\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Core\Domain\Servicios\PresentacionVisual;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Presupuestos\Domain\Repositorios\ComprobantePresupuestoRepository;

final class HtmlPdfPresupuestoRepository implements ComprobantePresupuestoRepository
{
    public function __construct(
        private readonly ConfiguracionRepository $configuracionRepository,
        private readonly FormatoImpresionComprobante $formatoImpresionComprobante,
        private readonly FormateadorMoneda $formateadorMoneda
    ) {}

    public function renderizarTicket(array $presupuesto, array $items, bool $paraPdf, bool $autoPrint): string
    {
        $id = (int) $presupuesto['id'];
        $fecha = htmlspecialchars((string) $presupuesto['fecha']);
        $cliente = htmlspecialchars((string) $presupuesto['cliente_nombre']);
        $usuario = htmlspecialchars((string) $presupuesto['usuario_nombre']);
        $contexto = ContextoMonetario::desdeDatosPersistidos($presupuesto);
        $moneda = htmlspecialchars($contexto->codigo());
        $total = htmlspecialchars($this->formateadorMoneda->formatearContexto(
            (string) ($presupuesto['total'] ?? '0'),
            $contexto
        ));
        $listaPrecio = htmlspecialchars((string) ($presupuesto['lista_precio_nombre'] ?? 'No registrada'));
        $planPagoRaw = (string) ($presupuesto['plan_pago'] ?? 'CONTADO');
        $planPago = htmlspecialchars($planPagoRaw === 'CUENTA_CORRIENTE' ? 'Cuenta corriente' : 'Contado');
        $formaPago = htmlspecialchars((string) ($presupuesto['forma_pago_nombre'] ?? 'No aplica'));
        $config = $this->configuracionRepository->obtenerFiscal();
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
        $marcaPresupuesto = $encabezadoHtml;
        $filas = '';

        foreach ($items as $item) {
            $producto = htmlspecialchars((string) $item['producto_nombre']);
            $cantidad = htmlspecialchars(PresentacionVisual::decimal((string) $item['cantidad']));
            $precioUnitario = htmlspecialchars($this->formateadorMoneda->formatearContexto(
                (string) ($item['precio_unit'] ?? '0'),
                $contexto
            ));
            $descuento = htmlspecialchars(PresentacionVisual::decimal((string) $item['descuento']));
            $subtotal = htmlspecialchars($this->formateadorMoneda->formatearContexto(
                (string) ($item['subtotal'] ?? '0'),
                $contexto
            ));
            $filas .= "<tr><td>$producto<br><span>$cantidad x <span class='money'>$precioUnitario</span> Desc $descuento%</span></td><td class='num'>$subtotal</td></tr>";
        }

        $accionesHtml = $paraPdf ? '' : "<div class='actions'><button type='button' onclick='window.print()'>Imprimir</button><button type='button' onclick='window.close()'>Cerrar</button></div>";
        $autoPrintHtml = (! $paraPdf && $autoPrint) ? "<script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 250); });</script>" : '';
        $html = "<!doctype html>
            <html lang='es'><head><meta charset='utf-8'><style>
            @page { size: ".$medidas['page_size'].'; margin: '.$medidas['page_margin']."; }
            body { font-family: $ticketFuente, DejaVu Sans, sans-serif; font-size: {$ticketTamano}px; color: #111; }
            .actions { width: ".$medidas['actions_width'].'; max-width: 100%; padding: 6px; display: flex; gap: 6px; margin: 0 auto 6px; }
            .ticket { width: '.$medidas['ticket_width'].'; max-width: 100%; padding: '.$medidas['ticket_padding'].'; margin: 0 auto; }
            button { border: 0; border-radius: 6px; padding: 6px 8px; background: #0e7490; color: white; font-weight: 600; cursor: pointer; font-size: 9px; }
            .center { text-align: center; }
            .logo-wrap { margin: 0 0 4px; padding: 0; background: #fff; line-height: 0; }
            .logo { display: block; width: auto; max-width: 100%; max-height: 90px; object-fit: contain; margin: 0 auto; background: #fff; }
            .brand { font-size: 12px; font-weight: bold; }
            .marca { width: 34px; height: 34px; border: 2px solid #111; margin: 4px auto; text-align: center; font-size: 25px; font-weight: bold; line-height: 34px; }
            .sep { border-top: 1px dashed #111; margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; }
            td { padding: 3px 0; border-bottom: 1px dotted #999; vertical-align: top; }
            td span { font-size: 8px; color: #333; }
            .num { text-align: right; white-space: nowrap; }
            .money { white-space: nowrap; }
            .total { display: flex; justify-content: space-between; font-size: 12px; font-weight: bold; }
            .total b { white-space: nowrap; }
            .legal { border: 1px solid #111; padding: 4px; text-align: center; font-weight: bold; }
            @media print { .actions { display: none; } body { width: '.$medidas['body_width'].'; } .ticket { margin: 0 auto; } }
            </style></head><body>
            '.$accionesHtml."
            <div class='ticket'>
            $marcaPresupuesto
            <div class='marca'>X</div>
            <div class='legal'>DOCUMENTO NO VALIDO COMO FACTURA</div>
            <div class='center'><b>PRESUPUESTO #$id</b></div>
            <div class='sep'></div>
            <div><b>Fecha:</b> $fecha</div>
            <div><b>Cliente:</b> $cliente</div>
            <div><b>Moneda:</b> $moneda</div>
            <div><b>Vendedor:</b> $usuario</div>
            <div><b>Lista de precios:</b> $listaPrecio</div>
            <div><b>Plan de pago:</b> $planPago</div>
            <div><b>Forma de pago:</b> $formaPago</div>
            <div class='sep'></div>
            <table><tbody>$filas</tbody></table>
            <div class='sep'></div>
            <div class='total'><span>TOTAL</span><b>$total</b></div>
            ".($pieTicket !== '' ? "<div class='sep'></div><div class='center'>$pieTicket</div>" : '')."
            </div>
            $autoPrintHtml
            </body></html>";

        return $html;
    }

    public function generarPdf(array $presupuesto, array $items): bool
    {
        $ok = false;

        try {
            $html = $this->renderizarTicket($presupuesto, $items, true, false);
            $dompdf = new Dompdf;
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper($this->formatoImpresionComprobante->papelPdf($this->formatoImpresionTicket()), 'portrait');
            $dompdf->render();
            $carpeta = $this->raizProyecto().DIRECTORY_SEPARATOR.'almacenamiento'.DIRECTORY_SEPARATOR.'pdf';

            if (! is_dir($carpeta)) {
                @mkdir($carpeta, 0777, true);
            }

            $archivo = $carpeta.DIRECTORY_SEPARATOR.'presupuesto_'.(int) ($presupuesto['id'] ?? 0).'.pdf';
            $ok = (bool) @file_put_contents($archivo, $dompdf->output());
        } catch (Throwable) {
            $ok = false;
        }

        return $ok;
    }

    public function obtenerArchivoPdf(int $idPresupuesto): array
    {
        $resultado = [
            'ok' => false,
            'nombre' => 'presupuesto_'.$idPresupuesto.'.pdf',
            'contenido' => '',
            'tamano' => 0,
            'archivo' => '',
        ];
        $archivo = $this->raizProyecto().DIRECTORY_SEPARATOR.'almacenamiento'.DIRECTORY_SEPARATOR.'pdf'.DIRECTORY_SEPARATOR.'presupuesto_'.$idPresupuesto.'.pdf';

        if ($idPresupuesto > 0 && is_file($archivo)) {
            $contenido = @file_get_contents($archivo);

            if (is_string($contenido)) {
                $resultado = [
                    'ok' => true,
                    'nombre' => 'presupuesto_'.$idPresupuesto.'.pdf',
                    'contenido' => $contenido,
                    'tamano' => strlen($contenido),
                    'archivo' => $archivo,
                ];
            }
        }

        return $resultado;
    }

    private function medidasImpresionTicket(): array
    {
        $medidas = $this->formatoImpresionComprobante->medidas($this->formatoImpresionTicket());

        return $medidas;
    }

    private function formatoImpresionTicket(): string
    {
        $configuracion = $this->configuracionRepository->obtenerFiscal();
        $empresa = is_array($configuracion['empresa'] ?? null) ? $configuracion['empresa'] : [];
        $formato = $this->formatoImpresionComprobante->normalizar(
            (string) ($empresa['formato_impresion_ticket'] ?? '80')
        );

        return $formato;
    }

    private function raizProyecto(): string
    {
        $raiz = dirname(__DIR__, 3);

        return $raiz;
    }
}
