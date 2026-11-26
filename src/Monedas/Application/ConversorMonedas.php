<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use InvalidArgumentException;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;

final class ConversorMonedas
{
    private readonly CalculadorCambioBaseMonetaria $calculador;

    public function __construct(
        private readonly MonedaRepository $monedaRepository,
        ?CalculadorCambioBaseMonetaria $calculador = null
    ) {
        $this->calculador = $calculador ?? new CalculadorCambioBaseMonetaria;
    }

    public function convertir(string $importe, string $codigoOrigen, string $codigoDestino): string
    {
        $origen = $this->monedaConfigurada($codigoOrigen);
        $destino = $this->monedaConfigurada($codigoDestino);
        $resultado = $this->convertirEntreMonedas($importe, $origen, $destino);

        return $resultado;
    }

    public function convertirEntreMonedas(string $importe, Moneda $origen, Moneda $destino): string
    {
        $resultado = $this->calculador->convertirEntreCotizaciones(
            $this->normalizarImporte($importe),
            $origen->valorConversion(),
            $destino->valorConversion()
        );

        return $resultado;
    }

    public function convertirAPrincipal(string $importe, string $codigoOrigen): string
    {
        $principal = $this->principal();
        $resultado = $this->convertir($importe, $codigoOrigen, $principal->codigo());

        return $resultado;
    }

    public function principal(): Moneda
    {
        $principal = $this->monedaRepository->obtenerPrincipal();

        if (! $principal instanceof Moneda || ! $principal->activa()) {
            throw new InvalidArgumentException('No existe una moneda principal activa configurada.');
        }

        return $principal;
    }

    private function monedaConfigurada(string $codigo): Moneda
    {
        $moneda = $this->monedaRepository->buscarPorCodigo($codigo);

        if (! $moneda instanceof Moneda) {
            throw new InvalidArgumentException('La moneda seleccionada no existe.');
        }

        return $moneda;
    }

    private function normalizarImporte(string $importe): string
    {
        $normalizado = trim(str_replace(',', '.', $importe));
        $valido = preg_match('/^-?\d+(?:\.\d+)?$/D', $normalizado) === 1;

        if (! $valido) {
            throw new InvalidArgumentException('El importe indicado no es válido.');
        }

        return $normalizado;
    }
}
