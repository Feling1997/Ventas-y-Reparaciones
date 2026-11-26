<?php

declare(strict_types=1);

namespace Ventas\Ventas\Application\NuevaVenta;

use Ventas\Productos\Domain\Repositorios\ProductoRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class AplicarListaPrecioCarritoVenta
{
    public function __construct(
        private readonly CarritoVentaRepository $carritoVentaRepository,
        private readonly ProductoRepository $productoRepository,
        private readonly CalculadoraImportesVenta $calculadoraImportes
    ) {
    }

    public function ejecutar(int $idListaPrecio): array
    {
        $carrito = $this->carritoVentaRepository->obtener();

        foreach ($carrito as $indice => $item) {
            $idProducto = (int) ($item['id_producto'] ?? 0);
            $precioLista = $this->productoRepository->obtenerPrecioPorLista($idProducto, $idListaPrecio);
            $precio = $precioLista !== null ? (string) $precioLista['precio'] : null;

            if ($precio !== null && $this->calculadoraImportes->comparar($precio, '0') >= 0) {
                $carrito[$indice]['precio_unit'] = $precio;
            }
        }

        $this->carritoVentaRepository->guardar($carrito);

        return $carrito;
    }
}
