<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\UI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Ventas\Configuracion\Application\ObtenerConfiguracionFiscal;
use Ventas\Configuracion\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\CuentasCorrientes\Application\BuscarReciboCuentaCorriente;
use Ventas\CuentasCorrientes\UI\ConFormatoMonetario;

/**
 * Recibo imprimible. UI-032: con ?imprimir=1 abre solo el diálogo de impresión (se carga en un marco invisible de la misma ventana). La consulta de vencidas del aviso del layout anterior se retiró en UI-004.
 * Las pantallas de cuotas y recibos, el cobro, la anulación y las marcas de leída pasaron a Livewire (UI-019).
 */
final class CuentasCorrientesController
{
    use ConFormatoMonetario;

    public function recibo(int $id, Request $request, Container $container): Response
    {
        /** @var BuscarReciboCuentaCorriente $buscarReciboCuentaCorriente */
        $buscarReciboCuentaCorriente = $container->get(BuscarReciboCuentaCorriente::class);
        /** @var ObtenerConfiguracionFiscal $obtenerConfiguracionFiscal */
        $obtenerConfiguracionFiscal = $container->get(ObtenerConfiguracionFiscal::class);
        $recibo = $buscarReciboCuentaCorriente->ejecutar($id);
        $recibo = $recibo !== null
            ? $this->formatearRegistroMonetario(
                $recibo,
                $container,
                ['monto', 'monto_aplicado', 'saldo_anterior', 'saldo_nuevo', 'saldo_favor_generado']
            )
            : null;
        $configuracionFiscal = $obtenerConfiguracionFiscal->ejecutar();
        $empresa = is_array($configuracionFiscal['empresa'] ?? null) ? $configuracionFiscal['empresa'] : [];
        $formato = new FormatoImpresionComprobante;
        $respuesta = response()->view('cuentas-corrientes::recibo', [
            'recibo' => $recibo,
            'existe' => $recibo !== null,
            'empresa' => $empresa,
            'medidas' => $formato->medidas((string) ($empresa['formato_impresion_ticket'] ?? '80')),
            'imprimir' => $request->boolean('imprimir'),
        ], $recibo !== null ? 200 : 404);

        return $respuesta;
    }
}
