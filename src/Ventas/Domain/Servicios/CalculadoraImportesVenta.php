<?php

declare(strict_types=1);

namespace Ventas\Ventas\Domain\Servicios;

use InvalidArgumentException;

final class CalculadoraImportesVenta
{
    private const ESCALA_INTERMEDIA = 30;

    public function normalizarImporte(string $importe): string
    {
        $resultado = $this->normalizarDecimal($importe, false);

        return $resultado;
    }

    public function normalizarPorcentaje(string $porcentaje): string
    {
        $resultado = $this->normalizarDecimal($porcentaje, false);

        return $resultado;
    }

    public function subtotal(
        string $cantidad,
        string $precioUnitario,
        string $porcentajeDescuento,
        int $decimales
    ): string {
        $cantidadNormalizada = $this->normalizarDecimal($cantidad, false);
        $precioNormalizado = $this->normalizarImporte($precioUnitario);
        $descuentoNormalizado = $this->normalizarDescuento($porcentajeDescuento);
        $bruto = bcmul($cantidadNormalizada, $precioNormalizado, self::ESCALA_INTERMEDIA);
        $factorDescuento = bcdiv($descuentoNormalizado, '100', self::ESCALA_INTERMEDIA);
        $descuento = bcmul($bruto, $factorDescuento, self::ESCALA_INTERMEDIA);
        $subtotal = bcsub($bruto, $descuento, self::ESCALA_INTERMEDIA);
        $resultado = $this->redondear($subtotal, $decimales);

        return $resultado;
    }

    /** @param array<int, array<string, mixed>> $carrito */
    public function totalCarrito(array $carrito, int $decimales): string
    {
        $total = '0';

        foreach ($carrito as $item) {
            $subtotal = $this->subtotal(
                (string) ($item['cantidad'] ?? '0'),
                (string) ($item['precio_unit'] ?? '0'),
                (string) ($item['descuento'] ?? '0'),
                $decimales
            );
            $total = bcadd($total, $subtotal, self::ESCALA_INTERMEDIA);
        }

        $resultado = $this->redondear($total, $decimales);

        return $resultado;
    }

    public function sumar(string $primero, string $segundo, int $decimales): string
    {
        $suma = bcadd(
            $this->normalizarDecimal($primero, true),
            $this->normalizarDecimal($segundo, true),
            self::ESCALA_INTERMEDIA
        );
        $resultado = $this->redondear($suma, $decimales);

        return $resultado;
    }

    public function multiplicar(string $primero, string $segundo, int $decimales): string
    {
        $producto = bcmul(
            $this->normalizarDecimal($primero, true),
            $this->normalizarDecimal($segundo, true),
            self::ESCALA_INTERMEDIA
        );
        $resultado = $this->redondear($producto, $decimales);

        return $resultado;
    }

    public function dividir(string $dividendo, string $divisor, int $decimales): string
    {
        $divisorNormalizado = $this->normalizarDecimal($divisor, true);

        if (bccomp($divisorNormalizado, '0', self::ESCALA_INTERMEDIA) === 0) {
            throw new InvalidArgumentException('No es posible dividir por cero.');
        }

        $cociente = bcdiv(
            $this->normalizarDecimal($dividendo, true),
            $divisorNormalizado,
            self::ESCALA_INTERMEDIA
        );
        $resultado = $this->redondear($cociente, $decimales);

        return $resultado;
    }

    public function comparar(string $primero, string $segundo): int
    {
        $resultado = bccomp(
            $this->normalizarDecimal($primero, true),
            $this->normalizarDecimal($segundo, true),
            self::ESCALA_INTERMEDIA
        );

        return $resultado;
    }

    public function redondear(string $importe, int $decimales): string
    {
        $normalizado = $this->normalizarDecimal($importe, true);
        $negativo = str_starts_with($normalizado, '-');
        $absoluto = $negativo ? substr($normalizado, 1) : $normalizado;
        $incremento = $decimales === 0
            ? '0.5'
            : '0.'.str_repeat('0', $decimales).'5';
        $redondeado = bcadd($absoluto, $incremento, $decimales);
        $resultado = $negativo && bccomp($redondeado, '0', $decimales) !== 0
            ? '-'.$redondeado
            : $redondeado;

        return $resultado;
    }

    private function normalizarDecimal(string $valor, bool $permiteNegativo): string
    {
        $normalizado = trim(str_replace(',', '.', $valor));
        $patron = $permiteNegativo ? '/^-?\d+(?:\.\d+)?$/D' : '/^\d+(?:\.\d+)?$/D';

        if (preg_match($patron, $normalizado) !== 1) {
            throw new InvalidArgumentException('El valor decimal indicado no es valido.');
        }

        $resultado = $normalizado;

        return $resultado;
    }

    private function normalizarDescuento(string $porcentaje): string
    {
        $resultado = $this->normalizarPorcentaje($porcentaje);

        if (bccomp($resultado, '100', self::ESCALA_INTERMEDIA) === 1) {
            $resultado = '100';
        }

        return $resultado;
    }
}
