<?php

declare(strict_types=1);

namespace Ventas\Ventas\UI\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Ventas\Application\RenderizarTicketVenta;

/**
 * Lo que queda de Ventas fuera de Livewire (UI-024): el ticket imprimible, que se abre en otra pestaña.
 * Nueva venta, Consultar ventas y el detalle viven en src/Ventas/UI/Livewire.
 */
final class NuevaVentaController
{
    public function imprimir(int $id, Request $request, Container $container): Response
    {
        /** @var RenderizarTicketVenta $renderizarTicketVenta */
        $renderizarTicketVenta = $container->get(RenderizarTicketVenta::class);
        $resultado = $renderizarTicketVenta->ejecutar($id, (bool) $request->boolean('auto_print', false));
        $respuesta = ($resultado['ok'] ?? false) === true
            ? response((string) ($resultado['html'] ?? ''), 200, ['Content-Type' => 'text/html; charset=UTF-8'])
            : response()->json($resultado, 404);

        return $respuesta;
    }
}
