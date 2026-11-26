<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Domain\Servicios;

use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class CalculadoraPagoCuentaCorriente
{
    private CalculadoraImportesVenta $calculadoraImportes;

    public function __construct(?CalculadoraImportesVenta $calculadoraImportes = null)
    {
        $this->calculadoraImportes = $calculadoraImportes ?? new CalculadoraImportesVenta;
    }

    /** @return array<string, string> */
    public function distribuir(string $montoCuota, string $pagado, string $saldoCuenta, string $recibido): array
    {
        $pendienteCuota = $this->noNegativo(
            $this->calculadoraImportes->sumar($montoCuota, '-'.$pagado, 30)
        );
        $aplicado = $this->calculadoraImportes->comparar($recibido, $pendienteCuota) === 1
            ? $pendienteCuota
            : $recibido;
        $saldoFavor = $this->noNegativo(
            $this->calculadoraImportes->sumar($recibido, '-'.$aplicado, 30)
        );
        $nuevoPagado = $this->calculadoraImportes->sumar($pagado, $aplicado, 30);
        $saldoPendiente = $this->noNegativo(
            $this->calculadoraImportes->sumar($montoCuota, '-'.$nuevoPagado, 30)
        );
        $saldoNuevo = $this->noNegativo(
            $this->calculadoraImportes->sumar($saldoCuenta, '-'.$aplicado, 30)
        );
        $resultado = [
            'pendiente_cuota' => $pendienteCuota,
            'aplicado' => $aplicado,
            'saldo_favor' => $saldoFavor,
            'nuevo_pagado' => $nuevoPagado,
            'saldo_pendiente' => $saldoPendiente,
            'saldo_anterior' => $saldoCuenta,
            'saldo_nuevo' => $saldoNuevo,
            'estado_cuota' => $this->calculadoraImportes->comparar($saldoPendiente, '0') === 0
                ? 'PAGADA'
                : 'PARCIAL',
        ];

        return $resultado;
    }

    private function noNegativo(string $importe): string
    {
        $resultado = $this->calculadoraImportes->comparar($importe, '0') === -1 ? '0' : $importe;

        return $resultado;
    }
}
