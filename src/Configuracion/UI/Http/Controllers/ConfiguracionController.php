<?php

declare(strict_types=1);

namespace Ventas\Configuracion\UI\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;
use Ventas\Configuracion\Application\ObtenerConfiguracionFiscal;
use Ventas\Core\Infrastructure\Container\Container;

/** Sirve la imagen del encabezado de los comprobantes (Datos del negocio pasó a Livewire en UI-012). */
final class ConfiguracionController
{
    public function imagenVentas(Container $container): Response
    {
        /** @var ObtenerConfiguracionFiscal $obtenerConfiguracionFiscal */
        $obtenerConfiguracionFiscal = $container->get(ObtenerConfiguracionFiscal::class);
        $configuracionFiscal = $obtenerConfiguracionFiscal->ejecutar();
        $empresa = is_array($configuracionFiscal['empresa'] ?? null) ? $configuracionFiscal['empresa'] : [];
        $rutaRelativa = trim((string) ($empresa['logo_ticket'] ?? ''));
        $raiz = realpath(base_path());
        $ruta = $rutaRelativa !== '' ? realpath(base_path($rutaRelativa)) : false;
        $valida = is_string($raiz)
            && is_string($ruta)
            && str_starts_with($ruta, $raiz)
            && is_file($ruta);
        $respuesta = $valida
            ? response()->file($ruta, ['Cache-Control' => 'no-store, max-age=0'])
            : response('Imagen no disponible.', 404);

        return $respuesta;
    }
}
