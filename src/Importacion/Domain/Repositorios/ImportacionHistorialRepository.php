<?php

declare(strict_types=1);

namespace Ventas\Importacion\Domain\Repositorios;

interface ImportacionHistorialRepository
{
    public function guardarCambioPrecio(int $idProducto, int $idLista, string $precioAnterior, string $precioNuevo): void;
}
