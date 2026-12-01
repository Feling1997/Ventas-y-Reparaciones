<?php

declare(strict_types=1);

namespace Ventas\Inicio\Infrastructure;

use Illuminate\Support\Facades\Route;
use Ventas\Inicio\Application\AutorizarInicio;

final class RutasInicio
{
    public function obtener(): array
    {
        $rutas = [];
        foreach (array_merge(array_keys(AutorizarInicio::ACCESOS), ['estadisticas.index', 'ventas.show', 'ventas.consultar']) as $nombre) {
            if (Route::has($nombre)) {
                $rutas[$nombre] = route($nombre, $nombre === 'ventas.show' ? ['id' => '__VENTA__'] : []);
            }
        }

        return $rutas;
    }
}
