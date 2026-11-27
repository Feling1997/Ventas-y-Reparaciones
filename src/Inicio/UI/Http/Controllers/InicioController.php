<?php

declare(strict_types=1);

namespace Ventas\Inicio\UI\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\View\View;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Inicio\Application\ConsultarInicio;
use Ventas\Inicio\Infrastructure\RutasInicio;

final class InicioController
{
    public function __invoke(Container $container, ConsultarInicio $consultar, RutasInicio $rutas): View
    {
        $usuario = $container->get(ObtenerSesionActual::class)->ejecutar();
        $ahora = new DateTimeImmutable('now', new DateTimeZone((string) config('app.timezone')));

        return view('inicio::index', ['inicio' => $consultar->ejecutar((int) ($usuario['id'] ?? 0), $ahora, $rutas->obtener())]);
    }
}
