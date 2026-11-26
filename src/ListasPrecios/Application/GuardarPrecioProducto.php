<?php

declare(strict_types=1);

namespace Ventas\ListasPrecios\Application;

use Ventas\ListasPrecios\Domain\Repositorios\ListaPrecioRepository;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;

final class GuardarPrecioProducto
{
    public function __construct(
        private readonly ListaPrecioRepository $listaPrecioRepository,
        private readonly ObtenerContextoMonedaPrincipal $obtenerContextoMonedaPrincipal
    ) {
    }

    public function ejecutar(int $idProducto, int $idLista, string $porcentaje, string $precio): bool
    {
        $contexto = $this->obtenerContextoMonedaPrincipal->ejecutar()->aDatosPersistencia();
        $resultado = $this->listaPrecioRepository->guardarPrecioProducto(
            $idProducto,
            $idLista,
            $porcentaje,
            $precio,
            $contexto
        );

        return $resultado;
    }
}
