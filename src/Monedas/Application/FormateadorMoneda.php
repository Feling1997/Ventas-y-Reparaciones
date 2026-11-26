<?php

declare(strict_types=1);

namespace Ventas\Monedas\Application;

use InvalidArgumentException;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;

final class FormateadorMoneda
{
    public function __construct(private readonly MonedaRepository $monedaRepository)
    {
    }

    public function formatearPrincipal(string $importe): string
    {
        $principal = $this->monedaRepository->obtenerPrincipal();

        if (! $principal instanceof Moneda || ! $principal->activa()) {
            throw new InvalidArgumentException('No existe una moneda principal activa configurada.');
        }

        $resultado = $this->formatearMoneda($importe, $principal);

        return $resultado;
    }

    public function formatearEnMoneda(string $importe, string $codigo): string
    {
        $moneda = $this->monedaRepository->buscarPorCodigo($codigo);

        if (! $moneda instanceof Moneda) {
            throw new InvalidArgumentException('La moneda indicada no existe.');
        }

        $resultado = $this->formatearMoneda($importe, $moneda);

        return $resultado;
    }

    public function formatearContexto(string $importe, ContextoMonetario $contexto): string
    {
        $resultado = $this->formatear(
            $importe,
            $contexto->simbolo(),
            $contexto->decimales(),
            $contexto->separadorDecimal(),
            $contexto->separadorMiles(),
            $contexto->posicionSimbolo()
        );

        return $resultado;
    }

    public function formatear(
        string $importe,
        string $simbolo,
        int $decimales = 3,
        string $separadorDecimal = ',',
        string $separadorMiles = '.',
        string $posicionSimbolo = 'antes'
    ): string {
        $normalizado = trim(str_replace(',', '.', $importe));
        $valido = preg_match('/^-?\d+(?:\.\d+)?$/D', $normalizado) === 1
            && $decimales >= 0
            && $decimales <= 8
            && mb_strlen($separadorDecimal) === 1
            && mb_strlen($separadorMiles) === 1
            && in_array($posicionSimbolo, ['antes', 'despues'], true);

        if (! $valido) {
            throw new InvalidArgumentException('El importe o el formato monetario indicado no es válido.');
        }

        $negativo = str_starts_with($normalizado, '-');
        $absoluto = $negativo ? substr($normalizado, 1) : $normalizado;
        $incremento = $this->incrementoRedondeo($decimales);
        $redondeado = bcadd($absoluto, $incremento, $decimales);
        [$entero, $parteDecimal] = array_pad(explode('.', $redondeado, 2), 2, '');
        $miles = $this->agruparMiles($entero, $separadorMiles);
        $decimalesTexto = $decimales > 0
            ? $separadorDecimal.str_pad($parteDecimal, $decimales, '0')
            : '';
        $signo = $negativo && bccomp($redondeado, '0', $decimales) !== 0 ? '-' : '';
        $numero = $signo.$miles.$decimalesTexto;
        $resultado = $posicionSimbolo === 'despues'
            ? trim($numero.' '.$simbolo)
            : trim($simbolo.' '.$numero);

        return $resultado;
    }

    private function formatearMoneda(string $importe, Moneda $moneda): string
    {
        $resultado = $this->formatear(
            $importe,
            $moneda->simbolo(),
            $moneda->decimales(),
            $moneda->separadorDecimal(),
            $moneda->separadorMiles(),
            $moneda->posicionSimbolo()
        );

        return $resultado;
    }

    private function incrementoRedondeo(int $decimales): string
    {
        $resultado = $decimales === 0
            ? '0.5'
            : '0.'.str_repeat('0', $decimales).'5';

        return $resultado;
    }

    private function agruparMiles(string $entero, string $separador): string
    {
        $resultado = strrev(implode($separador, str_split(strrev($entero), 3)));

        return $resultado;
    }
}
