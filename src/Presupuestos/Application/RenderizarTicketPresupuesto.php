<?php

declare(strict_types=1);

namespace Ventas\Presupuestos\Application;

use Ventas\Presupuestos\Domain\Repositorios\ComprobantePresupuestoRepository;
use Ventas\Presupuestos\Domain\Repositorios\PresupuestoRepository;

final class RenderizarTicketPresupuesto
{
    public function __construct(
        private readonly PresupuestoRepository $presupuestoRepository,
        private readonly ComprobantePresupuestoRepository $comprobantePresupuestoRepository
    ) {}

    public function ejecutar(int $idPresupuesto, bool $autoPrint): array
    {
        $resultado = ['ok' => false, 'html' => '', 'error' => 'Presupuesto invalido.'];
        $datos = $this->presupuestoRepository->obtenerComprobante($idPresupuesto);

        if ($datos !== null) {
            $resultado = [
                'ok' => true,
                'html' => $this->comprobantePresupuestoRepository->renderizarTicket(
                    (array) ($datos['presupuesto'] ?? []),
                    (array) ($datos['items'] ?? []),
                    false,
                    $autoPrint
                ),
                'error' => '',
            ];
        }

        return $resultado;
    }
}
