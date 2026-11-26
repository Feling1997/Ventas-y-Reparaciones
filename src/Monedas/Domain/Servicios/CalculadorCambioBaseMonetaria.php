<?php

declare(strict_types=1);

namespace Ventas\Monedas\Domain\Servicios;

use Ventas\Monedas\Domain\Excepciones\ConsistenciaMonetariaInvalida;

final class CalculadorCambioBaseMonetaria
{
    public const ESCALA = 30;

    private const DIGITOS_ENTEROS = 35;

    public function convertir(string $importeAnterior, string $divisor): string
    {
        $this->validarBcmath();
        $importe = $this->normalizar($importeAnterior, true);
        $valorDivisor = $this->normalizar($divisor, false);
        $resultado = bcdiv($importe, $valorDivisor, self::ESCALA);
        $this->validarResultado($resultado, $importe);

        return $resultado;
    }

    public function convertirEntreCotizaciones(
        string $importe,
        string $cotizacionOrigen,
        string $cotizacionDestino
    ): string {
        $this->validarBcmath();
        $valor = $this->normalizar($importe, true);
        $origen = $this->normalizar($cotizacionOrigen, false);
        $destino = $this->normalizar($cotizacionDestino, false);
        $importePrincipal = bcmul($valor, $origen, self::ESCALA);
        $resultado = bcdiv($importePrincipal, $destino, self::ESCALA);
        $this->validarResultado($resultado, $valor);

        return $resultado;
    }

    public function multiplicar(string $importe, string $factor): string
    {
        $this->validarBcmath();
        $valor = $this->normalizar($importe, true);
        $multiplicador = $this->normalizar($factor, true);
        $resultado = bcmul($valor, $multiplicador, self::ESCALA);
        $this->validarResultado($resultado, $valor);

        return $resultado;
    }

    public function aplicarPorcentaje(string $importe, string $porcentaje): string
    {
        $this->validarBcmath();
        $valor = $this->normalizar($importe, true);
        $valorPorcentaje = $this->normalizarPorcentaje($porcentaje);
        $factor = bcadd(
            '1',
            bcdiv($valorPorcentaje, '100', self::ESCALA),
            self::ESCALA
        );
        $resultado = bcmul($valor, $factor, self::ESCALA);
        $this->validarResultado($resultado, $valor, true);

        return $resultado;
    }

    public function calcularCostoProducto(
        string $costoStock,
        string $factorConversion,
        bool $usaStockGeneral
    ): string {
        $factorAplicable = $usaStockGeneral ? $factorConversion : '1';
        $resultado = $this->multiplicar($costoStock, $factorAplicable);

        return $resultado;
    }

    private function validarBcmath(): void
    {
        if (! function_exists('bcdiv') || ! function_exists('bccomp')) {
            throw new ConsistenciaMonetariaInvalida(
                'BCMath es obligatorio para cambiar la moneda principal.'
            );
        }
    }

    private function normalizar(string $valor, bool $permiteCero): string
    {
        $normalizado = trim($valor);
        $formatoValido = preg_match('/^\d+(?:\.\d+)?$/D', $normalizado) === 1;
        $comparacion = $formatoValido ? bccomp($normalizado, '0', self::ESCALA) : -1;
        $valorValido = $permiteCero ? $comparacion >= 0 : $comparacion === 1;

        if (! $valorValido) {
            throw new ConsistenciaMonetariaInvalida(
                'Los importes y cotizaciones deben ser decimales válidos.'
            );
        }

        return $normalizado;
    }

    private function normalizarPorcentaje(string $porcentaje): string
    {
        $normalizado = trim($porcentaje);
        $formatoValido = preg_match('/^-?\d+(?:\.\d+)?$/D', $normalizado) === 1;
        $valorValido = $formatoValido
            && bccomp($normalizado, '-100', self::ESCALA) >= 0;

        if (! $valorValido) {
            throw new ConsistenciaMonetariaInvalida(
                'El porcentaje debe ser un decimal mayor o igual que -100.'
            );
        }

        return $normalizado;
    }

    private function validarResultado(
        string $resultado,
        string $importeAnterior,
        bool $permiteCero = false
    ): void
    {
        $partes = explode('.', $resultado, 2);
        $digitosEnteros = strlen(ltrim($partes[0], '0'));
        $cabeEnColumna = $digitosEnteros <= self::DIGITOS_ENTEROS;
        $comparacionResultado = bccomp($resultado, '0', self::ESCALA);
        $mantieneValorPositivo = bccomp($importeAnterior, '0', self::ESCALA) === 0
            || $comparacionResultado === 1
            || ($permiteCero && $comparacionResultado === 0);

        if (! $cabeEnColumna || ! $mantieneValorPositivo) {
            throw new ConsistenciaMonetariaInvalida(
                'La precisión disponible no permite convertir todos los importes operativos.'
            );
        }
    }
}
