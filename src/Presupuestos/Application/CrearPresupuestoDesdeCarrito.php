<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Application;

use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;

final class CrearPresupuestoDesdeCarrito
{
    public function __construct(
        private readonly PresupuestoRepository $presupuestoRepository,
        private readonly CarritoVentaRepository $carritoVentaRepository
    ) {}

    public function ejecutar(int $idCliente, int $idUsuario, array $condiciones): array
    {
        $carrito = $this->carritoVentaRepository->obtener();
        $resultado = count($carrito) > 0
            ? $this->presupuestoRepository->crear($idCliente, $idUsuario, $carrito, $condiciones)
            : ['ok' => false, 'id_presupuesto' => 0, 'error' => 'El carrito está vacío.'];

        if (($resultado['ok'] ?? false) === true) {
            $this->carritoVentaRepository->guardar([]);
        }

        return $resultado;
    }
}
