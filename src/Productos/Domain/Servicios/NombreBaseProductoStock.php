<?php

declare(strict_types=1);

namespace Ventas\Productos\Domain\Servicios;

final class NombreBaseProductoStock
{
    public static function sonIguales(string $primerNombre, string $segundoNombre): bool
    {
        $primero = self::normalizar($primerNombre);
        $segundo = self::normalizar($segundoNombre);
        $iguales = $primero !== '' && $primero === $segundo;

        return $iguales;
    }

    public static function reemplazar(
        string $nombreProducto,
        string $nombreBaseAnterior,
        string $nombreBaseNuevo
    ): string {
        $resultado = $nombreProducto;
        $baseAnterior = trim($nombreBaseAnterior);
        $baseNueva = trim($nombreBaseNuevo);
        $empiezaConBase = $baseAnterior !== ''
            && mb_stripos($nombreProducto, $baseAnterior) === 0;

        if ($empiezaConBase) {
            $sufijo = mb_substr($nombreProducto, mb_strlen($baseAnterior));
            $resultado = $baseNueva.$sufijo;
        }

        return $resultado;
    }

    private static function normalizar(string $nombre): string
    {
        $normalizado = mb_strtolower(trim($nombre));
        $normalizado = preg_replace('/\s+/u', ' ', $normalizado) ?? $normalizado;

        return $normalizado;
    }
}
