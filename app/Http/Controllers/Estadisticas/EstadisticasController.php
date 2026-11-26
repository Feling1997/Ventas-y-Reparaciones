<?php

declare(strict_types=1);

namespace App\Http\Controllers\Estadisticas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;
use Ventas\Configuracion\Application\ConsultarStockGeneralHabilitado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Estadisticas\Application\ConsultarEstadisticas;

final class EstadisticasController extends Controller
{
    public function index(Request $request, Container $container): View|Response
    {
        $respuesta = response('No fue posible consultar las estadísticas.', 422);

        try {
            /** @var ConsultarEstadisticas $consultar */
            $consultar = $container->get(ConsultarEstadisticas::class);
            $datos = $consultar->ejecutar($request->query());
            /** @var ConsultarStockGeneralHabilitado $consultarStockGeneralHabilitado */
            $consultarStockGeneralHabilitado = $container->get(ConsultarStockGeneralHabilitado::class);
            $datos['stockGeneralHabilitado'] = $consultarStockGeneralHabilitado->ejecutar();
            $vista = $request->ajax() ? 'estadisticas.panel' : 'estadisticas.index';
            $respuesta = view($vista, $datos);
        } catch (InvalidArgumentException $excepcion) {
            $respuesta = response($excepcion->getMessage(), 422);
        }

        return $respuesta;
    }
}
