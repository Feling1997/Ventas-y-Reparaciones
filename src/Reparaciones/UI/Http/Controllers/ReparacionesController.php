<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\UI\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;
use Ventas\Reparaciones\Application\AdaptarImagenMonocromaticaReparaciones;
use Ventas\Reparaciones\Application\GenerarTicketReparacion;
use Ventas\Reparaciones\Application\ObtenerImagenConfiguracionReparaciones;
use Ventas\Reparaciones\Application\ObtenerMetricasReparaciones;
use Ventas\Reparaciones\Application\ObtenerSaludReparaciones;
use Ventas\Reparaciones\Application\RegistrarAuditoriaReparacion;

/**
 * Lo que queda de Reparaciones fuera de Livewire (UI-023): el ticket imprimible (se abre en otra pestaña),
 * la imagen del encabezado y las consultas JSON de métricas y salud. Las pantallas viven en src/Reparaciones/UI/Livewire.
 */
final class ReparacionesController
{
    public function imagenConfiguracion(Request $request, ObtenerImagenConfiguracionReparaciones $obtenerImagen, AdaptarImagenMonocromaticaReparaciones $adaptarImagen): Response
    {
        $imagen = $obtenerImagen->ejecutar();

        if ($imagen['encontrada'] && $request->boolean('monocromatica')) {
            $adaptada = $adaptarImagen->ejecutar($imagen['contenido'], $imagen['mime']);
            $imagen['contenido'] = $adaptada['contenido'];
            $imagen['mime'] = $adaptada['mime'];
        }

        $estado = $imagen['encontrada'] ? 200 : 404;
        $contenido = $imagen['encontrada'] ? $imagen['contenido'] : '';
        $encabezados = $imagen['encontrada']
            ? ['Content-Type' => $imagen['mime'], 'Cache-Control' => 'no-store, max-age=0']
            : [];

        return response($contenido, $estado, $encabezados);
    }

    public function ticket(int $id, Request $request, GenerarTicketReparacion $generarTicket): Response
    {
        $inicio = microtime(true);

        try {
            $resultado = $generarTicket->ejecutar($id, $request->boolean('incluir_pin'));
        } catch (Throwable $exception) {
            $this->registrarAuditoria($inicio, 'exception', 'critico', $exception->getMessage(), $id);
            throw $exception;
        }

        $estado = $resultado['ok'] === true ? 200 : 404;
        $html = (string) ($resultado['html'] ?? 'Ticket no encontrado');

        if ($estado === 200 && $request->boolean('imprimir')) {
            // Abre el diálogo de impresión de Chrome al cargar (mismo criterio que el comprobante de venta con auto_print).
            $script = "<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 250); });</script>";
            $html = str_contains($html, '</body>') ? str_replace('</body>', $script . '</body>', $html) : $html . $script;
        }
        $this->registrarAuditoria($inicio, $estado === 200 ? 'ok' : 'error', $estado === 200 ? 'bajo' : 'medio', $estado === 200 ? null : 'HTTP 404', $id);

        return response($html, $estado);
    }

    public function metricas(ObtenerMetricasReparaciones $obtenerMetricas): JsonResponse
    {
        $metricas = $obtenerMetricas->ejecutar();

        return response()->json($metricas);
    }

    public function salud(ObtenerSaludReparaciones $obtenerSalud): JsonResponse
    {
        $salud = $obtenerSalud->ejecutar();

        return response()->json($salud);
    }

    private function registrarAuditoria(float $inicio, string $resultado, string $severidad, ?string $mensaje, int $reparacionId): void
    {
        app(RegistrarAuditoriaReparacion::class)->ejecutar([
            'accion' => 'ticket',
            'usuario' => auth()->id(),
            'reparacion_id' => $reparacionId,
            'tiempo_ms' => (int) round((microtime(true) - $inicio) * 1000),
            'resultado' => $resultado,
            'severidad' => $severidad,
            'mensaje' => $mensaje,
        ]);
    }
}
