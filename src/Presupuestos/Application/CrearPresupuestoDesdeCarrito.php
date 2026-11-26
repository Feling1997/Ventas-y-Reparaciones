<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Application;

use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;
use Ventas\Ventas\Domain\NuevaVenta\Repositorios\CarritoVentaRepository;

final class CrearPresupuestoDesdeCarrito
{
    public function __construct(
        private readonly PresupuestoRepository $presupuestoRepository,
        private readonly CarritoVentaRepository $carritoVentaRepository,
        private readonly ObtenerContextoMonedaPrincipal $obtenerContextoMonedaPrincipal
    ) {}

    public function ejecutar(int $idCliente, int $idUsuario, array $condiciones): array
    {
        $carrito = $this->carritoVentaRepository->obtener();
        $contexto = $this->obtenerContextoMonedaPrincipal->ejecutar();
        $contextoCoincide = (int) ($condiciones['moneda_id'] ?? 0) === (int) $contexto->monedaId()
            && strtoupper((string) ($condiciones['moneda_codigo'] ?? '')) === $contexto->codigo();
        $condiciones['contexto_monetario'] = $contexto;
        $resultado = ['ok' => false, 'id_presupuesto' => 0, 'error' => 'El carrito está vacío.'];

        if (count($carrito) > 0 && $contextoCoincide) {
            $resultado = $this->presupuestoRepository->crear($idCliente, $idUsuario, $carrito, $condiciones);
        } elseif (count($carrito) > 0) {
            $resultado['error'] = 'La moneda principal cambió durante la operación. Actualice el presupuesto antes de guardarlo para recalcular los importes correctamente.';
        }

        if (($resultado['ok'] ?? false) === true) {
            $this->carritoVentaRepository->guardar([]);
        }

        return $resultado;
    }
}
