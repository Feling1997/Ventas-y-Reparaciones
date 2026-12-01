<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sistema liviano (pedido del 2026-12-01): las páginas y las respuestas de Livewire viajan comprimidas con gzip
 * (unas 6 veces menos), sin depender de que el servidor tenga activada la compresión.
 * No toca descargas, archivos ni respuestas ya comprimidas o chicas.
 */
final class ComprimirRespuesta
{
    private const TIPOS = '#text/html|application/json|text/plain|javascript|text/css#';

    private const MINIMO = 1024;

    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $comprimible = str_contains((string) $request->header('Accept-Encoding', ''), 'gzip')
            && function_exists('gzencode')
            && ! $respuesta instanceof BinaryFileResponse
            && ! $respuesta instanceof StreamedResponse
            && ! $respuesta->headers->has('Content-Encoding')
            && preg_match(self::TIPOS, (string) $respuesta->headers->get('Content-Type', '')) === 1;
        $contenido = $comprimible ? (string) $respuesta->getContent() : '';
        $comprimido = strlen($contenido) > self::MINIMO ? gzencode($contenido, 6) : false;

        if (is_string($comprimido)) {
            $respuesta->setContent($comprimido);
            $respuesta->headers->set('Content-Encoding', 'gzip');
            $respuesta->headers->set('Content-Length', (string) strlen($comprimido));
            $respuesta->headers->set('Vary', 'Accept-Encoding', false);
        }

        return $respuesta;
    }
}
