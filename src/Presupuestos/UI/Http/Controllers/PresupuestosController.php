<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\UI\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Presupuestos\Application\GenerarPdfPresupuesto;
use Ventas\Presupuestos\Application\ObtenerArchivoPdfPresupuesto;
use Ventas\Presupuestos\Application\RenderizarTicketPresupuesto;

/**
 * PDF y ticket de un presupuesto. El listado y el detalle pasaron a Livewire (UI-018).
 * Se quitaron las rutas JSON sin uso (buscar, clientes, productos) y las de alta, edición y baja,
 * que solo respondían «requiere caso de uso».
 */
final class PresupuestosController
{
    public function pdf(int $id, Container $container): Response
    {
        /** @var GenerarPdfPresupuesto $generarPdfPresupuesto */
        $generarPdfPresupuesto = $container->get(GenerarPdfPresupuesto::class);
        /** @var ObtenerArchivoPdfPresupuesto $obtenerArchivoPdfPresupuesto */
        $obtenerArchivoPdfPresupuesto = $container->get(ObtenerArchivoPdfPresupuesto::class);
        $generado = $generarPdfPresupuesto->ejecutar($id);
        $archivo = ($generado['ok'] ?? false) === true ? $obtenerArchivoPdfPresupuesto->ejecutar($id) : ['ok' => false];
        $respuesta = ($archivo['ok'] ?? false) === true
            ? response((string) $archivo['contenido'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.(string) ($archivo['nombre'] ?? 'presupuesto.pdf').'"',
            ])
            : response()->json([
                'ok' => false,
                'error' => (string) ($generado['error'] ?? 'No se pudo obtener el PDF.'),
            ], 404);

        return $respuesta;
    }

    public function ticket(int $id, Request $request, Container $container): Response
    {
        /** @var RenderizarTicketPresupuesto $renderizarTicketPresupuesto */
        $renderizarTicketPresupuesto = $container->get(RenderizarTicketPresupuesto::class);
        $resultado = $renderizarTicketPresupuesto->ejecutar($id, (bool) $request->boolean('auto_print', false));
        $respuesta = ($resultado['ok'] ?? false) === true
            ? response((string) ($resultado['html'] ?? ''), 200, ['Content-Type' => 'text/html; charset=UTF-8'])
            : response()->json($resultado, 404);

        return $respuesta;
    }
}
